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
 *   September 26, 2014 - Maudigan
 *      Updated character table name
 *   September 28, 2014 - Maudigan
 *      added code to destroy template when finished
 *      added code to monitor database performance
 ***************************************************************************/
 
define('INCHARBROWSER', true);
include_once("include/config.php");
include_once("include/debug.php");
include_once("include/sql.php");
include_once("include/global.php");
include_once("include/language.php");
include_once("include/functions.php");

global $game_db;

$start = ($_GET['start'] ?? '') ?: '0';
$orderby = ($_GET['orderby'] ?? '') ?: 'name';
$direction = ($_GET['direction'] ?? '') === 'DESC' ? 'DESC' : 'ASC';
$name = $_GET['name'] ?? '';
$guild = $_GET['guild'] ?? '';

if (!is_string($name) || !IsAlphaSpace($name)) message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NAME_ALPHA']);
if (!is_string($guild) || !IsAlphaSpace($guild)) message_die($language['MESSAGE_ERROR'], $language['MESSAGE_GUILD_ALPHA']);
if (!is_string($orderby) || !in_array(strtolower(trim($orderby)), ['name', 'guildname', 'level', 'class'], true)) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_ORDER_ALPHA']);
}
if (!is_string($start) || !ctype_digit(trim($start))) message_die($language['MESSAGE_ERROR'], $language['MESSAGE_START_NUMERIC']);

$baselink = "search.php?name=$name&guild=$guild";
$sortColumn = strtolower(trim($orderby));
$order = "$sortColumn $direction";
if ($sortColumn !== 'name') {
  // Keep characters with the same guild, level or class on stable pages.
  $order .= ', name ASC';
}
$offset = (int) $start;
$pageSize = (int) $numToDisplay;
$guildJoins = "LEFT JOIN guild_members ON character_data.id = guild_members.char_id
               LEFT JOIN guilds ON guilds.id = guild_members.guild_id";
$conditions = [];
if ($name !== '') {
  $namePattern = str_replace(' ', '%', $game_db->real_escape_string($name));
  $conditions[] = "character_data.name LIKE '%{$namePattern}%'";
}
if ($guild !== '') {
  $guildPattern = str_replace(' ', '%', $game_db->real_escape_string($guild));
  $conditions[] = "guilds.name LIKE '%{$guildPattern}%'";
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Guild membership is unique per character. Only guild-filtered counts need the joins.
$countJoins = $guild !== '' ? $guildJoins : '';
$query = <<<SQL
SELECT totals.total, page.class, page.level, page.name, page.guildname
FROM (SELECT COUNT(*) AS total FROM character_data $countJoins $where) AS totals
LEFT JOIN (
  SELECT character_data.class, character_data.level, character_data.name, guilds.name AS guildname
  FROM character_data $guildJoins $where
  ORDER BY $order LIMIT $offset, $pageSize
) AS page ON TRUE
ORDER BY $order
SQL;
if (defined('DB_PERFORMANCE')) $queryStart = microtime(true);
try {
  $result = $game_db->query($query);
  if ($result === false) {
    throw new RuntimeException('Could not read search results.', $game_db->errno);
  }
  $characters = $result->fetch_all(MYSQLI_ASSOC);
  $result->free();
} catch (RuntimeException $e) {
  error_log('Magelo character search failed (database error ' . $e->getCode() . ').');
  message_die('Database error', 'Unable to search for characters.');
}
// The LEFT JOIN returns the count even when the requested page has no characters.
$totalchars = (int) $characters[0]['total'];
if ($characters[0]['name'] === null) $characters = [];
if (defined('DB_PERFORMANCE')) {
  dbp_clear_buffer('query');
  dbp_append_buffer('query', sprintf('Character search query and fetch: %.3f s', microtime(true) - $queryStart));
}
if (!$totalchars) message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_RESULTS']);

//drop page
$d_title = " - ".$language['PAGE_TITLES_SEARCH'];
include("include/header.php");

//build body template
$template->set_filenames(array(
  'body' => 'search_body.tpl')
);

$template->assign_vars(array(  
  'TLP' => $tlp ? "&tlp=1" : "",
  'ORDER_LINK' => $baselink."&start=$start&direction=".(($direction=="ASC") ? "DESC":"ASC"), 
  'PAGINATION' => generate_pagination("$baselink&orderby=$orderby&direction=$direction", $totalchars, $numToDisplay, $start, true),
  'L_RESULTS' => $language['SEARCH_RESULTS'],
  'L_NAME' => $language['SEARCH_NAME'],
  'L_LEVEL' => $language['SEARCH_LEVEL'],
  'L_CLASS' => $language['SEARCH_CLASS'],)
);

foreach ($characters as $row) {
  $template->assign_block_vars("characters", array(
    'CLASS' => $dbclassnames[$row["class"]],
    'LEVEL' => $row["level"],
    'NAME' => $row["name"],
    'GUILD_NAME' => (($row["guildname"]) ? "&lt;".$row["guildname"]."&gt;":"")
  ));
}

$template->pparse('body');

//added this, it was forgotten originall 9/28/2014

//added to monitor database performance 9/28/2014
if (defined('DB_PERFORMANCE')) print dbp_dump_buffer('query');

//dump footer
include("include/footer.php");

?>
