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

use qtype_unibio\local\analysed_part;
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\image\shown_image;
use qtype_unibio\local\json;
use qtype_unibio\local\mode\image_mode;
use qtype_unibio\local\mode\mode;
use qtype_unibio\local\mode\order_mode;
use qtype_unibio\local\mode\registry;
use qtype_unibio\local\order_desk;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * A biology question in use.
 *
 * The response is one variable, answer: a JSON object written by the browser. It is cleaned whenever it is read. The first
 * step of an attempt stores what the random variant changed, so later changes to the rules do not affect it.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_question extends question_graded_automatically {
    /** @var int Number of variants of a question with random rules. */
    public const VARIANTS = 100;

    /** @var string Name of the mode. */
    public string $biomode = 'sequence';

    /** @var int Width of the drawing area. */
    public int $canvaswidth = 800;

    /** @var int Height of the drawing area. */
    public int $canvasheight = 600;

    /** @var string JSON definition with the answer key. */
    public string $definition = '{}';

    /** @var string|null JSON rules for random variants. */
    public ?string $rules = null;

    /** @var bool Whether errors are carried forward between steps. */
    public bool $cascadegrading = false;

    /** @var float Deducted for each wrong item a student adds, as a share of an average right one. */
    public float $negativepenalty = 0.0;

    /** @var bool Whether images are slightly tilted, differently in each attempt. */
    public bool $obfuscateimage = true;

    /** @var string|null What the watermark on images contains, separated by commas. */
    public ?string $watermark = null;

    /** @var bool Whether the steps of students are logged. */
    public bool $interactionlog = false;

    /** @var array Entries of the definition replaced in this attempt. */
    protected array $variant = [];

    /** @var string[] What the student ordered in this attempt, as recorded by the server. */
    protected array $orders = [];

    #[\Override]
    public function get_num_variants() {
        return $this->rules === null ? 1 : self::VARIANTS;
    }

    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        $this->variant = [];
        $this->orders = [];
        if ($this->rules !== null) {
            // Without the question id, the variants stay the same in the next version of the question.
            $rng = new deterministic_rng(crc32('unibio_' . $variant));
            $this->variant = $this->get_mode()->build_variant(json::decode($this->rules), $rng);
        }
        $step->set_qt_var('_variant', json::encode($this->variant));
    }

    #[\Override]
    public function apply_attempt_state(question_attempt_step $step) {
        $this->variant = json::decode($step->get_qt_var('_variant')) ?? [];
        $this->orders = order_desk::orders($step, array_keys($this->get_results($this->get_definition())));
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $message = parent::validate_can_regrade_with_other_version($otherversion);
        if ($message !== null) {
            return $message;
        }
        // Weights and limits may change, but not the task the student worked on.
        $definition = json::decode($this->definition);
        $otherdefinition = json::decode($otherversion->definition);
        $sametask = $this->biomode === $otherversion->biomode
            && json::decode($this->rules) === json::decode($otherversion->rules)
            && $this->get_mode()->student_view($definition) === $otherversion->get_mode()->student_view($otherdefinition)
            && $this->get_results($definition) === $otherversion->get_results($otherdefinition)
            && image_files::hashes($this, $definition) === image_files::hashes($otherversion, $otherdefinition);
        return $sametask ? null : get_string('regradetaskchanged', 'qtype_unibio');
    }

    #[\Override]
    public function get_question_summary() {
        return parent::get_question_summary() . ' [' . $this->get_mode()->summarise_task($this->get_definition()) . ']';
    }

    #[\Override]
    public function get_expected_data() {
        return ['answer' => PARAM_RAW];
    }

    #[\Override]
    public function get_correct_response() {
        // A response cannot order anything, so this alone may not earn full marks.
        $answer = $this->get_mode()->correct_answer($this->get_definition());
        return ['answer' => json::encode(array_diff_key($answer, [order_mode::ORDERS => 0]))];
    }

    #[\Override]
    public function get_right_answer_summary() {
        $definition = $this->get_definition();
        return $this->get_mode()->summarise($definition, $this->get_mode()->correct_answer($definition));
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return (bool)$this->get_answer($response);
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return $this->get_mode()->is_complete($this->get_definition(), $this->get_answer($response));
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        return $this->get_answer($prevresponse) === $this->get_answer($newresponse);
    }

    #[\Override]
    public function get_validation_error(array $response) {
        return $this->is_complete_response($response) ? '' : get_string('pleaseanswerallparts', 'qtype_unibio');
    }

    #[\Override]
    public function summarise_response(array $response) {
        $summary = $this->get_mode()->summarise($this->get_definition(), $this->get_answer($response));
        // An emptied answer is an empty text. With null, the history of the attempt would show "Saved: {$a}".
        return $summary === '' && !array_key_exists('answer', $response) ? null : $summary;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = part::fraction($this->grade_parts($response));
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function classify_response(array $response) {
        $answer = $this->get_answer($response);
        return array_map(static fn(analysed_part $part): question_classified_response => $answer
            ? $part->classified()
            : question_classified_response::no_response(), $this->analyse($answer));
    }

    /**
     * What a student did with each part of the task.
     *
     * @param array $answer Clean answer; without one, the parts still tell what can happen.
     * @return array<string, analysed_part> Parts by name.
     */
    public function analyse(array $answer): array {
        return analysed_part::by_name($this->get_mode()->analyse($this->get_definition(), $answer, $this->cascadegrading));
    }

    #[\Override]
    public function get_question_definition_for_external_rendering(
        question_attempt $qa,
        question_display_options $options
    ) {
        return $this->get_mode()->student_view($this->get_definition());
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component === 'question' && $filearea === 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        if ($component === image_files::COMPONENT && $filearea === image_files::AREA) {
            $mode = $this->get_mode();
            $shown = $mode instanceof image_mode ? $mode->layers($this->get_definition(), $this->get_answer([])) : [];
            $layer = array_column($shown, null, 'filename')[$args[1] ?? ''] ?? null;
            if ((int)$args[0] !== (int)$this->id || $layer === null) {
                return false;
            }
            shown_image::send_if_requested($qa, $layer);
            return true;
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }

    /**
     * The mode of this question.
     *
     * @return mode
     */
    public function get_mode(): mode {
        return registry::get($this->biomode)
            ?? throw new coding_exception('Unknown mode of biology question: ' . $this->biomode);
    }

    /**
     * The definition with the changes of this attempt's variant. It contains the answer key.
     *
     * @return array
     */
    public function get_definition(): array {
        return array_merge(json::decode($this->definition), $this->variant);
    }

    /**
     * The clean answer in a response, with what the student ordered.
     *
     * @param array $response Response.
     * @return array Empty if nothing was answered or ordered.
     */
    public function get_answer(array $response): array {
        $answer = json::decode($response['answer'] ?? null, json::MAX_ANSWER) ?? [];
        $answer = $this->get_mode()->clean_answer($this->get_definition(), $answer);
        return $this->orders ? [order_mode::ORDERS => $this->orders] + $answer : $answer;
    }

    /**
     * An answer from the interaction log as plain text.
     *
     * @param array $answer Answer as the browser sent it.
     * @return string
     */
    public function summarise_logged(array $answer): string {
        $definition = $this->get_definition();
        $clean = $this->get_mode()->clean_answer($definition, $answer);
        // The log says which tests the student had ordered by then.
        $ordered = array_filter(explode(' ', $clean['case']['ordered'] ?? ''));
        return $this->get_mode()->summarise($definition, $ordered ? [order_mode::ORDERS => $ordered] + $clean : $clean);
    }

    /**
     * Results students can order.
     *
     * @param array $definition Definition.
     * @return array<string, string> Results by id; none if the mode has no orders.
     */
    private function get_results(array $definition): array {
        $mode = $this->get_mode();
        return $mode instanceof order_mode ? $mode->results($definition) : [];
    }

    /**
     * Scores of the parts of a response.
     *
     * @param array $response Response.
     * @return part[]
     */
    public function grade_parts(array $response): array {
        return $this->get_mode()->grade(
            $this->get_definition(),
            $this->get_answer($response),
            $this->cascadegrading,
            $this->negativepenalty
        );
    }
}
