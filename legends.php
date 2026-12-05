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

$start = $_GET['start'] ?? '0';
if (!is_string($start) || !ctype_digit($start)) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_START_NUMERIC']);
}
$start = (int) $start;
$pageEnd = $start + $numToDisplay;

// Return the first row as well so a past-end offset still has the leaderboard count.
$query = <<<SQL
SELECT ranked.*, g.name AS guildname
FROM (
    SELECT c.id, c.name, c.level, c.class,
           MAX(CASE WHEN s.skill_id = 60 THEN s.value ELSE 0 END) AS baking,
           MAX(CASE WHEN s.skill_id = 61 THEN s.value ELSE 0 END) AS tailoring,
           MAX(CASE WHEN s.skill_id = 63 THEN s.value ELSE 0 END) AS blacksmithing,
           MAX(CASE WHEN s.skill_id = 64 THEN s.value ELSE 0 END) AS fletching,
           MAX(CASE WHEN s.skill_id = 65 THEN s.value ELSE 0 END) AS brewing,
           MAX(CASE WHEN s.skill_id = 68 THEN s.value ELSE 0 END) AS jewelry_making,
           MAX(CASE WHEN s.skill_id = 69 THEN s.value ELSE 0 END) AS pottery,
           SUM(s.value) AS total,
           ROW_NUMBER() OVER (ORDER BY SUM(s.value) DESC, c.name, c.id) AS position,
           COUNT(*) OVER () AS total_chars
    FROM character_data AS c
    JOIN character_skills AS s ON s.id = c.id
    WHERE c.gm = 0 AND c.anon = 0 AND c.level > 50
      AND s.skill_id IN (60, 61, 63, 64, 65, 68, 69)
      AND NOT EXISTS (
          SELECT 1 FROM account AS a WHERE a.id = c.account_id AND a.status > 0
      )
    GROUP BY c.id, c.name, c.level, c.class
    HAVING SUM(s.value) >= 1700
) AS ranked
LEFT JOIN guild_members AS gm ON gm.char_id = ranked.id
LEFT JOIN guilds AS g ON g.id = gm.guild_id
WHERE ranked.position = 1 OR (ranked.position > $start AND ranked.position <= $pageEnd)
ORDER BY ranked.position
SQL;

if (defined('DB_PERFORMANCE')) $queryStart = microtime(true);
$results = $game_db->query($query);
$characters = [];
$totalchars = 0;
foreach ($results as $row) {
  $totalchars = (int) $row['total_chars'];
  if ((int) $row['position'] > $start) {
    $characters[] = $row;
  }
}
$results->free();
if (defined('DB_PERFORMANCE')) {
  dbp_clear_buffer('query');
  dbp_append_buffer('query', sprintf('Tradeskill leaderboard query and fetch: %.3f s', microtime(true) - $queryStart));
}
if (!$totalchars) message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_RESULTS']);

$title = 'Tradeskill Legends';
$d_title = ' - ' . $title;
include("include/header.php");

$template->set_filenames(['body' => 'legends_body.tpl']);
$template->assign_vars([
  'TITLE' => $title,
  'TLP' => $tlp ? '&amp;tlp=1' : '',
  'PAGINATION' => generate_pagination('legends.php?orderby=total', $totalchars, $numToDisplay, $start),
  'L_NAME' => $language['SEARCH_NAME'],
  'L_GUILD' => $language['HEADER_GUILD'],
  'L_LEVEL' => $language['SEARCH_LEVEL'],
  'L_CLASS' => $language['SEARCH_CLASS'],
]);

foreach ($characters as $row) {
  $template->assign_block_vars('characters', [
    'NAME' => htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'),
    'GUILD_NAME' => $row['guildname'] ? '&lt;' . htmlspecialchars($row['guildname'], ENT_QUOTES, 'UTF-8') . '&gt;' : '',
    'LEVEL' => $row['level'],
    'CLASS' => $dbclassnames[$row['class']],
    'TOTAL' => $row['total'],
    'BAKING' => $row['baking'],
    'TAILORING' => $row['tailoring'],
    'BLACKSMITHING' => $row['blacksmithing'],
    'FLETCHING' => $row['fletching'],
    'BREWING' => $row['brewing'],
    'JEWELRY_MAKING' => $row['jewelry_making'],
    'POTTERY' => $row['pottery'],
  ]);
}

$template->pparse('body');

//added this, it was forgotten originall 9/28/2014

//added to monitor database performance 9/28/2014
if (defined('DB_PERFORMANCE')) print dbp_dump_buffer('query');

//dump footer
include("include/footer.php");

?>
