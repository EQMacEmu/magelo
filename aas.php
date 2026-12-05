<?php
/***************************************************************************
 *
 *   This program is free software; you can redistribute it and/or modify
 *   it under the terms of the GNU General Public License as published by
 *   the Free Software Foundation; either version 2 of the License, or
 *   (at your option) any later version.
 *
 *   Portions of this program are derived from publicly licensed software
 *   projects including, but not limited to phpBB, Magelo Clone, 
 *   EQEmulator, EQEditor, and Allakhazam Clone.
 *
 *                                  Author:
 *                           Maudigan(Airwalking) 
 *
 *   October 16, 2013 - Leere
 *      Fixed an error in the AA query that left out berzerker AAs 
 *   September 26, 2014 - Maudigan
 *      Added underscore to 'aapoints' to make it the same as the column name
 *      Updated character table name
 *   September 28, 2014 - Maudigan
 *      added code to monitor database performance
 *      altered character profile initialization to remove redundant query
 *   September 28, 2014 - Maudigan
 *      replaced char blob
 *      added new aa tabs
 *   November 18, 2022 - solar
 *      tweaked for TAKP
 ***************************************************************************/
 
define('INCHARBROWSER', true);
include_once("include/config.php");
include_once("include/debug.php");
include_once("include/sql.php");
include_once("include/global.php");
include_once("include/language.php");
include_once("include/functions.php");

global $game_db;

if (empty($_GET['char'])) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_CHAR']);
}
if (!is_string($_GET['char']) || !IsAlphaSpace($_GET['char'])) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NAME_ALPHA']);
}

$escapedName = $game_db->real_escape_string($_GET['char']);
$gmAllowed = (int) (bool) GetPermissions(1, 0)['AAs'];
$roleplayAllowed = (int) (bool) GetPermissions(0, 2)['AAs'];
$anonAllowed = (int) (bool) GetPermissions(0, 1)['AAs'];
$defaultAllowed = (int) (bool) GetPermissions(0, 0)['AAs'];

// Keep the character row even when the guest cannot see any abilities.
// Purchases store rank-specific IDs. If slots resolve to the same base ID, use the last slot.
$query = <<<SQL
SELECT c.name AS character_name, c.gm, c.anon, c.aa_points,
       d.type, d.name, d.cost, d.cost_inc, d.max_level,
       COALESCE((
           SELECT p.aa_value
           FROM character_alternate_abilities AS p
           WHERE p.id = c.id AND d.skill_id =
               CASE WHEN p.aa_value <= 1 THEN p.aa_id
                    ELSE CAST(p.aa_id AS SIGNED) - CAST(p.aa_value AS SIGNED) + 1 END
           ORDER BY p.slot DESC
           LIMIT 1
       ), 0) AS owned_rank
FROM character_data AS c
LEFT JOIN altadv_vars AS d
       ON d.type BETWEEN 1 AND 5
      AND (d.classes & (1 << c.class)) <> 0
      AND d.eqmacid NOT IN (14, 22, 51, 54, 59, 83, 88, 91,
                            92, 93, 95, 96, 99, 105, 106, 145)
      AND CASE WHEN c.gm <> 0 THEN {$gmAllowed}
               WHEN c.anon = 2 THEN {$roleplayAllowed}
               WHEN c.anon = 1 THEN {$anonAllowed}
               ELSE {$defaultAllowed} END
WHERE c.name = '{$escapedName}'
ORDER BY d.type, d.eqmacid
SQL;

if (defined('DB_PERFORMANCE')) $queryStart = microtime(true);
try {
  $result = $game_db->query($query);
  if ($result === false) {
    throw new RuntimeException('AA query failed.', $game_db->errno);
  }
} catch (RuntimeException $e) {
  error_log('Magelo AA query failed (database error ' . $e->getCode() . ').');
  message_die('Database error', 'Unable to read character data.');
}

$character = null;
$abilitiesByTab = [];
foreach ($result as $row) {
  $character ??= $row;
  if ($row['type'] !== null) {
    $abilitiesByTab[$row['type']][] = $row;
  }
}
$result->free();
if (defined('DB_PERFORMANCE')) {
  dbp_clear_buffer('query');
  dbp_append_buffer('query', sprintf('AA query and fetch: %.3f s', microtime(true) - $queryStart));
}

if ($character === null) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_FIND']);
}
$name = $character['character_name'];
$mypermission = GetPermissions($character['gm'], $character['anon']);
if (!$mypermission['AAs']) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_ITEM_NO_VIEW']);
}

$aatabs = array();
$aatabs[1] = $language['AAS_TAB_1'];
$aatabs[2] = $language['AAS_TAB_2'];
$aatabs[3] = $language['AAS_TAB_3'];
$aatabs[4] = $language['AAS_TAB_4'];
$aatabs[5] = $language['AAS_TAB_5'];

//drop page
$d_title = " - ".$name.$language['PAGE_TITLES_AAS'];
include("include/header.php");

//build body template
$template->set_filenames(array(
  'aas' => 'aas_body.tpl')
);

$Color = "7b714a";
foreach ($aatabs as $key => $value) {
  $template->assign_block_vars("tabs", array( 
    'COLOR' => $Color,	   
    'ID' => $key,
    'TEXT' => $value)
  );
  $Color = "FFFFFF";
}

$SpentAA = 0;
$Display = "block";
foreach ($aatabs as $key => $value) {
  $template->assign_block_vars("boxes", array( 	   
    'ID' => $key,
    'DISPLAY' => $Display)
  );
  $Display = "none";

  foreach ($abilitiesByTab[$key] ?? [] as $row) {
    $rank = (int) $row['owned_rank'];
    //calculate cost
    for($i = 1 ; $i <= $rank ; $i++) {
      $SpentAA += $row['cost'] + ($row['cost_inc'] * ($i - 1));
    }
    $next_level_cost = "";
    if($row['max_level'] > $rank)
      $next_level_cost = $row['cost'] + $row['cost_inc'] * $rank;
    $template->assign_block_vars("boxes.aas", array( 
      'COLOR' => $next_level_cost == "" ? '#CCCCCC' : '#FFFFFF',
      'NAME' => $row['name'],
      'CUR' => sprintf("%d", $rank),
      'MAX' => $row['max_level'],
      'COST' => $next_level_cost)
    );
  }
}

$template->assign_vars(array(  
  'TLP' => $tlp ? "&tlp=1" : "",
  'NAME' => $name,
  'AA_POINTS' => $character['aa_points'],
  'POINTS_SPENT' => $SpentAA,

  'L_ALTERNATE_ABILITIES' => $language['AAS_ALTERNATE_ABILITIES'], 
  'L_TITLE' => $language['AAS_TITLE'],
  'L_CUR_MAX' => $language['AAS_CUR_MAX'],
  'L_COST' => $language['AAS_COST'],
  'L_AA_POINTS' => $language['AAS_AA_POINTS'],
  'L_POINTS_SPENT' => $language['AAS_POINTS_SPENT'],
  'L_AAS' => $language['BUTTON_AAS'],
  'L_KEYS' => $language['BUTTON_KEYS'],
  'L_FLAGS' => $language['BUTTON_FLAGS'],
  'L_SKILLS' => $language['BUTTON_SKILLS'],
  'L_CORPSE' => $language['BUTTON_CORPSE'],
  'L_FACTION' => $language['BUTTON_FACTION'],
  'L_INVENTORY' => $language['BUTTON_INVENTORY'],
  'L_BOOKMARK' => $language['BUTTON_BOOKMARK'],
  'L_CHARMOVE' => $language['BUTTON_CHARMOVE'],  
  'L_DONE' => $language['BUTTON_DONE'])
);

$template->pparse('aas');

//added to monitor database performance 9/28/2014
if (defined('DB_PERFORMANCE')) print dbp_dump_buffer('query');

include("include/footer.php");

?>
