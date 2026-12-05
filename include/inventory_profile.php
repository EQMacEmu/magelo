<?php
if (!defined('INCHARBROWSER')) {
    exit;
}

// The block keeps the character ID local to this one database command.
function loadInventoryProfile(mysqli $db, string $name): array
{
    $escapedName = $db->real_escape_string($name);
    $sql = <<<SQL
BEGIN NOT ATOMIC
    DECLARE v_character_id INT UNSIGNED;

    SET v_character_id = (
        SELECT c.id FROM character_data AS c WHERE c.name = '{$escapedName}'
    );

    SELECT id, name, last_name, title, level, class, race, deity, gm, anon
    FROM character_data WHERE id = v_character_id;

    SELECT platinum, gold, silver, copper,
           platinum_bank, gold_bank, silver_bank, copper_bank
    FROM character_currency WHERE id = v_character_id;

    SELECT s.* FROM character_magelo_stats AS s WHERE s.id = v_character_id;

    SELECT g.name, gm.rank, gm.banker
    FROM guild_members AS gm
    JOIN guilds AS g ON g.id = gm.guild_id
    WHERE gm.char_id = v_character_id
    LIMIT 1;

    SELECT inv.slotid AS myslot, i.*,
           sp_proc.name AS proc_name, sp_worn.name AS worn_name,
           sp_focus.name AS focus_name, sp_click.name AS click_name,
           sp_scroll.name AS scroll_name
    FROM character_inventory AS inv
    JOIN items AS i ON i.id = inv.itemid
    LEFT JOIN spells_new AS sp_proc   ON sp_proc.id   = i.proceffect
    LEFT JOIN spells_new AS sp_worn   ON sp_worn.id   = i.worneffect
    LEFT JOIN spells_new AS sp_focus  ON sp_focus.id  = i.focuseffect
    LEFT JOIN spells_new AS sp_click  ON sp_click.id  = i.clickeffect
    LEFT JOIN spells_new AS sp_scroll ON sp_scroll.id = i.scrolleffect
    WHERE inv.id = v_character_id;
END
SQL;

    $keys = ['character', 'currency', 'stats', 'guild', 'items'];
    $profile = [];
    if (!$db->real_query($sql)) {
        throw new RuntimeException('Could not start the inventory query.', $db->errno);
    }

    foreach ($keys as $key) {
        if ($key !== 'character' && !$db->next_result()) {
            throw new UnexpectedValueException("Missing inventory result for $key.", $db->errno);
        }
        $rows = $db->store_result();
        if ($rows === false) {
            throw new UnexpectedValueException("Could not read inventory result for $key.", $db->errno);
        }
        if ($key === 'items') {
            $profile[$key] = $rows->fetch_all(MYSQLI_ASSOC);
        } else {
            $row = $rows->fetch_assoc();
            if ($row === false) {
                throw new RuntimeException("Failed to fetch inventory row for $key.", $db->errno);
            }
            if ($key === 'stats' && $row === null) {
                // A character can exist before its first saved stats snapshot.
                $row = array_fill_keys(array_column($rows->fetch_fields(), 'name'), null);
            }
            $profile[$key] = $row;
        }
        $rows->free();
    }

    // Consume the block's final status so the connection is ready for its next query.
    while ($db->more_results()) {
        if (!$db->next_result() || $db->field_count !== 0) {
            throw new UnexpectedValueException('Unexpected inventory query result.', $db->errno);
        }
    }
    return $profile;
}
