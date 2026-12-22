<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Changes of the database.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion Installed version.
 * @return bool
 */
function xmldb_qtype_unibio_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026122207) {
        $table = new xmldb_table('qtype_unibio_options');
        $field = new xmldb_field('watermark', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'obfuscateimage');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026122207, 'qtype', 'unibio');
    }

    if ($oldversion < 2026122208) {
        $table = new xmldb_table('qtype_unibio_options');
        $field = new xmldb_field('interactionlog', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'watermark');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('qtype_unibio_telemetry');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('questionattemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('page', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
        $table->add_field('batch', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('clockoffset', XMLDB_TYPE_INTEGER, '15', null, XMLDB_NOTNULL);
        $table->add_field('actions', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
        $table->add_field('timereceived', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('contextid', XMLDB_KEY_FOREIGN, ['contextid'], 'context', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('attemptpagebatch', XMLDB_INDEX_UNIQUE, ['questionattemptid', 'page', 'batch']);
        $table->add_index('timereceived', XMLDB_INDEX_NOTUNIQUE, ['timereceived']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026122208, 'qtype', 'unibio');
    }

    return true;
}
