<?php
/**
 * Upgrade steps for local_onee_medalhas.
 *
 * This file is executed during upgrades of the plugin. It uses the
 * Moodle XMLDB API to add fields to existing tables or create new tables.
 *
 * The upgrade rule here introduces support for manual selection of
 * activities (gamified vs written phase) and weighting, without requiring
 * gradebook categories. It adds new configuration fields to the existing
 * course configuration table and creates a new table to store the manual
 * selections for each course.
 *
 * @package   local_onee_medalhas
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute upgrade steps between old version and current version.
 *
 * @param int $oldversion The version of the plugin we are upgrading from.
 * @return bool True on success
 */
function xmldb_local_onee_medalhas_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();

    // We bump the plugin version to 2025100404. If the installed version is
    // below this, run the following upgrade logic.
    if ($oldversion < 2025100404) {
        // -----------------------------------------------------------------
        // 1. Alter existing table local_onee_med_config: add new fields
        // -----------------------------------------------------------------
        // Add 'mode' field indicating whether to use gradebook categories
        // ('category') or manual selection ('manual').
        $table = new xmldb_table('local_onee_med_config');
        $field = new xmldb_field('mode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'category', 'escrita_categoryid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Add 'gam_weight' numeric field storing the weight (0–1) of the gamified phase.
        $field = new xmldb_field('gam_weight', XMLDB_TYPE_NUMBER, '10,5', null, XMLDB_NOTNULL, null, '0.60000', 'mode');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Add 'esc_weight' numeric field storing the weight (0–1) of the written phase.
        $field = new xmldb_field('esc_weight', XMLDB_TYPE_NUMBER, '10,5', null, XMLDB_NOTNULL, null, '0.40000', 'gam_weight');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // -----------------------------------------------------------------
        // 2. Create new table local_onee_med_phaseitems to store manual selections
        // -----------------------------------------------------------------
        $table = new xmldb_table('local_onee_med_phaseitems');
        if (!$dbman->table_exists($table)) {
            // Note: When defining a new table using xmldb_table, the
            // add_field() method expects the field name and its attributes
            // inline, not an xmldb_field object. See Moodle docs:
            // https://moodledev.io/docs/apis/plugintypes/local#database-definition
            // Primary key: id
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            // Foreign key referencing local_onee_med_config.id
            $table->add_field('configid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            // Phase name: 'gamificada' or 'escrita'
            $table->add_field('phase', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL, null, null);
            // Optional grade item id for graded activities
            $table->add_field('gradeitemid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            // Optional course module id for activities without grades
            $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            // Weight of this item within the phase (default 1.00000)
            $table->add_field('weight', XMLDB_TYPE_NUMBER, '10,5', null, null, null, '1.00000');
            // Metadata: timestamps and user modifications
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            // Primary key
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            // Non-unique index on configid and phase for quick lookup
            $table->add_index('conf_phase', XMLDB_INDEX_NOTUNIQUE, ['configid', 'phase']);
            // Create the table
            $dbman->create_table($table);
        }

        // Register the successful upgrade savepoint
        upgrade_plugin_savepoint(true, 2025100404, 'local', 'onee_medalhas');
    }

    return true;
}