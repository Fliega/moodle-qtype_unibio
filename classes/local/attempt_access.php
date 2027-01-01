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

namespace qtype_unibio\local;

/**
 * Finds attempts at biology questions for people who may see the grades of the activity.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attempt_access {
    /** @var string Right to see the grades of everybody. */
    private const CAPABILITY = 'moodle/grade:viewall';

    /**
     * Find an attempt.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @return array|null User, name of the question, context of the activity and time of the start; null if there is no such
     *     attempt or the current user may not know about it.
     */
    public static function find(int $usageid, int $slot): ?array {
        global $DB;
        $sql = "SELECT qas.id, qas.userid, qas.timecreated, qu.contextid, q.name
                  FROM {question_usages} qu
                  JOIN {question_attempts} qa ON qa.questionusageid = qu.id
                  JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id AND qas.sequencenumber = 0
                  JOIN {question} q ON q.id = qa.questionid
                 WHERE qu.id = ? AND qa.slot = ? AND q.qtype = ?";
        $record = $DB->get_record_sql($sql, [$usageid, $slot, 'unibio']);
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
     * Refuses people who can find no attempt at all, because they may see grades nowhere.
     *
     * @return void
     * @throws \required_capability_exception
     */
    public static function require_search(): void {
        if (!self::can_search()) {
            throw new \required_capability_exception(\context_system::instance(), self::CAPABILITY, 'nopermissions', '');
        }
    }

    /**
     * Whether the current user may see grades anywhere: on the site, in a category, in a course or in one activity.
     *
     * Moodle answers this only for one context at a time. The places worth asking about are those where a role of the user
     * meets a permission for that role. Students have none, so the answer is quick for them.
     *
     * @return bool
     */
    public static function can_search(): bool {
        global $DB, $USER;
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        if (has_capability(self::CAPABILITY, \context_system::instance())) {
            return true;
        }
        $roles = get_user_roles_sitewide_accessdata((int)$USER->id)['ra'];
        $roleids = array_unique(array_merge([], ...array_map('array_values', array_values($roles))));
        if (!$roleids) {
            return false;
        }
        [$insql, $params] = $DB->get_in_or_equal($roleids);
        $sql = "SELECT rc.id, rc.roleid, c.path
                  FROM {role_capabilities} rc
                  JOIN {context} c ON c.id = rc.contextid
                 WHERE rc.capability = ? AND rc.permission = ? AND rc.roleid $insql";
        $permissions = $DB->get_records_sql($sql, [self::CAPABILITY, CAP_ALLOW, ...$params]);
        $places = [];
        foreach ($roles as $path => $assigned) {
            foreach ($permissions as $permission) {
                $place = isset($assigned[$permission->roleid]) ? self::lower_path((string)$path, $permission->path) : null;
                if ($place !== null) {
                    $places[$place] = (int)basename($place);
                }
            }
        }
        foreach ($places as $contextid) {
            if (self::can_see_grades_in($contextid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The lower one of two places, where a role and a permission take effect together.
     *
     * @param string $first Path of a context.
     * @param string $second Path of another context.
     * @return string|null Null if neither place lies within the other.
     */
    private static function lower_path(string $first, string $second): ?string {
        if (str_starts_with("$first/", "$second/")) {
            return $first;
        }
        return str_starts_with("$second/", "$first/") ? $second : null;
    }

    /**
     * Whether the current user may see the grades in a context and can enter its course.
     *
     * @param int $contextid Id of the context.
     * @return bool
     */
    private static function can_see_grades_in(int $contextid): bool {
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context || !has_capability(self::CAPABILITY, $context)) {
            return false;
        }
        $course = $context->get_course_context(false);
        // The role stays when an enrolment is suspended.
        return !$course || can_access_course(get_course($course->instanceid), null, '', true);
    }

    /**
     * Whether the current user may know about an attempt.
     *
     * @param \context $context Context of the activity.
     * @param int $userid User who made the attempt.
     * @return bool
     */
    private static function is_visible(\context $context, int $userid): bool {
        if (!has_capability(self::CAPABILITY, $context)) {
            return false;
        }
        if (!$context instanceof \context_module) {
            return true;
        }
        [$course, $cm] = get_course_and_cm_from_cmid($context->instanceid);
        return can_access_course($course) && $cm->uservisible && groups_user_groups_visible($course, $userid, $cm);
    }
}
