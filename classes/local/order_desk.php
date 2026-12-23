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

use mod_quiz\quiz_attempt;
use qtype_unibio\event\test_ordered;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\mode\order_mode;

/**
 * Takes orders for results that only the server knows, and records them.
 *
 * Each order is a metadata variable in the first step of the question attempt, with the time as its value. Metadata cannot be
 * changed by a response, survives regrading, and is part of backups and of the privacy export of the question engine.
 * One variable for each order, because question_engine_data_mapper cannot update metadata reliably.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class order_desk {
    /** @var string Start of the names of the metadata variables. */
    private const PREFIX = 'unibio_';

    /** @var int Seconds to wait for another order of the same attempt. */
    private const TIMEOUT = 10;

    /**
     * Let the current user order results in an attempt.
     *
     * The question engine does not know who may answer a question; the activity decides that when it shows the question.
     * So the renderer calls this when the activity shows a question that can be answered.
     *
     * @param \question_attempt $qa Attempt.
     */
    public static function open(\question_attempt $qa): void {
        global $SESSION;
        $open = $SESSION->qtype_unibio_open ?? [];
        $open[$qa->get_usage_id() . '/' . $qa->get_slot()] = true;
        $SESSION->qtype_unibio_open = $open;
    }

    /**
     * What was ordered in an attempt.
     *
     * @param \question_attempt_step $firststep First step of the attempt.
     * @param string[] $ids Ids that can be ordered.
     * @return string[] Ids, first order first.
     */
    public static function orders(\question_attempt_step $firststep, array $ids): array {
        $times = [];
        foreach ($ids as $id) {
            if ($firststep->has_metadata_var(self::PREFIX . $id)) {
                $times[$id] = (int)$firststep->get_metadata_var(self::PREFIX . $id);
            }
        }
        asort($times);
        return array_keys($times);
    }

    /**
     * Order a result. Ordering it again returns it again.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @param string $id What to order.
     * @return array Result with text, imageurl and imagealt.
     * @throws \moodle_exception If the user cannot order this now.
     */
    public static function order(int $usageid, int $slot, string $id): array {
        global $SESSION;
        if (empty($SESSION->qtype_unibio_open[$usageid . '/' . $slot])) {
            throw new \moodle_exception('error:orderclosed', 'qtype_unibio');
        }
        // Two orders at the same time must not both be new.
        $lock = \core\lock\lock_config::get_lock_factory('qtype_unibio')->get_lock("order_{$usageid}_{$slot}", self::TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            return self::record($usageid, $slot, $id);
        } finally {
            $lock->release();
        }
    }

    /**
     * Record an order and get the result.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @param string $id What to order.
     * @return array Result with text, imageurl and imagealt.
     * @throws \moodle_exception If this cannot be ordered now.
     */
    private static function record(int $usageid, int $slot, string $id): array {
        global $CFG;
        require_once($CFG->dirroot . '/question/engine/lib.php');
        $quba = \question_engine::load_questions_usage_by_activity($usageid);
        $qa = $quba->get_question_attempt($slot);
        $question = $qa->get_question();
        if (!$qa->get_state()->is_active() || !self::is_activity_open($quba, $slot)) {
            throw new \moodle_exception('error:orderclosed', 'qtype_unibio');
        }
        $mode = $question instanceof \qtype_unibio_question ? $question->get_mode() : null;
        $definition = $mode instanceof order_mode ? $question->get_definition() : [];
        $results = $mode instanceof order_mode ? $mode->results($definition) : [];
        if (!isset($results[$id])) {
            throw new \invalid_parameter_exception('Nothing with this id can be ordered in this question.');
        }
        if ($qa->get_metadata(self::PREFIX . $id) === null) {
            $quba->set_question_attempt_metadata($slot, self::PREFIX . $id, (string)time());
            \question_engine::save_questions_usage_by_activity($quba);
            test_ordered::from_attempt($qa, $quba->get_owning_context(), $id)->trigger();
        }
        $image = $mode->layers($definition)[$id] ?? null;
        return [
            'text' => $results[$id],
            'imageurl' => $image === null ? '' : image_files::url($qa, $image),
            'imagealt' => $image === null ? '' : $image->description(),
        ];
    }

    /**
     * Whether the activity still accepts answers from the current user.
     *
     * A page that is still open could belong to an attempt that was closed in the meantime. Quizzes finish the questions
     * only when an attempt is submitted, so an overdue or abandoned attempt still has active ones.
     *
     * The time can also be up before the attempt is closed, and in a quiz with sequential navigation a student cannot go back to
     * an earlier page. As for answers, a preview has no time limit.
     *
     * @param \question_usage_by_activity $quba Question usage.
     * @param int $slot Slot of the question.
     * @return bool
     */
    private static function is_activity_open(\question_usage_by_activity $quba, int $slot): bool {
        global $USER;
        if ($quba->get_owning_component() !== 'mod_quiz') {
            return true;
        }
        $attempt = quiz_attempt::create_from_usage_id($quba->get_id());
        if ((int)$attempt->get_userid() !== (int)$USER->id || $attempt->get_state() !== quiz_attempt::IN_PROGRESS) {
            return false;
        }
        if (!$attempt->is_preview_user() && !$attempt->has_capability('mod/quiz:attempt')) {
            return false;
        }
        $due = $attempt->is_preview() ? false : $attempt->get_due_date();
        return ($due === false || time() <= $due) && $attempt->check_page_access((int)$attempt->get_question_page($slot));
    }
}
