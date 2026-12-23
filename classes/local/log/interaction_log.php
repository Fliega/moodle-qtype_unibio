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

namespace qtype_unibio\local\log;

/**
 * Stores what students do in a question, as their browsers report it.
 *
 * The browser sends batches of actions. The time of the browser is kept next to the time of the server, because clocks of students
 * differ. A log supports a decision about a grade; it does not prove anything, because a browser can send what it likes.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class interaction_log {
    /** @var string Table. */
    public const TABLE = 'qtype_unibio_telemetry';

    /** @var string[] Kinds of actions: page shown, field changed, answer restored, connection lost and back. */
    public const KINDS = ['open', 'change', 'restore', 'offline', 'online'];

    /** @var int Most actions in a batch. */
    public const MAX_ACTIONS = 100;

    /** @var int Most characters of a value that are kept. */
    public const MAX_VALUE = 10000;

    /** @var int Most batches for one question attempt, so that nobody can fill the database. */
    public const MAX_BATCHES = 1000;

    /** @var int Most characters of a batch, as JSON. */
    public const MAX_BATCH = 262144;

    /** @var int Most characters of all batches for one question attempt, because the report reads them all at once. */
    public const MAX_TOTAL = 5242880;

    /** @var int Largest time a browser can report, in milliseconds; far in the future, but safe to calculate with. */
    public const MAX_TIME = 10 ** 14;

    /** @var int Seconds a log is kept, unless the administrator chose something else. */
    public const RETENTION = 180 * DAYSECS;

    /**
     * Whether the site allows logs.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return get_config('qtype_unibio', 'logenabled') !== '0';
    }

    /**
     * Let the current user write the log of an attempt.
     *
     * The renderer calls this when the activity shows a question that can be answered, see {@see order_desk::open()}.
     *
     * @param \question_attempt $qa Attempt.
     */
    public static function open(\question_attempt $qa): void {
        global $SESSION;
        $open = $SESSION->qtype_unibio_log ?? [];
        $open[$qa->get_usage_id() . '/' . $qa->get_slot()] = (int)$qa->get_database_id();
        $SESSION->qtype_unibio_log = $open;
    }

    /**
     * Store a batch. A batch that arrives again is ignored, because the browser repeats it if it got no reply.
     *
     * Batches are also taken after the end of an attempt: the last one is sent while the student submits, and others may have
     * waited for the connection. The report shows when they arrived.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @param string $page Random name of the page view.
     * @param int $batch Number of the batch in this page view, from 1.
     * @param int $sent Time in the browser when it sent the batch, in milliseconds.
     * @param array $actions Actions with time, kind, field and value.
     * @throws \moodle_exception If the current user cannot write this log.
     */
    public static function add(int $usageid, int $slot, string $page, int $batch, int $sent, array $actions): void {
        global $DB, $SESSION, $USER;
        $attemptid = $SESSION->qtype_unibio_log[$usageid . '/' . $slot] ?? null;
        if (!$attemptid || !self::is_enabled()) {
            throw new \moodle_exception('error:logclosed', 'qtype_unibio');
        }
        $contextid = $DB->get_field('question_usages', 'contextid', ['id' => $usageid], MUST_EXIST);
        $key = ['questionattemptid' => $attemptid, 'page' => $page, 'batch' => $batch];
        if ($DB->record_exists(self::TABLE, $key)) {
            return;
        }
        if ($DB->count_records(self::TABLE, ['questionattemptid' => $attemptid]) >= self::MAX_BATCHES) {
            throw new \moodle_exception('error:logclosed', 'qtype_unibio');
        }
        $json = json_encode(self::clean($actions), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $length = \core_text::strlen($json);
        if ($length > self::MAX_BATCH || $length + self::stored_length($attemptid) > self::MAX_TOTAL) {
            throw new \moodle_exception('error:logclosed', 'qtype_unibio');
        }
        $received = time();
        try {
            $DB->insert_record(self::TABLE, $key + [
                'contextid' => $contextid,
                'userid' => $USER->id,
                'clockoffset' => $received * 1000 - $sent,
                'actions' => $json,
                'timereceived' => $received,
            ]);
        } catch (\dml_write_exception $e) {
            // The same batch may have arrived twice at the same time.
            if (!$DB->record_exists(self::TABLE, $key)) {
                throw $e;
            }
        }
    }

    /**
     * Characters stored for an attempt.
     *
     * @param int $attemptid Id of the question attempt.
     * @return int
     */
    private static function stored_length(int $attemptid): int {
        global $DB;
        $sum = 'SUM(' . $DB->sql_length('actions') . ')';
        return (int)$DB->get_field_select(self::TABLE, $sum, 'questionattemptid = ?', [$attemptid]);
    }

    /**
     * Drop unknown actions and shorten values.
     *
     * @param array $actions Actions with time, kind, field and value.
     * @return array[] List of time, kind, field and value.
     */
    private static function clean(array $actions): array {
        $clean = [];
        foreach (array_slice($actions, 0, self::MAX_ACTIONS) as $action) {
            if (in_array($action['kind'], self::KINDS, true)) {
                $value = \core_text::substr($action['value'], 0, self::MAX_VALUE);
                $clean[] = [$action['time'], $action['kind'], $action['field'], $value];
            }
        }
        return $clean;
    }

    /**
     * Whether there is a log of an attempt.
     *
     * @param int $attemptid Id of the question attempt.
     * @return bool
     */
    public static function exists(int $attemptid): bool {
        global $DB;
        return $DB->record_exists(self::TABLE, ['questionattemptid' => $attemptid]);
    }

    /**
     * Delete logs that are too old, and those of attempts that no longer exist.
     *
     * Moodle does not tell question types when it deletes an attempt.
     *
     * @param int $retention Seconds to keep a log; 0 to keep it as long as the attempt.
     */
    public static function delete_expired(int $retention): void {
        global $DB;
        if ($retention > 0) {
            $DB->delete_records_select(self::TABLE, 'timereceived < ?', [time() - $retention]);
        }
        $DB->delete_records_select(
            self::TABLE,
            'NOT EXISTS (SELECT 1 FROM {question_attempts} qa WHERE qa.id = {' . self::TABLE . '}.questionattemptid)'
        );
    }
}
