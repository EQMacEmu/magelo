<?php
if (!defined('INCHARBROWSER')) {
    exit;
}

// Signature URL labels and the corresponding game-server snapshot columns.
const SIGNATURE_STAT_COLUMNS = [
    'REGEN' => 'hp_regen_item',
    'FT'    => 'mana_regen_item',
    'DS'    => 'damage_shield_item',
    'HASTE' => 'haste_item',
    'HP'    => 'hp_max_total',
    'MANA'  => 'mana_max_total',
    'ENDR'  => 'end_max_total',
    'AC'    => 'ac_total',
    'ATK'   => 'atk_total',
    'STR'   => 'STR_total',
    'STA'   => 'STA_total',
    'DEX'   => 'DEX_total',
    'AGI'   => 'AGI_total',
    'INT'   => 'INT_total',
    'WIS'   => 'WIS_total',
    'CHA'   => 'CHA_total',
    'PR'    => 'PR_total',
    'FR'    => 'FR_total',
    'MR'    => 'MR_total',
    'DR'    => 'DR_total',
    'CR'    => 'CR_total',
    'WT'    => 'weight',
];
