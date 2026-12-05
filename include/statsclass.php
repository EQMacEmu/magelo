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
 *   February 25, 2014 - added heroic and aug types (Maudigan c/o Kinglykrab)
 *   February 25, 2014 - whitespace cleanup--uncommented (Maudigan)
 ***************************************************************************/
 
 
 
 
if ( !defined('INCHARBROWSER') )
{
	die("Hacking attempt");
}


class stats {

	var $myhp = 0;
	var $mymana = 0;
	var $myendurance = 0;
	var $myAC = 0;
	var $mySTR = 0;
	var $mySTA = 0;
	var $myAGI = 0;
	var $myDEX = 0;
	var $myWIS = 0;
   var $myHSTR = 0; //added 7 lines 2/25/2014
   var $myHSTA = 0;
   var $myHAGI = 0;
   var $myHDEX = 0;
   var $myHWIS = 0;
   var $myHINT = 0;
   var $myHCHA = 0;
	var $myINT = 0;
	var $myCHA = 0;
	var $myMR = 0;
	var $myPR = 0;
	var $myCR = 0;
	var $myFR = 0;
	var $myDR = 0;
   var $myHMR = 0; //added 5 lines 2/25/2014
   var $myHPR = 0;
   var $myHCR = 0;
   var $myHFR = 0;
   var $myHDR = 0;
	var $myFT = 0;
	var $myDS = 0;
	var $myregen = 0;
	var $myattack = 0;
	var $myhaste = 0;
   var $myWT = 0;


   public function additem($row){
      $this->myhp += $row['hp'];
      $this->mymana += $row['mana'];
      $this->myendurance += $row['endur'] ?? 0;
      $this->myAC += $row['ac'];
      $this->mySTR += $row['astr'];
      $this->mySTA += $row['asta'];
      $this->myAGI += $row['aagi'];
      $this->myDEX += $row['adex'];
      $this->myWIS += $row['awis'];
      $this->myINT += $row['aint'];
      $this->myCHA += $row['acha'];
      $this->myHSTR += $row['heroic_str'] ?? 0;  //added 7 lines 2/25/2014
      $this->myHSTA += $row['heroic_sta'] ?? 0;
      $this->myHAGI += $row['heroic_agi'] ?? 0;
      $this->myHDEX += $row['heroic_dex'] ?? 0;
      $this->myHWIS += $row['heroic_wis'] ?? 0;
      $this->myHINT += $row['heroic_int'] ?? 0;
      $this->myHCHA += $row['heroic_cha'] ?? 0;
      $this->myMR += $row['mr'];
      $this->myPR += $row['pr'];
      $this->myCR += $row['cr'];
      $this->myFR += $row['fr'];
      $this->myDR += $row['dr'];
      $this->myHMR += $row['heroic_mr'] ?? 0;  //added 5 lines 2/25/2014
      $this->myHPR += $row['heroic_pr'] ?? 0;
      $this->myHCR += $row['heroic_cr'] ?? 0;
      $this->myHFR += $row['heroic_fr'] ?? 0;
      $this->myHDR += $row['heroic_dr'] ?? 0;
      $this->myFT += $row['manaregen'] ?? 0;
      $this->myDS += $row['damageshield'] ?? 0;
      $this->myregen += $row['regen'] ?? 0;
      $this->myattack += $row['attack'] ?? 0;
      $this->myhaste = max($row['haste'] ?? 0,$this->myhaste); //only save highest haste
   }

   public function addwt($wt) {
      $this->myWT +=  $wt; 
   }

   function hp() {
      return $this->myhp;
   }

   function mana() {
      return $this->mymana;
   }

   function endurance() {
      return $this->myendurance;
   }

   function AC() {
      return $this->myAC;
   }

   function STR() {
      return $this->mySTR;
   }

   function STA() {
      return $this->mySTA;
   }

   function AGI() {
      return $this->myAGI;
   }

   function DEX() {
      return $this->myDEX;
   }

   function WIS() {
      return $this->myWIS;
   }

   function INT() {
      return $this->myINT;
   }

   function CHA() {
      return $this->myCHA;
   }
   
   //added next 7 function 2/25/2014
   function HSTR() { 
      return $this->myHSTR; 
   } 

   function HSTA() { 
      return $this->myHSTA; 
   } 

   function HAGI() { 
      return $this->myHAGI; 
   } 

   function HDEX() { 
      return $this->myHDEX; 
   } 

   function HWIS() { 
      return $this->myHWIS; 
   } 

   function HINT() { 
      return $this->myHINT; 
   } 

   function HCHA() { 
      return $this->myHCHA; 
   }  

   function MR() {
      return $this->myMR;
   }

   function PR() {
      return $this->myPR;
   }

   function CR() {
      return $this->myCR;
   }

   function FR() {
      return $this->myFR;
   }

   function DR() {
      return $this->myDR;
   }
  
  //added next 5 function 2/25/2014
   function HMR() { 
      return $this->myHMR; 
   } 

   function HPR() { 
      return $this->myHPR; 
   } 

   function HCR() { 
      return $this->myHCR; 
   } 

   function HFR() { 
      return $this->myHFR; 
   } 

   function HDR() { 
      return $this->myHDR; 
   }  

   function FT() {
      return $this->myFT;
   }

   function DS() {
      return $this->myDS;
   }

   function regen() {
      return $this->myregen;
   }

   function attack() {
      return $this->myattack;
   }

   function haste() {
      return $this->myhaste; 
   }

   function WT() {
      return $this->myWT;
   }
 
}

?>