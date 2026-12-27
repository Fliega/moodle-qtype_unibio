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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use qtype_unibio\event\log_viewed;
use qtype_unibio\local\attempt_access;
use qtype_unibio\local\log\interaction_log;
use qtype_unibio\local\log\replay;
use qtype_unibio\privacy\provider;
use qtype_unibio\task\delete_logs;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\event\log_viewed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\external\log_actions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\attempt_access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\log\interaction_log::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\log\replay::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\task\delete_logs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_renderer::class)]
/**
 * Tests of the interaction log: writing, reading, privacy and deletion.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\event\log_viewed
 * @covers     \qtype_unibio\external\log_actions
 * @covers     \qtype_unibio\local\attempt_access
 * @covers     \qtype_unibio\local\log\interaction_log
 * @covers     \qtype_unibio\local\log\replay
 * @covers     \qtype_unibio\privacy\provider
 * @covers     \qtype_unibio\task\delete_logs
 * @covers     \qtype_unibio_question
 * @covers     \qtype_unibio_renderer
 */
final class log_actions_test extends \advanced_testcase {
    /** @var int Id of the question usage. */
    private int $usageid;

    /** @var int Slot of the question. */
    private int $slot;

    /**
     * Start an attempt in a course.
     *
     * @param string $template Test question.
     * @param array $data Form data to replace.
     * @return \stdClass Course.
     */
    private function start(string $template = 'gene', array $data = ['interactionlog' => 1]): \stdClass {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Cells & <b>genes']);
        $context = \context_course::instance($course->id);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $record = $generator->create_question('unibio', $template, ['category' => $category->id] + $data);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $quba = \question_engine::make_questions_usage_by_activity('qtype_unibio', $context);
        $quba->set_preferred_behaviour('deferredfeedback');
        $this->slot = $quba->add_question(\question_bank::load_question($record->id), 10);
        $quba->start_question($this->slot);
        \question_engine::save_questions_usage_by_activity($quba);
        $this->usageid = (int)$quba->get_id();
        return $course;
    }

    /**
     * The stored attempt.
     *
     * @return \question_attempt
     */
    private function attempt(): \question_attempt {
        return \question_engine::load_questions_usage_by_activity($this->usageid)->get_question_attempt($this->slot);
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
        return \question_engine::load_questions_usage_by_activity($this->usageid)->render_question($this->slot, $options);
    }

    /**
     * Send a batch.
     *
     * @param int $batch Number of the batch.
     * @param array $actions Lists of seconds since the start of the test, kind, field and value.
     * @param string $page Page view.
     * @param int $behind Seconds the clock of the browser is behind.
     */
    private function send(int $batch, array $actions, string $page = 'abc', int $behind = 0): void {
        $now = (time() - $behind) * 1000;
        $actions = array_map(static fn(array $action): array => [
            'time' => $now + $action[0] * 1000,
            'kind' => $action[1],
            'field' => $action[2] ?? '',
            'value' => $action[3] ?? '',
        ], $actions);
        log_actions::execute($this->usageid, $this->slot, $page, $batch, $now, $actions);
    }

    public function test_log_is_replayed(): void {
        global $DB;
        $this->start();
        $html = $this->show();
        $this->assertStringContainsString('data-qtubio-log', $html);
        $this->assertStringContainsString('Your steps in this question are recorded', $html);
        $this->send(1, [[-60, 'open', '', '{"steps":{}}'], [-50, 'change', 'mrna_strand', 'aug']], 'abc', 3600);
        $this->send(3, [[-20, 'change', 'mrna_strand', 'augc'], [-15, 'hack', 'x', 'y'], [-10, 'offline']], 'abc', 3600);
        $this->send(1, [[-30, 'open', '', '{"steps":{"mrna_strand":"U"}}'], [-5, 'restore', '', '{"steps":{}}']], 'def');
        // The browser sends a batch again if it got no reply.
        $this->send(1, [[-60, 'open', '', '{"steps":{}}']], 'def');
        $this->assertSame(3, $DB->count_records(interaction_log::TABLE));

        $replay = new replay((int)$this->attempt()->get_database_id());
        $this->assertSame(1, $replay->missing);
        $this->assertSame(
            ['open', 'change', 'open', 'change', 'offline', 'restore'],
            array_column($replay->entries, 'kind')
        );
        // Clocks of browsers may be wrong.
        $this->assertEqualsWithDelta(time() - 50, $replay->entries[1]['time'], 5);
        $question = $this->attempt()->get_question();
        $texts = array_map(static fn(array $entry): string => $question->summarise_logged($entry['answer']), $replay->entries);
        $this->assertSame('', $texts[0]);
        $this->assertStringContainsString('AUG', $texts[1]);
        $this->assertStringContainsString('AUGC', $texts[4]);
        $this->assertSame('', $texts[5]);
    }

    public function test_answer_is_unknown_without_the_start(): void {
        $this->start();
        $this->show();
        $this->send(2, [[-5, 'change', 'mrna_strand', 'A']]);
        $this->send(1, [[-5, 'open', '', 'broken'], [-4, 'change', 'x', 'A']], 'def');
        $this->send(1, [[-3, 'open', '', '{"steps":"A"}'], [-2, 'change', 'x', 'A']], 'ghi');
        $replay = new replay((int)$this->attempt()->get_database_id());
        $this->assertSame(1, $replay->missing);
        $this->assertSame([null, null, null], array_column(array_slice($replay->entries, 0, 3), 'answer'));
        $this->assertSame(['steps' => 'A'], $replay->entries[4]['answer']);
    }

    public function test_ordered_tests_are_part_of_the_answer(): void {
        $this->start('clinical');
        $this->assertSame(
            'Tests: thick blood smear; Diagnosis: Plasmodium vivax',
            $this->attempt()->get_question()->summarise_logged(['case' => ['ordered' => 'a3 a9', 'diagnosis' => 'd2']])
        );
    }

    public function test_log_needs_a_question_shown_to_this_user(): void {
        $this->start();
        $this->show(true);
        try {
            $this->send(1, [[0, 'open']]);
            $this->fail('The question was not shown for answering.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:logclosed', $e->errorcode);
        }
        $this->show();
        $this->send(1, [[0, 'open']]);
        set_config('logenabled', 0, 'qtype_unibio');
        $this->assertStringNotContainsString('data-qtubio-log', $this->show());
        $this->expectExceptionMessage(get_string('error:logclosed', 'qtype_unibio'));
        $this->send(2, [[0, 'online']]);
    }

    public function test_nothing_is_logged_unless_chosen(): void {
        $this->start('gene', []);
        $html = $this->show();
        $this->assertStringNotContainsString('data-qtubio-log', $html);
        $this->assertStringContainsString('data-qtubio-restored', $html);
        $this->expectExceptionMessage(get_string('error:logclosed', 'qtype_unibio'));
        $this->send(1, [[0, 'open']]);
    }

    public function test_size_is_limited(): void {
        global $DB;
        $this->start();
        $this->show();
        $long = [[0, 'change', 'mrna_strand', str_repeat('A', interaction_log::MAX_VALUE + 5)]];
        $this->send(1, array_merge($long, array_fill(0, 150, [0, 'change', 'mrna_strand', 'A'])));
        $entries = (new replay((int)$this->attempt()->get_database_id()))->entries;
        $this->assertCount(interaction_log::MAX_ACTIONS, $entries);
        $this->assertSame(interaction_log::MAX_VALUE, max(array_map('strlen', array_column($entries, 'value'))));

        $record = $DB->get_record(interaction_log::TABLE, []);
        $record->actions = '[]';
        $records = [];
        for ($batch = 2; $batch <= interaction_log::MAX_BATCHES; $batch++) {
            $records[] = ['batch' => $batch] + (array)$record;
        }
        $DB->insert_records(interaction_log::TABLE, $records);
        $this->expectExceptionMessage(get_string('error:logclosed', 'qtype_unibio'));
        $this->send(1, [[0, 'open']], 'def');
    }

    public function test_total_size_is_limited(): void {
        global $DB;
        $this->start();
        $this->show();
        $value = str_repeat('A', interaction_log::MAX_VALUE);
        $refused = function (int $batch, int $actions) use ($value): void {
            try {
                $this->send($batch, array_fill(0, $actions, [0, 'change', 'mrna_strand', $value]));
                $this->fail('The batch is too large.');
            } catch (\moodle_exception $e) {
                $this->assertSame('error:logclosed', $e->errorcode);
            }
        };
        // A batch alone.
        $refused(1, interaction_log::MAX_ACTIONS);
        $this->assertSame(0, $DB->count_records(interaction_log::TABLE));
        $this->send(1, array_fill(0, 20, [0, 'change', 'mrna_strand', $value]));

        // All batches of an attempt together.
        $record = $DB->get_record(interaction_log::TABLE, []);
        unset($record->id);
        $count = intdiv(interaction_log::MAX_TOTAL, \core_text::strlen($record->actions));
        $records = [];
        for ($batch = 2; $batch <= $count; $batch++) {
            $records[] = ['batch' => $batch] + (array)$record;
        }
        $DB->insert_records(interaction_log::TABLE, $records);
        $refused($count + 1, 20);
        $this->assertSame($count, $DB->count_records(interaction_log::TABLE));
    }

    public function test_impossible_times(): void {
        global $DB, $PAGE;
        $this->start();
        $this->show();
        foreach ([PHP_INT_MAX, PHP_INT_MIN, interaction_log::MAX_TIME + 1] as $time) {
            $action = ['time' => $time, 'kind' => 'open', 'field' => '', 'value' => '{"steps":{}}'];
            try {
                log_actions::execute($this->usageid, $this->slot, 'abc', 1, time() * 1000, [$action]);
                $this->fail('The time is out of range.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame(0, $DB->count_records(interaction_log::TABLE));
            }
        }
        // Such a time may have been stored before it was checked.
        $this->send(1, [[-9, 'open', '', '{"steps":{}}'], [-5, 'change', 'mrna_strand', 'aug']], 'abc', 3600);
        $actions = json_encode([[PHP_INT_MAX, 'open', '', '{"steps":{}}'], [PHP_INT_MAX, 'change', 'mrna_strand', 'gga']]);
        $DB->set_field(interaction_log::TABLE, 'actions', $actions);
        $replay = new replay((int)$this->attempt()->get_database_id());
        $this->assertCount(2, $replay->entries);
        $this->assertSame($replay->entries[1]['received'], $replay->entries[1]['time']);
        $this->setAdminUser();
        $attempt = attempt_access::find($this->usageid, $this->slot);
        $html = $PAGE->get_renderer('qtype_unibio')->log($this->attempt(), $attempt, $replay, 0);
        $this->assertStringContainsString('mrna_strand: gga', $html);
    }

    public function test_page_name_is_checked(): void {
        $this->start();
        $this->show();
        $this->expectException(\invalid_parameter_exception::class);
        $this->send(1, [[0, 'open']], str_repeat('a', 21));
    }

    public function test_report_is_for_people_who_see_grades(): void {
        global $PAGE;
        $course = $this->start();
        $this->show();
        $this->send(2, [[-9, 'open', '', '{"steps":{}}'], [-5, 'change', 'mrna_strand', '<b>aug']]);
        $this->assertStringNotContainsString('log.php', $this->show(true));
        $this->assertNull(attempt_access::find($this->usageid, $this->slot));

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $this->assertStringContainsString("log.php?usageid=$this->usageid&amp;slot=$this->slot", $this->show(true));
        $attempt = attempt_access::find($this->usageid, $this->slot);
        $qa = $this->attempt();
        $renderer = $PAGE->get_renderer('qtype_unibio');
        $html = $renderer->log($qa, $attempt, new replay((int)$qa->get_database_id()), 0);
        $this->assertStringContainsString(fullname($attempt['user']), $html);
        $this->assertStringContainsString('mrna_strand: &lt;b&gt;aug', $html);
        $this->assertStringContainsString('>Cells &amp; genes</a>', $html);
        $this->assertStringContainsString('never arrived: 1', $html);
        $this->assertStringContainsString('Nothing was recorded', $renderer->log($qa, $attempt, new replay(0), 0));

        $sink = $this->redirectEvents();
        log_viewed::from_attempt($qa, $attempt['context'], (int)$attempt['user']->id)->trigger();
        [$event] = $sink->get_events();
        $this->assertSame((int)$attempt['user']->id, (int)$event->relateduserid);
        $this->assertStringContainsString("usageid=$this->usageid", $event->get_url()->out(false));
        $this->assertStringContainsString('viewed the interaction log', $event->get_description());
        $this->assertSame('Interaction log viewed', $event->get_name());
    }

    public function test_old_and_orphaned_logs_are_deleted(): void {
        global $DB;
        $this->start();
        $this->show();
        $this->send(1, [[0, 'open']]);
        $this->send(2, [[0, 'online']]);
        $task = new delete_logs();
        $this->assertNotEmpty($task->get_name());
        $task->execute();
        $this->assertSame(2, $DB->count_records(interaction_log::TABLE));
        $DB->set_field(interaction_log::TABLE, 'timereceived', time() - 200 * DAYSECS, ['batch' => 1]);
        set_config('logretention', 0, 'qtype_unibio');
        $task->execute();
        $this->assertSame(2, $DB->count_records(interaction_log::TABLE));
        set_config('logretention', 180 * DAYSECS, 'qtype_unibio');
        $task->execute();
        $this->assertSame(1, $DB->count_records(interaction_log::TABLE));
        \question_engine::delete_questions_usage_by_activity($this->usageid);
        $task->execute();
        $this->assertSame(0, $DB->count_records(interaction_log::TABLE));
    }

    public function test_regrade_keeps_the_log(): void {
        $this->start();
        $this->show();
        $this->send(1, [[0, 'open']]);
        $quba = \question_engine::load_questions_usage_by_activity($this->usageid);
        $quba->finish_all_questions();
        $quba->regrade_all_questions(true);
        \question_engine::save_questions_usage_by_activity($quba);
        (new delete_logs())->execute();
        $this->assertTrue(interaction_log::exists((int)$this->attempt()->get_database_id()));
    }

    public function test_privacy(): void {
        global $DB, $USER;
        $course = $this->start();
        $context = \context_course::instance($course->id);
        $user = clone $USER;
        $this->show();
        $this->send(1, [[0, 'open', '', '{"steps":{}}']]);
        $record = $DB->get_record(interaction_log::TABLE, []);
        $other = $this->getDataGenerator()->create_user();
        $add = static fn(int $userid, string $page): int
            => $DB->insert_record(interaction_log::TABLE, ['userid' => $userid, 'page' => $page] + (array)$record);
        $add((int)$other->id, 'other');

        $this->assertEquals([$context->id], provider::get_contexts_for_userid((int)$user->id)->get_contextids());
        $userlist = new userlist($context, 'qtype_unibio');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$user->id, $other->id], $userlist->get_userids());

        $list = new approved_contextlist($user, 'qtype_unibio', [$context->id]);
        provider::export_user_data($list);
        $path = [get_string('pluginname', 'qtype_unibio'), get_string('log', 'qtype_unibio'), $record->questionattemptid];
        $data = writer::with_context($context)->get_data($path);
        $this->assertCount(1, $data->batches);
        $this->assertSame('open', $data->batches[0]->actions[0][1]);

        provider::delete_data_for_user($list);
        $this->assertEquals([$other->id], $DB->get_fieldset_select(interaction_log::TABLE, 'userid', '1 = 1'));
        provider::delete_data_for_users(new approved_userlist($context, 'qtype_unibio', [$other->id]));
        $this->assertSame(0, $DB->count_records(interaction_log::TABLE));
        $add((int)$other->id, 'other');
        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(0, $DB->count_records(interaction_log::TABLE));
    }
}
