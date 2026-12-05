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
 *   February 25, 2014 - added heroic stats/augs (Maudigan c/o Kinglykrab) 
 *   September 26, 2014 - Maudigan
 *      made STR/STA/DEX/etc lowercase to match the db column names
 *      Updated character table name
 *      rewrote the code that pulls guild name/rank
 *   September 28, 2014 - Maudigan
 *      added code to monitor database performance
 *      altered character profile initialization to remove redundant query
 ***************************************************************************/
 
define('INCHARBROWSER', true);
include_once("include/config.php");
include_once("include/debug.php");
include_once("include/sql.php");
include_once("include/global.php");
include_once("include/language.php");
include_once("include/functions.php");
include_once("include/inventory_profile.php");
include_once("include/itemclass.php");

global $game_db;

if (empty($_GET['char'])) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_CHAR']);
}
if (!is_string($_GET['char']) || !IsAlphaSpace($_GET['char'])) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NAME_ALPHA']);
}

if (defined('DB_PERFORMANCE')) $profileStart = microtime(true);
try {
  $profile = loadInventoryProfile($game_db, $_GET['char']);
} catch (RuntimeException $e) {
  error_log('Magelo inventory profile read failed (' . $e->getCode() . '): ' . $e->getMessage());
  message_die('Database error', 'Unable to read character data.');
}
if (defined('DB_PERFORMANCE')) {
  dbp_clear_buffer('query');
  dbp_append_buffer('query', sprintf('Inventory profile query and fetch: %.3f s', microtime(true) - $profileStart));
}

$character = $profile['character'];
if ($character === null) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_FIND']);
}
$mypermission = GetPermissions($character['gm'], $character['anon']);
if ($mypermission['inventory'] && !isAdmin()) {
  message_die($language['MESSAGE_ERROR'], $language['MESSAGE_ITEM_NO_VIEW']);
}

$currency = $profile['currency'];
if ($currency === null) {
  message_die('profile.php', sprintf($language['MESSAGE_PROF_NOROWS'], 'character_currency'));
}
$character_magelo_stats = $profile['stats'];
$guild_name = $profile['guild']['name'] ?? '';
if (!empty($profile['guild']['banker'])) {
  $mypermission['bags'] = 0;
  $mypermission['bank'] = 0;
}

$allitems = [];
foreach ($profile['items'] as $row) {
  $item = new item($row);
  $allitems[$item->slot()] = $item;
}

//drop page
$d_title = " - ".$character['name'].$language['PAGE_TITLES_CHARACTER'];
include("include/header.php");

//build body template
$template->set_filenames(array(
  'character' => 'character_body.tpl')
);

$template->assign_vars(array(  
  'TLP' => $tlp ? "&tlp=1" : "",
  'HIGHLIGHT_GM' => (($highlightgm && $character['gm'])? "GM":""),
  'REGEN' => $character_magelo_stats['hp_regen_item'],
  'REGEN_cap' => $character_magelo_stats['hp_regen_item_cap'],
  'FT' => $character_magelo_stats['mana_regen_item'],
  'FT_cap' => $character_magelo_stats['mana_regen_item_cap'],
  'DS' => $character_magelo_stats['damage_shield_item'],
  'HASTE' => $character_magelo_stats['haste_item'],
  'ATK_item' => $character_magelo_stats['atk_item'],
  'ATK_item_cap' => $character_magelo_stats['atk_item_cap'],
  'FIRST_NAME' => $character['name'],
  'LAST_NAME' => $character['last_name'],
  'TITLE' => $character['title'],
  'GUILD_NAME' => $guild_name,
  'LEVEL' => $character['level'],
  'CLASS' => $dbclassnames[$character['class']],
  'RACE' => $dbracenames[$character['race']],
  'CLASS_NUM' => $character['class'],
  'DEITY' => $dbdeities[$character['deity']],
  'HP' => $character_magelo_stats['hp_max_total'],
  'MANA' => $character_magelo_stats['mana_max_total'],
  'AC' => $character_magelo_stats['ac_total'],
  'AC_AVOIDANCE' => $character_magelo_stats['ac_avoidance'],
  'AC_MITIGATION' => $character_magelo_stats['ac_mitigation'],
  'AC_WORN' => $character_magelo_stats['ac_item'],
  'AC_SHIELD' => $character_magelo_stats['ac_shield'],
  'ATK' => $character_magelo_stats['atk_total'],
  'STR' => $character_magelo_stats['STR_total'],
  'STA' => $character_magelo_stats['STA_total'],
  'DEX' => $character_magelo_stats['DEX_total'],
  'AGI' => $character_magelo_stats['AGI_total'],
  'INT' => $character_magelo_stats['INT_total'],
  'WIS' => $character_magelo_stats['WIS_total'],
  'CHA' => $character_magelo_stats['CHA_total'],
  'POISON' => $character_magelo_stats['PR_total'],
  'FIRE' => $character_magelo_stats['FR_total'],
  'MAGIC' => $character_magelo_stats['MR_total'],
  'DISEASE' => $character_magelo_stats['DR_total'],
  'COLD' => $character_magelo_stats['CR_total'],
  'STR_cap' => $character_magelo_stats['STR_cap'],
  'STA_cap' => $character_magelo_stats['STA_cap'],
  'DEX_cap' => $character_magelo_stats['DEX_cap'],
  'AGI_cap' => $character_magelo_stats['AGI_cap'],
  'INT_cap' => $character_magelo_stats['INT_cap'],
  'WIS_cap' => $character_magelo_stats['WIS_cap'],
  'CHA_cap' => $character_magelo_stats['CHA_cap'],
  'POISON_cap' => $character_magelo_stats['PR_cap'],
  'FIRE_cap' => $character_magelo_stats['FR_cap'],
  'MAGIC_cap' => $character_magelo_stats['MR_cap'],
  'DISEASE_cap' => $character_magelo_stats['DR_cap'],
  'COLD_cap' => $character_magelo_stats['CR_cap'],
  'WEIGHT' => $character_magelo_stats['weight'],
  'PP' => (($mypermission['coininventory'])?$language['MESSAGE_DISABLED']:$currency['platinum']),
  'GP' => (($mypermission['coininventory'])?$language['MESSAGE_DISABLED']:$currency['gold']),
  'SP' => (($mypermission['coininventory'])?$language['MESSAGE_DISABLED']:$currency['silver']),
  'CP' => (($mypermission['coininventory'])?$language['MESSAGE_DISABLED']:$currency['copper']),
  'BPP' => (($mypermission['coinbank'])?$language['MESSAGE_DISABLED']:$currency['platinum_bank']),
  'BGP' => (($mypermission['coinbank'])?$language['MESSAGE_DISABLED']:$currency['gold_bank']),
  'BSP' => (($mypermission['coinbank'])?$language['MESSAGE_DISABLED']:$currency['silver_bank']),
  'BCP' => (($mypermission['coinbank'])?$language['MESSAGE_DISABLED']:$currency['copper_bank']),
 
  'L_HEADER_INVENTORY' => $language['CHAR_INVENTORY'],
  'L_HEADER_BANK' => $language['CHAR_BANK'],
  'L_REGEN' => $language['CHAR_REGEN'],
  'L_FT' => $language['CHAR_FT'],
  'L_DS' => $language['CHAR_DS'],
  'L_HASTE' => $language['CHAR_HASTE'],
  'L_HP' => $language['CHAR_HP'],
  'L_MANA' => $language['CHAR_MANA'],
  'L_AC' => $language['CHAR_AC'],
  'L_ATK' => $language['CHAR_ATK'],
  'L_STR' => $language['CHAR_STR'],
  'L_STA' => $language['CHAR_STA'],
  'L_DEX' => $language['CHAR_DEX'],
  'L_AGI' => $language['CHAR_AGI'],
  'L_INT' => $language['CHAR_INT'],
  'L_WIS' => $language['CHAR_WIS'],
  'L_CHA' => $language['CHAR_CHA'],
  'L_POISON' => $language['CHAR_POISON'],
  'L_MAGIC' => $language['CHAR_MAGIC'],
  'L_DISEASE' => $language['CHAR_DISEASE'],
  'L_FIRE' => $language['CHAR_FIRE'],
  'L_COLD' => $language['CHAR_COLD'],
  'L_WEIGHT' => $language['CHAR_WEIGHT'],
  'L_AAS' => $language['BUTTON_AAS'],
  'L_KEYS' => $language['BUTTON_KEYS'],
  'L_FLAGS' => $language['BUTTON_FLAGS'],
  'L_SKILLS' => $language['BUTTON_SKILLS'],
  'L_CORPSE' => $language['BUTTON_CORPSE'],
  'L_INVENTORY' => $language['BUTTON_INVENTORY'],
  'L_FACTION' => $language['BUTTON_FACTION'],
  'L_BOOKMARK' => $language['BUTTON_BOOKMARK'],
  'L_CHARMOVE' => $language['BUTTON_CHARMOVE'],
  'L_CONTAINER' => $language['CHAR_CONTAINER'],
  'L_DONE' => $language['BUTTON_DONE'])
);

//dump inventory items ICONS
foreach ($allitems as $value) {
  if ($value->type() == INVENTORY && $mypermission['bags']) continue; 
  if ($value->type() == EQUIPMENT || $value->type() == INVENTORY)
    $template->assign_block_vars("invitem", array( 
      'SLOT' => $value->slot(),	   
      'ICON' => $value->icon(),
      'ISBAG' => (($value->slotcount() > 0) ? "true":"false"))
    );
}

//dump bags windows
foreach ($allitems as $value) {
  if ($value->type() == INVENTORY && $mypermission['bags']) continue; 
  if ($value->type() == BANK && $mypermission['bank']) continue;
  if ($value->slotcount() > 0)  {
  
    $template->assign_block_vars("bags", array( 
      'SLOT' => $value->slot(),	   
      'ROWS' => floor($value->slotcount()/2))
    );
    
    for ($i = 1;$i <= $value->slotcount(); $i++) 
      $template->assign_block_vars("bags.bagslots", array( 
        'BS_SLOT' => $i)
      );
      
    foreach ($allitems as $subvalue) 
  	 	if ($subvalue->type() == $value->slot()) 
  	 	  $template->assign_block_vars("bags.bagitems", array( 
        	    'BI_SLOT' => $subvalue->slot(),
        	    'BI_RELATIVE_SLOT' => $subvalue->vslot(),
        	    'BI_ICON' => $subvalue->icon())
      		  );
  } 
}

//dump bank items ICONS
if (!$mypermission['bank']) {
	foreach ($allitems as $value) {
	  if ($value->type() == BANK) 
	    $template->assign_block_vars("bankitem", array( 
	      'SLOT' => $value->slot(),	   
	      'ICON' => $value->icon(),
	      'ISBAG' => (($value->slotcount() > 0) ? "true":"false"))
	    );
	}
}

//dump items WINDOWS
foreach ($allitems as $value) {
  if (($value->type() == INVENTORY || ($value->type() > 21 && $value->type() < 30)) && $mypermission['bags']) continue; 
  if (($value->type() == BANK || ($value->type() > 1999 && $value->type() < 2024))&& $mypermission['bank']) continue;
    $template->assign_block_vars("item", array(
      'SLOT' => $value->slot(),	   
      'NAME' => $value->name(),
      'ID' => $value->id(),
      'HTML' => $value->html())
    );
}

$template->pparse('character');


//added to monitor database performance 9/28/2014
if (defined('DB_PERFORMANCE')) print dbp_dump_buffer('query');

include("include/footer.php");

?>
