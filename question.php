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

use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\json;
use qtype_unibio\local\mode\mode;
use qtype_unibio\local\mode\registry;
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
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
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

    /** @var bool Whether images are re-encoded for each attempt. */
    public bool $obfuscateimage = true;

    /** @var array Entries of the definition replaced in this attempt. */
    protected array $variant = [];

    #[\Override]
    public function get_num_variants() {
        return $this->rules === null ? 1 : self::VARIANTS;
    }

    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        $this->variant = [];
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
        return ['answer' => json::encode($this->get_mode()->correct_answer($this->get_definition()))];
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
        return $this->get_mode()->summarise($this->get_definition(), $this->get_answer($response)) ?: null;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = part::fraction($this->grade_parts($response));
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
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
            return (int)$args[0] === (int)$this->id;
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
     * The clean answer in a response.
     *
     * @param array $response Response.
     * @return array Empty if nothing was answered.
     */
    public function get_answer(array $response): array {
        $answer = json::decode($response['answer'] ?? null, json::MAX_ANSWER) ?? [];
        return $this->get_mode()->clean_answer($this->get_definition(), $answer);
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
