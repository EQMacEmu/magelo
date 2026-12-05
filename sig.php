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
 *   February 24, 2014 - Changed items to png files (Maudigan c/o Warmonger)
 *   September 26, 2014 - Maudigan
 *      made STR/STA/DEX/etc lowercase to match the db column names
 *      Updated character table name
 *      rewrote the code that pulls guild name/rank
 *      altered character profile initialization to remove redundant query
 ***************************************************************************/

define('INCHARBROWSER', true);
include_once("include/config.php");
include_once("include/debug.php");
include_once("include/sql.php");
include_once("include/global.php");
include_once("include/language.php");
include_once("include/functions.php");
include_once("include/signature_stats.php");

global $game_db;

//exit now and post message if server doesnt have GD installed
if (!SERVER_HAS_GD) {
  print $language['MESSAGE_NO_GD'];
  exit();
}

//paths where files are saved
$path = array(
  'BACKGROUND'	=> 'images/signatures/backgrounds/%s.png',
  'BORDER' 	=> 'images/signatures/borders/%s.png',
  'SCREEN' 	=> 'images/signatures/screens/%s.png',
  'STATBORDER' 	=> 'images/signatures/statborders/%s.png',
  'EPICBORDER' 	=> 'images/signatures/epicborders/%s.png',
  //'EPIC' 	=> 'images/items/item_%s.gif',                          //removed 2/24/2014
  'EPIC' 	=> 'images/items/item_%s.png',                          //added 2/24/2014
  'FONT' 	=> (SERVER_HAS_FREETYPE) ? 'fonts/%s.ttf' : 'fontsold/%s.gdf'
);

//convert passed hex color to RGB
function HexToRGB($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) == 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (strlen($hex) != 6 || !ctype_xdigit($hex)) {
        $hex = 'ffffff';
    }
    return array('r' => hexdec(substr($hex, 0, 2)),
                 'g' => hexdec(substr($hex, 2, 2)),
                 'b' => hexdec(substr($hex, 4, 2)));
}

function signatureAsset($pattern, $name) {
    if (!$name || !is_string($name) || basename($name) !== $name) return false;
    $file = sprintf($pattern, $name);
    return is_file($file) ? $file : false;
}

//get our starting values from _GET or presets
// several parameters are '-' delimited since mod_rewrite can only handle 9 parameters
$defaultcolor   = array( 'r'=>255, 'g'=>255, 'b'=>255 );
$getone = array_pad(explode("-", $_GET['one'] ?? ''), 4, '');
$gettwo = array_pad(explode("-", $_GET['two'] ?? ''), 4, '');
$getstat = array_pad(explode("-", $_GET['stat'] ?? ''), 7, '');
$getbackground = array_pad(explode("-", $_GET['background'] ?? ''), 3, '');

$fontone = signatureAsset($path['FONT'], $getone[0]) ?: sprintf($path['FONT'], SERVER_HAS_FREETYPE ? 'roman' : 'romanhead');
$sizeone = filter_var($getone[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 40]]) ?: 20;
$colorone	= ($getone[2]) ? HexToRGB($getone[2]) : $defaultcolor;
$shadowone	= ($getone[3]) ? 1 : 0;

$fonttwo = signatureAsset($path['FONT'], $gettwo[0]) ?: sprintf($path['FONT'], SERVER_HAS_FREETYPE ? 'roman' : 'arialsub');
$sizetwo = filter_var($gettwo[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 40]]) ?: 10;
$colortwo	= ($gettwo[2]) ? HexToRGB($gettwo[2]) : $defaultcolor;
$shadowtwo	= ($gettwo[3]) ? 1 : 0;

$epicbg		= signatureAsset($path['EPICBORDER'], $_GET['epic'] ?? '');

$statdisplay 	= array();
$statdisplay[0] = ($getstat[2]) ? $getstat[2] : false ;
$statdisplay[1] = ($getstat[3]) ? $getstat[3] : false ;
$statdisplay[2] = ($getstat[4]) ? $getstat[4] : false ;
$statdisplay[3] = ($getstat[5]) ? $getstat[5] : false ;
$statdisplay[4] = ($getstat[6]) ? $getstat[6] : false ;
$statcolor	= ($getstat[1]) ? HexToRGB($getstat[1]) : $defaultcolor;
$statbg		= signatureAsset($path['STATBORDER'], $getstat[0]);

$background 	= signatureAsset($path['BACKGROUND'], $getbackground[1]);
$bgcolor	= ($getbackground[0]) ? HexToRGB($getbackground[0]) : $defaultcolor;
$screen 	= signatureAsset($path['SCREEN'], $getbackground[2]);

$border 	= signatureAsset($path['BORDER'], $_GET['border'] ?? '');

//starting points of text
$line_start_x = 15;
$line_start_y = 12;

//stats constants, starting points, etc
$stat_start_x = 16;
$stat_start_y = 70;
$stat_step_x = 97;
$stat_width = 80;
$stat_height = 18;
$stat_text_y = 2;
$stat_text_x = 8;

//epic constants
$epic_x = 420;
$epic_y = 15;
$epic_icon_offset = 0;
$epic_width_height = 40;
$epic_icon_width_height = 40;

$signaturewidth = 500;
$signatureheight = 100;

//used for outputting errors since any text output will cause broken image links
//should be similar to message_die in functions.php
function png_message_die($error, $message) {
	global $signaturewidth, $signatureheight, $defaultcolor;
	$error_image = imagecreatetruecolor($signaturewidth, $signatureheight);
	$error_color = imagecolorallocate($error_image, $defaultcolor['r'], $defaultcolor['g'], $defaultcolor['b']);
	imagestring($error_image, 5, 10, 30, $error, $error_color);
	imagestring($error_image, 2, 10, 50, $message, $error_color);	
	header("Content-Type: image/png"); 
	imagepng($error_image); 
	exit;
}

if (empty($_GET['char'])) {
    png_message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_CHAR']);
}
if (!is_string($_GET['char']) || !IsAlphaSpace($_GET['char'])) {
    png_message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NAME_ALPHA']);
}

$requestedStats = [];
if ($statbg) {
    foreach ($statdisplay as $label) {
        if (isset(SIGNATURE_STAT_COLUMNS[$label])) {
            $requestedStats[$label] = SIGNATURE_STAT_COLUMNS[$label];
        }
    }
}

// Only identifiers from the fixed signature map enter SQL.
$extraFields = '';
foreach ($requestedStats as $label => $column) {
    $extraFields .= ", s.`$column` AS `$label`";
}
$statsJoin = $requestedStats ? 'LEFT JOIN character_magelo_stats AS s ON s.id = c.id' : '';
if ($epicbg) {
    $extraFields .= ", (SELECT i.icon
                        FROM character_inventory AS inv
                        JOIN items AS i ON i.id = inv.itemid
                        JOIN titles AS t ON t.item_id = i.id
                        WHERE inv.id = c.id AND t.class = c.class
                        ORDER BY i.id DESC LIMIT 1) AS epic_icon";
}
$escapedName = $game_db->real_escape_string($_GET['char']);
$query = <<<SQL
SELECT c.name, c.last_name, c.level, c.race, c.class, c.gm, c.anon,
       g.name AS guild_name, gm.rank AS guild_rank$extraFields
FROM character_data AS c
LEFT JOIN guild_members AS gm ON gm.char_id = c.id
LEFT JOIN guilds AS g ON g.id = gm.guild_id
$statsJoin
WHERE c.name = '{$escapedName}'
SQL;
try {
    $result = $game_db->query($query);
    if ($result === false) {
        throw new RuntimeException('Signature query failed.', $game_db->errno);
    }
    $character = $result->fetch_assoc();
    $result->free();
} catch (RuntimeException $e) {
    error_log('Magelo signature query failed (database error ' . $e->getCode() . ').');
    png_message_die('Database error', 'Unable to read character data.');
}
if ($character === null) {
    png_message_die($language['MESSAGE_ERROR'], $language['MESSAGE_NO_FIND']);
}
$mypermission = GetPermissions($character['gm'], $character['anon']);
if ($mypermission['signatures'] && !isAdmin()) {
    png_message_die($language['MESSAGE_ERROR'], $language['MESSAGE_ITEM_NO_VIEW']);
}
$epicicon = $epicbg && isset($character['epic_icon'])
    ? signatureAsset($path['EPIC'], (string) $character['epic_icon'])
    : false;

/**************************************************
**  DO NOT USE png_message_die past this point   **
**************************************************/

//create image
$image = imagecreatetruecolor($signaturewidth, $signatureheight);

//apply background color
$bgcolor = imagecolorallocate($image, $bgcolor['r'], $bgcolor['g'], $bgcolor['b']);
imagefilledrectangle($image, 0, 0, $signaturewidth - 1, $signatureheight - 1, $bgcolor);

//apply background image
if ($background) {
	$tempimage = imagecreatefrompng($background);
	imagecopy($image, $tempimage, 0, 0, 0, 0, $signaturewidth, $signatureheight);
}

//aply alpha screen to bg
if ($screen) {
	$tempimage = imagecreatefrompng($screen);
	imagecopy($image, $tempimage, 0, 0, 0, 0, $signaturewidth, $signatureheight);
}

//drop epic on if an icon was set earlier
if($epicbg && $epicicon) {
	$tempimage = imagecreatefrompng($epicbg);
	imagecopy($image, $tempimage, $epic_x, $epic_y, 0, 0, $epic_width_height, $epic_width_height);

	//$tempimage = imagecreatefromgif($epicicon);                   //removed 2/24/2014
	$tempimage = imagecreatefrompng($epicicon);                     //added 2/24/2014
	imagecopy($image, $tempimage, $epic_x + $epic_icon_offset, $epic_y + $epic_icon_offset, 0, 0, $epic_icon_width_height , $epic_icon_width_height );

}

// for drawing the 3 lines of text
$black = imagecolorallocate($image, 0, 0, 0);
function drawtext( $image, $text, $size, $font, $color, $offsetx, $offsety, $shadow) {
	global $black;
	$color = imagecolorallocate($image, $color['r'], $color['g'], $color['b']);
	
	if (SERVER_HAS_FREETYPE) {
	  $bbox = imagettfbbox($size, 0, $font, $text);	
  	  $height = abs($bbox[1]) + abs($bbox[5]);
	  $width = abs($bbox[4]) + abs($bbox[0]);
	  $x = $offsetx + abs($bbox[0]);
	  $y = $offsety + abs($bbox[5]);
	  if ($shadow) imagettftext($image, $size, 0, $x+1, $y+1, $black, $font, $text);
	  imagettftext($image, $size, 0, $x, $y, $color, $font, $text);
	}
	else {
	  $hfont = ImageLoadFont($font);
	  $width = ImageFontWidth($hfont) * strlen($text);
	  $height = ImageFontHeight($hfont);
	  if ($shadow) imagestring($image, $hfont, $offsetx+1, $offsety+1, $text, $black);
	  imagestring($image, $hfont, $offsetx, $offsety, $text, $color);
	}
	return array( 'HEIGHT' => $height, 'WIDTH' => $width );
}

//draw line one
$ttftext = $character['name']." ".$character['last_name'];
$ttfreturn = drawtext( $image, $ttftext, $sizeone, $fontone, $colorone, $line_start_x, $line_start_y, $shadowone);
$line_start_y += $ttfreturn['HEIGHT'];

//draw line two
$ttftext = $character['level']." ".$dbracenames[$character['race']]." ".$dbclassnames[$character['class']];
$ttfreturn = drawtext( $image, $ttftext, $sizetwo, $fonttwo, $colortwo, $line_start_x, $line_start_y, $shadowtwo);
$line_start_y += $ttfreturn['HEIGHT'];

//draw line three
if ($character['guild_name']) {
	$ttftext = $guildranks[$character['guild_rank']]." of ".$character['guild_name'];
	$ttfreturn = drawtext( $image, $ttftext, $sizetwo, $fonttwo, $colortwo, $line_start_x, $line_start_y, $shadowtwo);
	$line_start_y += $ttfreturn['HEIGHT'];
}

// Keep the requested positions. A missing snapshot value leaves its box empty.
if ($requestedStats) {
    $statImage = null;
    $statcolor = imagecolorallocate($image, $statcolor['r'], $statcolor['g'], $statcolor['b']);
    foreach ($statdisplay as $i => $value) {
        if (!isset($requestedStats[$value], $character[$value])) {
            continue;
        }
        $statImage ??= imagecreatefrompng($statbg);
        $stattext = $value . ' ' . $character[$value] . ($value === 'HASTE' ? '%' : '');
        imagecopy($image, $statImage, $stat_start_x + $stat_step_x * $i, $stat_start_y, 0, 0, $stat_width, $stat_height);
        imagestring($image, 2, $stat_text_x + $stat_start_x + $stat_step_x * $i, $stat_text_y + $stat_start_y, $stattext, $statcolor);
    }
}

if ($border) {
	$tempimage = imagecreatefrompng($border);
	imagecopy($image, $tempimage, 0, 0, 0, 0, $signaturewidth, $signatureheight);
}

header("Content-Type: image/png"); 
imagepng($image);
