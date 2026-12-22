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

namespace qtype_unibio\local\image;

/**
 * The code of an attempt in watermarks, for example 1042-3-7FA: question usage, slot and three letters against typing errors.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attempt_code {
    /**
     * The code of an attempt.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @return string
     */
    public static function make(int $usageid, int $slot): string {
        return "$usageid-$slot-" . strtoupper(substr(sha1("unibio $usageid $slot"), 0, 3));
    }

    /**
     * Read a code.
     *
     * @param string $code Code as somebody typed it.
     * @return int[]|null Id of the question usage and slot, or null if the code is wrong.
     */
    public static function read(string $code): ?array {
        $code = strtoupper(preg_replace('/\s+/', '', $code));
        if (!preg_match('/^(\d{1,10})-(\d{1,5})-[0-9A-F]{3}$/', $code, $found)) {
            return null;
        }
        [$usageid, $slot] = [(int)$found[1], (int)$found[2]];
        return self::make($usageid, $slot) === $code ? [$usageid, $slot] : null;
    }

    /**
     * Find the attempt of a code. Only people who may see the grades of the activity get a result.
     *
     * @param string $code Code as somebody typed it.
     * @return array|null User, name of the question, context of the activity and time of the start; null if there is no such
     *     attempt or the current user may not know about it.
     */
    public static function find(string $code): ?array {
        global $DB;
        $place = self::read($code);
        if ($place === null) {
            return null;
        }
        $sql = "SELECT qas.id, qas.userid, qas.timecreated, qu.contextid, q.name
                  FROM {question_usages} qu
                  JOIN {question_attempts} qa ON qa.questionusageid = qu.id
                  JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id AND qas.sequencenumber = 0
                  JOIN {question} q ON q.id = qa.questionid
                 WHERE qu.id = ? AND qa.slot = ? AND q.qtype = ?";
        $record = $DB->get_record_sql($sql, [...$place, 'unibio']);
        $context = $record ? \context::instance_by_id((int)$record->contextid, IGNORE_MISSING) : false;
        $user = $record ? \core_user::get_user((int)$record->userid) : false;
        if (!$context || !$user || !self::is_visible($context, (int)$user->id)) {
            return null;
        }
        return [
            'user' => $user,
            'question' => $record->name,
            'context' => $context,
            'time' => (int)$record->timecreated,
        ];
    }

    /**
     * Whether the current user may know about an attempt.
     *
     * @param \context $context Context of the activity.
     * @param int $userid User who made the attempt.
     * @return bool
     */
    private static function is_visible(\context $context, int $userid): bool {
        if (!has_capability('moodle/grade:viewall', $context)) {
            return false;
        }
        if (!$context instanceof \context_module) {
            return true;
        }
        [$course, $cm] = get_course_and_cm_from_cmid($context->instanceid);
        return can_access_course($course) && $cm->uservisible && groups_user_groups_visible($course, $userid, $cm);
    }
}
