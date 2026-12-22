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

use core_text;
use question_classified_response;
use question_possible_response;

/**
 * One row group of the response analysis in the statistics of a quiz: what can happen to a part, and what a student did.
 *
 * Outcomes are the same for every answer and every variant. The report stores the names of parts, so they come from the
 * definition and never from language strings.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class analysed_part {
    /** @var int Longest name the report can store, with room for a number. */
    private const MAX_NAME = 90;

    /** @var string|null Id of the outcome of the student's answer. */
    private ?string $outcome = null;

    /** @var string What the student did. */
    private string $response = '';

    /** @var float Score of the student's answer. */
    private float $score = 0.0;

    /**
     * Create a part.
     *
     * @param string $name Name of the part, in no particular language.
     * @param float $share Share of the marks from 0 to 1.
     * @param array $outcomes Usual scores by the ids of the outcomes; each has a string "outcome:<id>".
     */
    public function __construct(
        /** @var string Name of the part. */
        public readonly string $name,
        /** @var float Share of the marks. */
        private readonly float $share,
        /** @var array Usual scores by the ids of the outcomes. */
        private readonly array $outcomes,
    ) {
    }

    /**
     * Note what the student did.
     *
     * @param string $outcome Id of one of the outcomes.
     * @param string $response What the student did; the name of the outcome if this is empty.
     * @param float|null $score Score if it is not the usual one.
     * @return self
     */
    public function found(string $outcome, string $response = '', ?float $score = null): self {
        $this->outcome = $outcome;
        $this->response = $response === '' ? self::text($outcome) : $response;
        $this->score = $score ?? (float)$this->outcomes[$outcome];
        return $this;
    }

    /**
     * All outcomes for the question engine.
     *
     * @return question_possible_response[] By id; the one without an id stands for an empty answer.
     */
    public function possible(): array {
        $possible = [];
        foreach ($this->outcomes as $id => $score) {
            $possible[$id] = new question_possible_response(self::text($id), $score * $this->share);
        }
        return $possible + ['' => question_possible_response::no_response()];
    }

    /**
     * The outcome of the student's answer for the question engine.
     *
     * @return question_classified_response
     */
    public function classified(): question_classified_response {
        return new question_classified_response($this->outcome, $this->response, $this->score * $this->share);
    }

    /**
     * Parts by names that are short enough and different.
     *
     * @param self[] $parts Parts, always in the same order.
     * @return array<string, self>
     */
    public static function by_name(array $parts): array {
        $named = [];
        foreach ($parts as $part) {
            $short = core_text::substr($part->name, 0, self::MAX_NAME);
            $name = $short;
            for ($number = 2; isset($named[$name]); $number++) {
                $name = $short . ' (' . $number . ')';
            }
            $named[$name] = $part;
        }
        return $named;
    }

    /**
     * Name of an outcome.
     *
     * @param string $outcome Id.
     * @return string
     */
    private static function text(string $outcome): string {
        return get_string('outcome:' . $outcome, 'qtype_unibio');
    }
}
