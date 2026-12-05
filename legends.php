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

$start		= (($_GET['start'])		? $_GET['start'] 	: "0");
$orderby	= (($_GET['orderby'])		? $_GET['orderby'] 	: "name");
$direction	= (($_GET['direction']=="DESC")	? "DESC" 		: "ASC");
$name	        = $_GET['name'];
$guild	        = $_GET['guild'];

//build baselink
$baselink="legends.php?name=$name&guild=$guild";

//security for injection attacks
if (!IsAlphaSpace($name)) message_die($language['MESSAGE_ERROR'],$language['MESSAGE_NAME_ALPHA']);
if (!IsAlphaSpace($guild)) message_die($language['MESSAGE_ERROR'],$language['MESSAGE_GUILD_ALPHA']);
if (!IsAlphaSpace($orderby)) message_die($language['MESSAGE_ERROR'],$language['MESSAGE_ORDER_ALPHA']);
if (!is_numeric($start)) message_die($language['MESSAGE_ERROR'],$language['MESSAGE_START_NUMERIC']);

$select = "
SELECT character_data.class, character_data.level, character_data.name, guilds.name AS guildname,
	MAX(CASE WHEN character_skills.skill_id = 60 THEN character_skills.value ELSE 0 END) AS baking,
	MAX(CASE WHEN character_skills.skill_id = 61 THEN character_skills.value ELSE 0 END) AS tailoring,
	MAX(CASE WHEN character_skills.skill_id = 63 THEN character_skills.value ELSE 0 END) AS blacksmithing,
	MAX(CASE WHEN character_skills.skill_id = 64 THEN character_skills.value ELSE 0 END) AS fletching,
	MAX(CASE WHEN character_skills.skill_id = 65 THEN character_skills.value ELSE 0 END) AS brewing,
	MAX(CASE WHEN character_skills.skill_id = 68 THEN character_skills.value ELSE 0 END) AS jewelry_making,
	MAX(CASE WHEN character_skills.skill_id = 69 THEN character_skills.value ELSE 0 END) AS pottery,
	SUM(character_skills.value) AS total
FROM character_data
JOIN character_skills
	ON character_data.id = character_skills.id
LEFT JOIN guild_members
	ON character_data.id = guild_members.char_id 
LEFT JOIN guilds
	ON guilds.id = guild_members.guild_id
";
$where = "
WHERE character_skills.skill_id IN (60, 61, 63, 64, 65, 68, 69)
	AND !character_data.gm
	AND !character_data.anon
	AND character_data.level > 50
	GROUP BY character_data.id
	HAVING total >= 1700
	ORDER BY total DESC
";

$query = $select.$where;
if (defined('DB_PERFORMANCE')) dbp_query_stat('query', $query); //added 9/28/2014
$results = $game_db->query($query);
$totalchars = numRows($results);
if (!$totalchars) message_die($language['MESSAGE_ERROR'],$language['MESSAGE_NO_RESULTS']);

$query = $select.$where."LIMIT $start, $numToDisplay;";
if (defined('DB_PERFORMANCE')) dbp_query_stat('query', $query); //added 9/28/2014
$results = $game_db->query($query);

//drop page
$d_title = " - ".$language['PAGE_TITLES_SEARCH'];
include("include/header.php");

//build body template
$template->set_filenames(array(
  'body' => 'legends_body.tpl')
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

if(numRows($results) > 0) {
    foreach($results AS $row) {
    $template->assign_block_vars("characters", array( 
      'CLASS' => $dbclassnames[$row["class"]],	   
      'LEVEL' => $row["level"],
      'NAME' => $row["name"],
      'GUILD_NAME' => (($row["guildname"]) ? "&lt;".$row["guildname"]."&gt;":"") )
    );
  }
}

$template->pparse('body');

//added this, it was forgotten originall 9/28/2014
$template->destroy;

//added to monitor database performance 9/28/2014
if (defined('DB_PERFORMANCE')) print dbp_dump_buffer('query');

//dump footer
include("include/footer.php");

?>
