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

declare(strict_types=1);

namespace qtype_unibio\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use qtype_unibio\local\log\interaction_log;

/**
 * Privacy information: the plugin stores a teacher's last used settings as preferences, and interaction logs of students.
 *
 * Watermarks can show the name or number of the person who looks at an image. They are drawn for each request and not stored.
 *
 * Answers belong to the question engine, which exports and deletes them.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        foreach (['defaultmark', 'penalty', 'cascadegrading', 'obfuscateimage', 'watermark', 'interactionlog'] as $name) {
            $collection->add_user_preference('qtype_unibio_' . $name, 'privacy:preference:' . $name);
        }
        $fields = [];
        foreach (['questionattemptid', 'userid', 'page', 'clockoffset', 'actions', 'timereceived'] as $name) {
            $fields[$name] = 'privacy:log:' . $name;
        }
        $collection->add_database_table(interaction_log::TABLE, $fields, 'privacy:log');
        return $collection;
    }

    #[\Override]
    public static function export_user_preferences(int $userid) {
        self::export($userid, 'defaultmark', static fn(string $value): string => $value);
        self::export($userid, 'penalty', static fn(string $value): string => transform::percentage((float)$value));
        self::export($userid, 'cascadegrading', transform::yesno(...));
        self::export($userid, 'obfuscateimage', transform::yesno(...));
        self::export($userid, 'interactionlog', transform::yesno(...));
        self::export($userid, 'watermark', static fn(string $value): string => $value);
    }

    /**
     * Export one preference if the user has it.
     *
     * @param int $userid User id.
     * @param string $name Name without the plugin name.
     * @param callable $format Function that makes the stored value readable.
     */
    private static function export(int $userid, string $name, callable $format): void {
        $value = get_user_preferences('qtype_unibio_' . $name, null, $userid);
        if ($value !== null) {
            $description = get_string('privacy:preference:' . $name, 'qtype_unibio');
            writer::export_user_preference('qtype_unibio', $name, $format($value), $description);
        }
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $sql = 'SELECT DISTINCT contextid FROM {' . interaction_log::TABLE . '} WHERE userid = :userid';
        return $list->add_from_sql($sql, ['userid' => $userid]);
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $sql = 'SELECT userid FROM {' . interaction_log::TABLE . '} WHERE contextid = :contextid';
        $userlist->add_from_sql('userid', $sql, ['contextid' => $userlist->get_context()->id]);
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $conditions = ['contextid' => $context->id, 'userid' => $contextlist->get_user()->id];
            $attempts = [];
            foreach ($DB->get_records(interaction_log::TABLE, $conditions, 'questionattemptid, id') as $record) {
                $attempts[$record->questionattemptid][] = (object)[
                    'page' => $record->page,
                    'clockoffset' => $record->clockoffset,
                    'actions' => json_decode($record->actions),
                    'timereceived' => transform::datetime($record->timereceived),
                ];
            }
            foreach ($attempts as $attemptid => $batches) {
                $path = [get_string('pluginname', 'qtype_unibio'), get_string('log', 'qtype_unibio'), $attemptid];
                writer::with_context($context)->export_data($path, (object)['batches' => $batches]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $DB->delete_records(interaction_log::TABLE, ['contextid' => $context->id]);
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contextids() as $contextid) {
            $conditions = ['contextid' => $contextid, 'userid' => $contextlist->get_user()->id];
            $DB->delete_records(interaction_log::TABLE, $conditions);
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        foreach ($userlist->get_userids() as $userid) {
            $conditions = ['contextid' => $userlist->get_context()->id, 'userid' => $userid];
            $DB->delete_records(interaction_log::TABLE, $conditions);
        }
    }
}
