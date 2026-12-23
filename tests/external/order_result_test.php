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

namespace qtype_unibio\external;

use core_external\external_api;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use qtype_unibio\event\test_ordered;
use qtype_unibio\local\order_desk;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\event\test_ordered::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\external\order_result::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\order_desk::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_renderer::class)]
/**
 * Tests of ordering tests in attempts at a clinical case.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\event\test_ordered
 * @covers     \qtype_unibio\external\order_result
 * @covers     \qtype_unibio\local\order_desk
 * @covers     \qtype_unibio_question
 * @covers     \qtype_unibio_renderer
 */
final class order_result_test extends \advanced_testcase {
    /** @var int Id of the question usage. */
    private int $usageid;

    /** @var int Slot of the question. */
    private int $slot;

    /**
     * Start an attempt outside a quiz.
     *
     * @param string $behaviour Behaviour.
     * @param array $data Form data to replace.
     */
    private function start(string $behaviour = 'deferredfeedback', array $data = []): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $record = $generator->create_question('unibio', 'clinical', ['category' => $category->id] + $data);
        $quba = \question_engine::make_questions_usage_by_activity('qtype_unibio', \context_system::instance());
        $quba->set_preferred_behaviour($behaviour);
        $this->slot = $quba->add_question(\question_bank::load_question($record->id), 10);
        $quba->start_question($this->slot);
        \question_engine::save_questions_usage_by_activity($quba);
        $this->usageid = (int)$quba->get_id();
    }

    /**
     * Load the attempt as the next page would.
     *
     * @return \question_usage_by_activity
     */
    private function load(): \question_usage_by_activity {
        return \question_engine::load_questions_usage_by_activity($this->usageid);
    }

    /**
     * Show the question.
     *
     * @param bool $readonly Whether it can no longer be answered.
     * @return string HTML.
     */
    private function show(bool $readonly = false): string {
        $options = new \question_display_options();
        $options->readonly = $readonly;
        return $this->load()->render_question($this->slot, $options);
    }

    /**
     * Order a test through the web service.
     *
     * @param string $test Id of the test.
     * @return array Result.
     */
    private function order(string $test): array {
        return external_api::clean_returnvalue(
            order_result::execute_returns(),
            order_result::execute($this->usageid, $this->slot, $test)
        );
    }

    /**
     * Send an answer.
     *
     * @param array $data Response.
     * @param bool $finish Whether to finish the attempt.
     * @return \question_attempt
     */
    private function answer(array $data, bool $finish = false): \question_attempt {
        $quba = $this->load();
        $quba->process_action($this->slot, $data);
        if ($finish) {
            $quba->finish_all_questions();
        }
        \question_engine::save_questions_usage_by_activity($quba);
        return $this->load()->get_question_attempt($this->slot);
    }

    public function test_result_appears_after_the_order(): void {
        $this->start();
        $html = $this->show();
        $this->assertStringContainsString('Order HIV ELISA', $html);
        foreach (['Enlarged', 'Negative', 'No findings', 'Rings', 'vivax_ring', 'pluginfile.php', 'img-fluid'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
        $sink = $this->redirectEvents();
        $result = $this->order('a3');
        $this->assertSame('Enlarged erythrocytes with fine dots.', $result['text']);
        $this->assertSame('Rings in large cells', $result['imagealt']);
        $this->assertStringEndsWith('/layer3.png', $result['imageurl']);
        $this->assertSame(['text' => 'No findings.', 'imageurl' => '', 'imagealt' => ''], $this->order('a1'));
        // The same order again gives the same result and is not recorded twice.
        $this->assertSame($result, $this->order('a3'));
        $events = array_values(array_filter($sink->get_events(), static fn($event): bool => $event instanceof test_ordered));
        $this->assertCount(2, $events);
        $this->assertSame('a3', $events[0]->other['test']);
        $this->assertSame($this->load()->get_question_attempt($this->slot)->get_database_id(), $events[0]->objectid);
        $this->assertStringContainsString("'a3'", $events[0]->get_description());
        $this->assertSame('Test ordered', $events[0]->get_name());

        $html = $this->show();
        $this->assertStringContainsString('Enlarged erythrocytes', $html);
        $this->assertStringContainsString('alt="Rings in large cells"', $html);
        $this->assertStringContainsString('Order HIV ELISA', $html);
        $this->assertStringNotContainsString('Order thick blood smear', $html);
        $this->assertStringNotContainsString('Negative', $html);
    }

    public function test_orders_count_whatever_the_browser_sends(): void {
        $this->start();
        $this->show();
        $this->order('a2');
        $this->order('a3');
        $qa = $this->answer(['answer' => '{"case": {"diagnosis": "d2", "ordered": "a3"}, "orders": ["a3"]}'], true);
        $this->assertEqualsWithDelta(9.0, $qa->get_mark(), 0.00001);
        $this->assertSame(
            'Tests: HIV ELISA, thick blood smear; Diagnosis: Plasmodium vivax',
            $qa->get_response_summary()
        );
        $this->assertSame('Tests: thick blood smear; Diagnosis: Plasmodium vivax', $qa->get_right_answer_summary());
        $html = $this->show(true);
        $this->assertStringContainsString('10% deducted', $html);
        $this->assertStringContainsString('Not ordered', $html);
        $this->assertStringNotContainsString('No findings', $html);

        // Claiming a test that was not ordered earns nothing.
        $this->start();
        $qa = $this->answer(['answer' => '{"case": {"diagnosis": "d2", "ordered": "a3"}, "orders": ["a3"]}'], true);
        $this->assertEqualsWithDelta(7.5, $qa->get_mark(), 0.00001);
    }

    public function test_orders_without_a_diagnosis_are_graded(): void {
        $this->start();
        $this->show();
        $this->order('a3');
        $qa = $this->answer([], true);
        $this->assertSame(\question_state::$gradedpartial, $qa->get_state());
        $this->assertEqualsWithDelta(2.5, $qa->get_mark(), 0.00001);

        $this->start();
        $this->assertSame(\question_state::$gaveup, $this->answer([], true)->get_state());
    }

    public function test_regrade_keeps_orders(): void {
        $this->start();
        $this->show();
        $this->order('a2');
        $this->answer(['answer' => '{"case": {"diagnosis": "d2"}}'], true);
        $quba = $this->load();
        $quba->regrade_all_questions(true);
        \question_engine::save_questions_usage_by_activity($quba);
        $this->assertEqualsWithDelta(6.5, $this->load()->get_question_mark($this->slot), 0.00001);
        $this->assertStringContainsString('Negative, optical', $this->show(true));
    }

    public function test_version_with_other_results_is_another_task(): void {
        $this->start();
        $question = $this->load()->get_question($this->slot);
        $weights = clone $question;
        $weights->definition = str_replace('"diagnosis_weight": 3', '"diagnosis_weight": 2', $question->definition);
        $this->assertNotSame($question->definition, $weights->definition);
        $this->assertNull($weights->validate_can_regrade_with_other_version($question));
        $results = clone $question;
        $results->definition = str_replace('No findings', 'Shadow', $question->definition);
        $this->assertNotNull($results->validate_can_regrade_with_other_version($question));
    }

    public function test_new_order_makes_a_new_answer(): void {
        $this->start('adaptive');
        $this->show();
        $qa = $this->answer(['answer' => '{"case": {"diagnosis": "d2"}}', '-submit' => 1]);
        $this->assertEqualsWithDelta(7.5, $qa->get_mark(), 0.00001);
        $this->order('a3');
        $qa = $this->answer(['answer' => '{"case": {"diagnosis": "d2", "ordered": "a3"}}', '-submit' => 1]);
        $this->assertSame(2, (int)$qa->get_last_behaviour_var('_try'));
    }

    public function test_images_only_after_the_order(): void {
        $this->start();
        $id = (int)$this->load()->get_question($this->slot)->id;
        $access = fn(string $name): bool => (bool)$this->load()->check_file_access(
            $this->slot,
            new \question_display_options(),
            'qtype_unibio',
            'image',
            [$id, $name],
            false
        );
        $this->assertFalse($access('vivax_ring.png'));
        $this->show();
        $this->order('a3');
        $this->assertTrue($access('vivax_ring.png'));
        $this->assertFalse($access('elisa_negative.png'));
    }

    public function test_order_needs_a_question_shown_to_this_user(): void {
        $this->start();
        // A page that cannot be answered gives no right to order.
        $this->show(true);
        try {
            $this->order('a3');
            $this->fail('The question was not shown.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:orderclosed', $e->errorcode);
        }
        $this->show();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectExceptionMessage(get_string('error:orderclosed', 'qtype_unibio'));
        $this->order('a3');
    }

    public function test_no_orders_after_the_end(): void {
        $this->start();
        $this->show();
        $this->answer(['answer' => '{"case": {"diagnosis": "d2"}}'], true);
        $this->expectExceptionMessage(get_string('error:orderclosed', 'qtype_unibio'));
        $this->order('a3');
    }

    public function test_unknown_tests_are_refused(): void {
        $this->start();
        $this->show();
        $this->expectException(\invalid_parameter_exception::class);
        $this->order('a4');
    }

    public function test_other_modes_have_no_orders(): void {
        $this->start('deferredfeedback', ['definition' => json_encode(\qtype_unibio_test_helper::plasmid()), 'images' => 0]);
        $this->show();
        order_desk::open($this->load()->get_question_attempt($this->slot));
        $this->expectException(\invalid_parameter_exception::class);
        $this->order('a1');
    }

    public function test_quiz_attempts(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $other = $generator->create_and_enrol($course, 'student');
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'preferredbehaviour' => 'deferredfeedback']);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category([
            'contextid' => \context_module::instance($quiz->cmid)->id,
        ]);
        $question = $questiongenerator->create_question('unibio', 'clinical', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        $quizobj = quiz_settings::create((int)$quiz->id, (int)$student->id);
        $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();

        $this->setUser($student);
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, false);
        $this->usageid = (int)$attempt->uniqueid;
        $this->slot = 1;
        $this->show();
        $this->assertSame('No findings.', $this->order('a1')['text']);

        // The page was shown to another student by mistake.
        $this->setUser($other);
        $this->show();
        try {
            $this->order('a3');
            $this->fail('This is the attempt of another student.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:orderclosed', $e->errorcode);
        }

        // The question itself is still open in an overdue attempt.
        $this->setUser($student);
        $this->show();
        $DB->set_field('quiz_attempts', 'state', quiz_attempt::OVERDUE, ['id' => $attempt->id]);
        $this->expectExceptionMessage(get_string('error:orderclosed', 'qtype_unibio'));
        $this->order('a3');
    }

    /**
     * Start an attempt at a quiz with two clinical cases, each on its own page.
     *
     * @param array $settings Settings of the quiz.
     * @param bool $preview Whether a teacher previews the quiz, not a student.
     * @return int Id of the quiz attempt.
     */
    private function start_quiz(array $settings, bool $preview = false): int {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', $settings + [
            'course' => $course->id,
            'preferredbehaviour' => 'deferredfeedback',
            'questionsperpage' => 1,
        ]);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category([
            'contextid' => \context_module::instance($quiz->cmid)->id,
        ]);
        foreach ([1, 2] as $page) {
            $question = $questiongenerator->create_question('unibio', 'clinical', ['category' => $category->id]);
            quiz_add_quiz_question($question->id, $quiz, $page);
        }
        $this->setUser($generator->create_and_enrol($course, $preview ? 'editingteacher' : 'student'));
        $quizobj = quiz_settings::create((int)$quiz->id, (int)$USER->id);
        $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
        $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, false);
        $this->assertSame($preview, (bool)$attempt->preview);
        $this->usageid = (int)$attempt->uniqueid;
        $this->slot = 1;
        $this->show();
        return (int)$attempt->id;
    }

    /**
     * Check that nothing can be ordered now.
     */
    private function assert_closed(): void {
        try {
            $this->order('a3');
            $this->fail('This cannot be ordered any more.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:orderclosed', $e->errorcode);
        }
        $this->assertNull($this->load()->get_question_attempt($this->slot)->get_metadata('unibio_a3'));
    }

    public function test_no_orders_when_time_is_up(): void {
        global $DB;
        $attemptid = $this->start_quiz(['timelimit' => 600]);
        $this->assertSame('No findings.', $this->order('a1')['text']);
        $DB->set_field('quiz_attempts', 'timestart', time() - 700, ['id' => $attemptid]);
        $this->assert_closed();
    }

    public function test_no_orders_after_the_quiz_has_closed(): void {
        global $DB;
        $this->start_quiz([]);
        $DB->set_field('quiz', 'timeclose', time() - 10);
        $this->assert_closed();
    }

    public function test_no_orders_on_an_earlier_page_of_a_sequential_quiz(): void {
        global $DB;
        $attemptid = $this->start_quiz(['navmethod' => 'sequential']);
        $this->assertSame('No findings.', $this->order('a1')['text']);
        $DB->set_field('quiz_attempts', 'currentpage', 1, ['id' => $attemptid]);
        $this->assert_closed();
        // The question on the current page is open.
        $this->slot = 2;
        $this->show();
        $this->assertSame('No findings.', $this->order('a1')['text']);
    }

    public function test_earlier_pages_stay_open_with_free_navigation(): void {
        global $DB;
        $attemptid = $this->start_quiz(['navmethod' => 'free', 'timelimit' => 600]);
        $DB->set_field('quiz_attempts', 'currentpage', 1, ['id' => $attemptid]);
        $this->assertSame('No findings.', $this->order('a1')['text']);
    }

    public function test_no_orders_without_the_right_to_attempt(): void {
        global $DB;
        $this->start_quiz([]);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability('mod/quiz:attempt', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        $this->assert_closed();
    }

    public function test_teachers_can_order_in_a_preview(): void {
        global $DB;
        $attemptid = $this->start_quiz(['timelimit' => 600], true);
        $DB->set_field('quiz_attempts', 'timestart', time() - 700, ['id' => $attemptid]);
        $this->assertSame('No findings.', $this->order('a1')['text']);
    }
}
