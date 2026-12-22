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

use qtype_unibio\local\image\image_files;
use qtype_unibio\local\json;
use qtype_unibio\local\mode\image_mode;
use qtype_unibio\local\mode\order_mode;
use qtype_unibio\local\order_desk;

/**
 * Shows biology questions, their feedback and the right answer.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_renderer extends qtype_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_unibio_question $question */
        $question = $qa->get_question();
        $response = ['answer' => $qa->get_last_qt_var('answer')];
        $answer = $question->get_answer($response);
        $definition = $question->get_definition();
        $id = $qa->get_outer_question_div_unique_id() . '-unibio';

        $given = array_diff_key($answer, [order_mode::ORDERS => 0]);
        $data = $question->get_mode()->export_for_template($definition, $answer) + [
            'uniqid' => $id,
            'mode' => $question->biomode,
            'readonly' => (bool)$options->readonly,
            'inputname' => $qa->get_qt_field_name('answer'),
            'answer' => $given ? json::encode($given) : '',
            'error' => $qa->get_state() === question_state::$invalid ? $question->get_validation_error($response) : '',
        ];
        if ($question->get_mode() instanceof image_mode) {
            $images = [];
            foreach ($question->get_mode()->layers($definition, $answer) as $layerid => $layer) {
                $images[$layerid] = ['url' => image_files::url($qa, $layer), 'alt' => $layer->description()];
            }
            $data['images'] = array_values($images);
            // The areas that count are shown only where the right answer is.
            $showanswer = $options->rightanswer && $qa->get_state()->is_finished();
            $data['view']['solution'] = $showanswer ? $question->get_mode()->solution($definition) : [];
        }
        if ($question->get_mode() instanceof order_mode) {
            foreach ($data['tests'] as $index => $test) {
                if ($test['result'] !== null) {
                    $data['tests'][$index]['result']['image'] = $images[$test['id']] ?? null;
                }
            }
            $data += ['usageid' => $qa->get_usage_id(), 'slot' => $qa->get_slot()];
            if (!$options->readonly) {
                order_desk::open($qa);
            }
        }
        $data['view'] = json::encode($data['view']);
        $this->page->requires->js_call_amd('qtype_unibio/student_player', 'init', [$id]);
        return html_writer::div($question->format_questiontext($qa), 'qtext')
            . $this->render_from_template('qtype_unibio/' . $question->biomode, $data);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_unibio_question $question */
        $question = $qa->get_question();
        $response = ['answer' => $qa->get_last_qt_var('answer')];
        if (!$question->is_gradable_response($response)) {
            return '';
        }
        $parts = [];
        $gradedparts = $question->grade_parts($response);
        $total = array_sum(array_column($gradedparts, 'weight'));
        foreach ($gradedparts as $part) {
            $state = question_state::graded_state_for_fraction($part->score);
            $parts[] = [
                'label' => $part->label,
                'verdict' => $state->default_string(true),
                'percent' => format_float(100 * $part->score, 1, true, true),
                'class' => $state->get_feedback_class(),
                'carried' => $part->carried,
                'extra' => $part->weight > 0 ? null : ['percent' => format_float(100 * $part->deduction / $total, 1, true, true)],
                'feedback' => $part->feedback,
            ];
        }
        return $this->render_from_template('qtype_unibio/parts', ['parts' => $parts]);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        return get_string('rightansweris', 'qtype_unibio', s($qa->get_question()->get_right_answer_summary()));
    }
}
