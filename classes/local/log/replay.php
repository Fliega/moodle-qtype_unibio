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

use qtype_unibio\local\json;

/**
 * Puts the log of an attempt in order and works out the answer after each action.
 *
 * Every page view starts with the whole answer and then lists changed fields, so each page view is replayed on its own.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class replay {
    /** @var array[] Entries with time, received, kind, field, value and answer, in the order of their time. */
    public readonly array $entries;

    /** @var int Batches that never arrived although later ones did. */
    public readonly int $missing;

    /**
     * Read the log of an attempt.
     *
     * @param int $attemptid Id of the question attempt.
     */
    public function __construct(int $attemptid) {
        global $DB;
        $pages = [];
        $fields = 'id, page, batch, clockoffset, actions, timereceived';
        $records = $DB->get_records(interaction_log::TABLE, ['questionattemptid' => $attemptid], 'batch, id', $fields);
        foreach ($records as $record) {
            $pages[$record->page][] = $record;
        }
        $entries = [];
        $missing = 0;
        foreach ($pages as $batches) {
            $missing += (int)end($batches)->batch - count($batches);
            array_push($entries, ...self::replay_page($batches));
        }
        usort($entries, static fn(array $a, array $b): int => $a['time'] <=> $b['time']);
        $this->entries = $entries;
        $this->missing = $missing;
    }

    /**
     * Replay a page view.
     *
     * @param \stdClass[] $batches Records in the order of their numbers.
     * @return array[] Entries.
     */
    private static function replay_page(array $batches): array {
        $entries = [];
        // The answer is unknown until the page view reports it as a whole.
        $answer = null;
        foreach ($batches as $batch) {
            foreach (json_decode($batch->actions, true) ?: [] as [$time, $kind, $field, $value]) {
                $answer = self::apply($answer, $kind, $field, $value);
                // A time that is out of range cannot be converted; the server knows at least when the entry arrived.
                $known = is_int($time) && abs($time) <= interaction_log::MAX_TIME;
                $entries[] = [
                    'time' => $known ? intdiv($time + (int)$batch->clockoffset, 1000) : (int)$batch->timereceived,
                    'received' => (int)$batch->timereceived,
                    'kind' => $kind,
                    'field' => $field,
                    'value' => $kind === 'change' ? $value : '',
                    'answer' => $answer,
                ];
            }
        }
        return $entries;
    }

    /**
     * The answer after an action.
     *
     * @param array|null $answer Answer before it.
     * @param string $kind Kind of the action.
     * @param string $field Field that changed.
     * @param string $value New value of the field, or the whole answer.
     * @return array|null Answer as the browser would send it, or null if it is not known.
     */
    private static function apply(?array $answer, string $kind, string $field, string $value): ?array {
        if ($kind === 'open' || $kind === 'restore') {
            return json::decode($value);
        }
        $part = $answer ? array_key_first($answer) : null;
        if ($kind === 'change' && is_array($answer[$part] ?? null)) {
            $answer[$part][$field] = $value;
        }
        return $answer;
    }
}
