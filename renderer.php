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

use qtype_unibio\local\attempt_access;
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\editor\schema;
use qtype_unibio\local\editor\template_library;
use qtype_unibio\local\image\attempt_code;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\image\layer;
use qtype_unibio\local\image\shown_image;
use qtype_unibio\local\browser_copies;
use qtype_unibio\local\json;
use qtype_unibio\local\log\interaction_log;
use qtype_unibio\local\log\replay;
use qtype_unibio\local\mode\image_mode;
use qtype_unibio\local\mode\mode;
use qtype_unibio\local\mode\order_mode;
use qtype_unibio\local\mode\registry;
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
    /** @var int Entries on a page of the interaction log. */
    private const LOG_PAGE = 100;

    /** @var question_display_options|null Display options while the feedback of a question is rendered. */
    private ?question_display_options $feedbackoptions = null;

    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_unibio_question $question */
        $question = $qa->get_question();
        $response = ['answer' => $qa->get_last_qt_var('answer')];
        $answer = $question->get_answer($response);
        $definition = $question->get_definition();
        $id = $qa->get_outer_question_div_unique_id() . '-unibio';

        $given = array_diff_key($answer, [order_mode::ORDERS => 0]);
        $data = $this->task_data(
            $question->get_mode(),
            $definition,
            $answer,
            static fn(layer $layer): array => [
                'url' => image_files::url($qa, $layer),
                'frame' => shown_image::of($qa, $layer)?->frame(),
            ],
            $options->rightanswer && $qa->get_state()->is_finished()
        ) + [
            'uniqid' => $id,
            'mode' => $question->biomode,
            'readonly' => (bool)$options->readonly,
            'inputname' => $qa->get_qt_field_name('answer'),
            'answer' => $given ? json::encode($given) : '',
            'error' => $qa->get_state() === question_state::$invalid ? $question->get_validation_error($response) : '',
        ];
        if ($question->get_mode() instanceof order_mode) {
            $data += ['usageid' => $qa->get_usage_id(), 'slot' => $qa->get_slot()];
            if (!$options->readonly) {
                order_desk::open($qa);
            }
        }
        $this->page->requires->js_call_amd('qtype_unibio/student_player', 'init', [$id]);
        return html_writer::div($question->format_questiontext($qa), 'qtext')
            . $this->render_from_template('qtype_unibio/' . $question->biomode, $data)
            . $this->attempt_data($qa, $id, (bool)$options->readonly);
    }

    /**
     * What the script needs to restore and log answers, and the link to the log.
     *
     * @param question_attempt $qa Attempt.
     * @param string $id Id of the wrapper of the task.
     * @param bool $readonly Whether the question can no longer be answered.
     * @return string HTML; empty if the attempt is not stored.
     */
    private function attempt_data(question_attempt $qa, string $id, bool $readonly): string {
        global $USER;
        $attemptid = (int)$qa->get_database_id();
        if (!$attemptid) {
            return '';
        }
        $place = ['usageid' => (int)$qa->get_usage_id(), 'slot' => (int)$qa->get_slot()];
        $logged = $qa->get_question()->interactionlog;
        $writes = $logged && !$readonly && interaction_log::is_enabled();
        if ($writes) {
            interaction_log::open($qa);
        }
        if (!$readonly) {
            browser_copies::remember($qa);
        }
        $reads = $logged && $readonly && interaction_log::exists($attemptid) && attempt_access::find(...$place);
        return $this->render_from_template('qtype_unibio/attempt', $place + [
            'uniqid' => $id,
            'userid' => (int)$USER->id,
            'saved' => (string)$qa->get_last_qt_var('answer'),
            'received' => json::encode(browser_copies::export_received($qa, 'answer')),
            'readonly' => $readonly,
            'log' => $writes,
            'logurl' => $reads ? $this->log_url(...$place)->out(false) : null,
        ]);
    }

    /**
     * Address of the interaction log of an attempt.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @return moodle_url
     */
    private function log_url(int $usageid, int $slot): moodle_url {
        return new moodle_url('/question/type/unibio/log.php', ['usageid' => $usageid, 'slot' => $slot]);
    }

    /**
     * The interaction log of an attempt.
     *
     * @param question_attempt $qa Attempt.
     * @param array $attempt Result of {@see attempt_access::find()}.
     * @param replay $replay Log.
     * @param int $page Page, from 0.
     * @return string HTML.
     */
    public function log(question_attempt $qa, array $attempt, replay $replay, int $page): string {
        /** @var qtype_unibio_question $question */
        $question = $qa->get_question();
        $format = get_string('strftimedatetimeaccurate', 'langconfig');
        $entries = [];
        foreach (array_slice($replay->entries, $page * self::LOG_PAGE, self::LOG_PAGE) as $entry) {
            $entries[] = [
                'time' => userdate($entry['time'], $format),
                'received' => userdate($entry['received'], $format),
                'action' => get_string('log:' . $entry['kind'], 'qtype_unibio'),
                'field' => $entry['field'],
                'value' => $entry['value'],
                'answer' => $entry['answer'] === null ? null : ['text' => $question->summarise_logged($entry['answer'])],
            ];
        }
        $url = $this->log_url((int)$qa->get_usage_id(), (int)$qa->get_slot());
        return $this->render_from_template('qtype_unibio/log', [
            'attempt' => $this->attempt_details($attempt),
            'entries' => $entries,
            'hasentries' => (bool)$entries,
            'missing' => $replay->missing,
            'paging' => $this->output->paging_bar(count($replay->entries), $page, self::LOG_PAGE, $url),
        ]);
    }

    /**
     * Who made an attempt, where and when.
     *
     * @param array $attempt Result of {@see attempt_access::find()}.
     * @return array Data for the template qtype_unibio/attempt_details.
     */
    private function attempt_details(array $attempt): array {
        $context = $attempt['context'];
        return [
            'user' => fullname($attempt['user'], has_capability('moodle/site:viewfullnames', $context)),
            'userurl' => (new moodle_url('/user/profile.php', ['id' => $attempt['user']->id]))->out(false),
            'activity' => $context->get_context_name(false, false, false),
            'activityurl' => $context->get_url()->out(false),
            'question' => format_string($attempt['question'], true, ['context' => $context]),
            'time' => userdate($attempt['time']),
        ];
    }

    /**
     * A task as students will see it, for the editor. It belongs to no attempt, so tests cannot be ordered in it.
     *
     * @param array $definition Checked definition.
     * @param array $rules Checked rules for random variants; the first variant is shown.
     * @param string[] $urls Addresses of the images by file name.
     * @param bool $showanswer Whether to fill in the right answer.
     * @return string HTML.
     */
    public function preview(array $definition, array $rules, array $urls, bool $showanswer): string {
        $mode = registry::get($definition['mode']);
        if ($rules) {
            $definition = array_merge($definition, $mode->build_variant($rules, new deterministic_rng(crc32('unibio_1'))));
        }
        $answer = $showanswer ? $mode->correct_answer($definition) : [];
        $data = $this->task_data(
            $mode,
            $definition,
            $answer,
            static fn(layer $layer): array => ['url' => $urls[$layer->filename], 'frame' => null],
            $showanswer
        );
        return $this->render_from_template('qtype_unibio/' . $definition['mode'], $data + [
            'uniqid' => html_writer::random_id('qtubio-preview'),
            'mode' => $definition['mode'],
            'readonly' => $showanswer || $mode instanceof order_mode,
            'inputname' => '',
            'answer' => '',
            'error' => '',
        ]);
    }

    /**
     * Data of a task that depend on its mode only.
     *
     * @param mode $mode Mode.
     * @param array $definition Definition.
     * @param array $answer Clean answer.
     * @param Closure $image Gets a layer and returns the address of its image and the frame, see {@see shown_image::frame()}.
     * @param bool $showanswer Whether the right areas may be shown.
     * @return array
     */
    private function task_data(mode $mode, array $definition, array $answer, Closure $image, bool $showanswer): array {
        $data = $mode->export_for_template($definition, $answer);
        if ($mode instanceof image_mode) {
            $images = [];
            foreach ($mode->layers($definition, $answer) as $id => $layer) {
                $images[$id] = $image($layer) + ['alt' => $layer->description()];
            }
            $data['images'] = array_values($images);
            $data['view']['solution'] = $showanswer ? $mode->solution($definition) : [];
        }
        if ($mode instanceof order_mode) {
            foreach ($data['tests'] as $index => $test) {
                if ($test['result'] !== null) {
                    $data['tests'][$index]['result']['image'] = $images[$test['id']] ?? null;
                }
            }
        }
        $data['view'] = json::encode($data['view']);
        return $data;
    }

    /**
     * The visual editor.
     *
     * @param int $contextid Context of the question category.
     * @param bool $new Whether the question is new, so that the templates are open.
     * @return string HTML.
     */
    public function editor(int $contextid, bool $new): string {
        $schema = schema::all();
        $templates = [];
        foreach (template_library::all() as $name => $mode) {
            $image = template_library::has_image($name) ? "templates/$name" : "modes/$mode";
            $templates[] = [
                'name' => $name,
                'mode' => $mode,
                'modename' => $schema[$mode]['name'],
                'title' => get_string('template:' . $name, 'qtype_unibio'),
                'image' => $this->image_url($image, 'qtype_unibio')->out(false),
            ];
        }
        $modes = [];
        foreach ($schema as $name => $mode) {
            $modes[] = ['name' => $name, 'title' => $mode['name']];
        }
        $id = html_writer::random_id('qtubio-editor');
        $this->page->requires->js_call_amd('qtype_unibio/editor', 'init', [$id]);
        return $this->render_from_template('qtype_unibio/editor', [
            'uniqid' => $id,
            'contextid' => $contextid,
            'schema' => json::encode($schema),
            'modes' => $modes,
            'templates' => $templates,
            'new' => $new,
            'stagelabel' => get_string('editor:stage', 'qtype_unibio'),
            'stagehelp' => get_string('editor:stagehelp', 'qtype_unibio'),
            'readonly' => false,
        ]);
    }

    /**
     * The page that finds the attempt of a watermark.
     *
     * @param string $code Code as it was typed; empty before the search.
     * @param array|null $attempt Result of {@see attempt_code::find()}.
     * @return string HTML.
     */
    public function trace(string $code, ?array $attempt): string {
        $found = $attempt === null ? null : $this->attempt_details($attempt);
        return $this->render_from_template('qtype_unibio/trace', [
            'url' => $this->page->url->out(false),
            'code' => $code,
            'found' => $found,
            'nothing' => $found === null && trim($code) !== '',
        ]);
    }

    #[\Override]
    public function feedback(question_attempt $qa, question_display_options $options) {
        $this->feedbackoptions = $options;
        try {
            return parent::feedback($qa, $options);
        } finally {
            $this->feedbackoptions = null;
        }
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_unibio_question $question */
        $question = $qa->get_question();
        $response = ['answer' => $qa->get_last_qt_var('answer')];
        if (!$question->is_gradable_response($response)) {
            return '';
        }
        // Verdicts and scores are shown only if the activity shows them for the whole question.
        $showverdict = (bool)$this->feedbackoptions?->correctness;
        $showscore = $this->feedbackoptions?->marks >= question_display_options::MARK_AND_MAX;
        $parts = [];
        $gradedparts = $question->grade_parts($response);
        $total = array_sum(array_column($gradedparts, 'weight'));
        foreach ($gradedparts as $part) {
            if (!$showverdict && !$showscore && (string)$part->feedback === '') {
                continue;
            }
            $state = question_state::graded_state_for_fraction($part->score);
            $verdict = ['text' => $state->default_string(true), 'class' => $state->get_feedback_class()];
            $score = ['percent' => format_float(100 * $part->score, 1, true, true)];
            $extra = $part->weight > 0 ? null : ['percent' => format_float(100 * $part->deduction / $total, 1, true, true)];
            $parts[] = [
                'label' => $part->label,
                'verdict' => $showverdict ? $verdict : null,
                'score' => $showscore && $extra === null ? $score : null,
                'carried' => $showverdict && $extra === null && $part->carried,
                'extra' => $showscore ? $extra : null,
                'feedback' => $part->feedback,
            ];
        }
        return $parts ? $this->render_from_template('qtype_unibio/parts', ['parts' => $parts]) : '';
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        return get_string('rightansweris', 'qtype_unibio', s($qa->get_question()->get_right_answer_summary()));
    }
}
