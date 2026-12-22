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

namespace qtype_unibio\local\mode;

use qtype_unibio\local\analysed_part;
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\part;

/**
 * One kind of biology task.
 *
 * A mode holds no state. Definitions come from the teacher and were checked before saving; answers come from the browser
 * and can contain anything, so {@see mode::clean_answer()} runs before every other method that takes an answer.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface mode {
    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[] Messages; none if the definition can be used.
     */
    public function check_definition(array $definition): array;

    /**
     * Problems in the rules for random variants.
     *
     * @param array $rules Decoded rules.
     * @return string[] Messages.
     */
    public function check_rules(array $rules): array;

    /**
     * Parts of the definition that a variant replaces.
     *
     * @param array $rules Checked rules.
     * @param deterministic_rng $rng Random numbers of the variant.
     * @return array Entries that replace those of the definition.
     */
    public function build_variant(array $rules, deterministic_rng $rng): array;

    /**
     * The task without anything that gives away the answer.
     *
     * Implementations list what a student may see. They never copy a definition and remove entries, because new or
     * misspelt entries would then reach the browser.
     *
     * @param array $definition Definition.
     * @return array
     */
    public function student_view(array $definition): array;

    /**
     * Bring an answer into its standard form and drop what does not belong to the task.
     *
     * @param array $definition Definition.
     * @param array $answer Decoded answer from the browser.
     * @return array Empty if nothing was answered.
     */
    public function clean_answer(array $definition, array $answer): array;

    /**
     * Whether every part of the task has an answer.
     *
     * @param array $definition Definition.
     * @param array $answer Clean answer.
     * @return bool
     */
    public function is_complete(array $definition, array $answer): bool;

    /**
     * The right answer in the form the browser sends.
     *
     * @param array $definition Definition.
     * @return array
     */
    public function correct_answer(array $definition): array;

    /**
     * Grade an answer.
     *
     * @param array $definition Definition.
     * @param array $answer Clean answer.
     * @param bool $cascade Whether errors are carried forward.
     * @param float $penalty Deducted for each wrong item the student added, as a share of an average right one.
     * @return part[]
     */
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array;

    /**
     * What a student did with each part of the task, for the statistics of a quiz.
     *
     * Parts and their outcomes depend on the definition only. Deductions are not shown, because they belong to no part.
     *
     * @param array $definition Definition.
     * @param array $answer Clean answer; it may be empty.
     * @param bool $cascade Whether errors are carried forward.
     * @return analysed_part[] Always the same parts in the same order.
     */
    public function analyse(array $definition, array $answer, bool $cascade): array;

    /**
     * An answer as plain text for reports.
     *
     * @param array $definition Definition.
     * @param array $answer Clean answer.
     * @return string
     */
    public function summarise(array $definition, array $answer): string;

    /**
     * The task as plain text for reports.
     *
     * @param array $definition Definition.
     * @return string
     */
    public function summarise_task(array $definition): string;

    /**
     * Data for the template qtype_unibio/<mode name>.
     *
     * The entry "view" goes to the script that draws the task: the student view, with names in the language of the user.
     *
     * @param array $definition Definition.
     * @param array $answer Clean answer.
     * @return array
     */
    public function export_for_template(array $definition, array $answer): array;
}
