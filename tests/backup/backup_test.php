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

namespace qtype_unibio\backup;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use qtype_unibio\local\definition_check;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\json;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/type/unibio/backup/moodle2/backup_qtype_unibio_plugin.class.php');
require_once($CFG->dirroot . '/question/type/unibio/backup/moodle2/restore_qtype_unibio_plugin.class.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_qtype_unibio_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_qtype_unibio_plugin::class)]
/**
 * Tests of backup and restore.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_qtype_unibio_plugin
 * @covers     \restore_qtype_unibio_plugin
 */
final class backup_test extends \advanced_testcase {
    public function test_course_copy_keeps_settings_variant_and_answer(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'preferredbehaviour' => 'deferredfeedback']);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category([
            'contextid' => \context_module::instance($quiz->cmid)->id,
        ]);
        $question = $questiongenerator->create_question('unibio', 'gene', [
            'category' => $category->id,
            'rules' => '{"random_codons": 6}',
        ]);
        quiz_add_quiz_question($question->id, $quiz);
        $attemptid = $this->attempt_quiz((int)$quiz->id, (int)$student->id);

        $newcourseid = $this->backup_and_restore((int)$course->id);

        $newquestionid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {question} WHERE qtype = ?', ['unibio']);
        $this->assertNotEquals((int)$question->id, $newquestionid);
        $old = (array)$DB->get_record('qtype_unibio_options', ['questionid' => $question->id], '*', MUST_EXIST);
        $new = (array)$DB->get_record('qtype_unibio_options', ['questionid' => $newquestionid], '*', MUST_EXIST);
        unset($old['id'], $old['questionid'], $new['id'], $new['questionid']);
        $this->assertSame($old, $new);

        $newquizid = $DB->get_field('quiz', 'id', ['course' => $newcourseid], MUST_EXIST);
        $newattemptid = (int)$DB->get_field('quiz_attempts', 'id', ['quiz' => $newquizid], MUST_EXIST);
        $states = [];
        foreach ([$attemptid, $newattemptid] as $id) {
            $attempt = quiz_attempt::create($id);
            $qa = $attempt->get_question_attempt($attempt->get_slots()[0]);
            $states[] = [
                $qa->get_step(0)->get_qt_var('_variant'),
                $qa->get_last_qt_var('answer'),
                $qa->get_question()->get_correct_response(),
            ];
        }
        $this->assertSame($states[0], $states[1]);
        $this->assertStringContainsString('template_dna_3_to_5', $states[1][0]);
    }

    public function test_course_copy_keeps_images(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $contextid = \context_module::instance($quiz->cmid)->id;
        $category = $questiongenerator->create_question_category(['contextid' => $contextid]);
        $question = $questiongenerator->create_question('unibio', 'anatomy', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);

        $this->backup_and_restore((int)$course->id);

        $newid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {question} WHERE qtype = ?', ['unibio']);
        $this->assertNotEquals((int)$question->id, $newid);
        $hashes = [];
        foreach ([(int)$question->id, $newid] as $id) {
            $loaded = \question_bank::load_question($id);
            $hashes[] = image_files::hashes($loaded, json::decode($loaded->definition));
        }
        $this->assertCount(2, array_filter($hashes[0]));
        $this->assertSame($hashes[0], $hashes[1]);
    }

    public function test_unusable_settings_in_a_backup_are_replaced(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category([
            'contextid' => \context_module::instance($quiz->cmid)->id,
        ]);
        $names = ['No JSON', 'Unknown kind', 'Wrong steps', 'Wrong rules'];
        $definitions = ['broken', '{"mode": "unknown"}', '{"mode": "sequence", "steps": "none"}', null];
        foreach ($names as $index => $name) {
            $question = $questiongenerator->create_question('unibio', 'gene', ['category' => $category->id, 'name' => $name]);
            quiz_add_quiz_question($question->id, $quiz);
            // This is what somebody could write into the file.
            if ($definitions[$index] !== null) {
                $DB->set_field('qtype_unibio_options', 'definition', $definitions[$index], ['questionid' => $question->id]);
            }
            $DB->set_field('qtype_unibio_options', 'rules', '{"random_codons": "many"}', ['questionid' => $question->id]);
            $DB->set_field('qtype_unibio_options', 'negativepenalty', 99, ['questionid' => $question->id]);
        }
        $newcourseid = $this->backup_and_restore((int)$course->id);

        $newquiz = $DB->get_record('quiz', ['course' => $newcourseid], '*', MUST_EXIST);
        $structure = quiz_settings::create((int)$newquiz->id)->get_structure();
        $restored = [];
        foreach ($structure->get_slots() as $slot) {
            $restored[] = (int)$structure->get_question_in_slot($slot->slot)->questionid;
        }
        $this->assertCount(4, $restored);
        foreach ($restored as $id) {
            $question = \question_bank::load_question($id);
            $this->assertSame([], definition_check::definition($question->definition));
            $this->assertNull($question->rules);
            $this->assertEquals(0, $question->negativepenalty);
            $quba = \question_engine::make_questions_usage_by_activity('qtype_unibio', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question($question, 1);
            $quba->start_question($slot);
            $html = $quba->render_question($slot, new \question_display_options());
            $this->assertStringContainsString('TACGGCATGTTACGAATT', $html);
        }
    }

    public function test_settings_the_database_cannot_hold_are_replaced(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category([
            'contextid' => \context_module::instance($quiz->cmid)->id,
        ]);
        $question = $questiongenerator->create_question('unibio', 'gene', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        $this->backup_and_restore((int)$course->id, [
            '<canvaswidth>800</canvaswidth>' => '<canvaswidth>1e30</canvaswidth>',
            '<canvasheight>600</canvasheight>' => '<canvasheight>-5</canvasheight>',
            '<cascadegrading>1</cascadegrading>' => '<cascadegrading>99999999999</cascadegrading>',
            '<interactionlog>0</interactionlog>' => '<interactionlog>often</interactionlog>',
        ]);
        $newid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {question} WHERE qtype = ?', ['unibio']);
        $this->assertNotEquals((int)$question->id, $newid);
        $options = $DB->get_record('qtype_unibio_options', ['questionid' => $newid], '*', MUST_EXIST);
        $this->assertEquals([800, 600, 1, 0], [
            $options->canvaswidth,
            $options->canvasheight,
            $options->cascadegrading,
            $options->interactionlog,
        ]);
    }

    /**
     * Start an attempt and save the right answer.
     *
     * @param int $quizid Quiz id.
     * @param int $userid User id.
     * @return int Attempt id.
     */
    private function attempt_quiz(int $quizid, int $userid): int {
        $quizobj = quiz_settings::create($quizid, $userid);
        $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour('deferredfeedback');
        $attempt = quiz_create_attempt($quizobj, 1, false, time(), false, $userid);
        quiz_start_new_attempt($quizobj, $quba, $attempt, 1, time());
        quiz_attempt_save_started($quizobj, $quba, $attempt);
        $slot = $quba->get_slots()[0];
        $quba->process_action($slot, $quba->get_correct_response($slot));
        \question_engine::save_questions_usage_by_activity($quba);
        return (int)$attempt->id;
    }

    /**
     * Back up a course with its users and restore it into a new course.
     *
     * @param int $courseid Course id.
     * @param array $changes Texts to replace in the file with the questions.
     * @return int Id of the new course.
     */
    private function backup_and_restore(int $courseid, array $changes = []): int {
        global $USER;
        $folder = $this->backup($courseid);
        $file = make_backup_temp_directory($folder) . '/questions.xml';
        $questions = file_get_contents($file);
        foreach ($changes as $from => $to) {
            $this->assertStringContainsString($from, $questions);
            $questions = str_replace($from, $to, $questions);
        }
        file_put_contents($file, $questions);
        $course = get_course($courseid);
        $newcourseid = \restore_dbops::create_new_course(
            $course->fullname . ' copy',
            $course->shortname . '_copy',
            (int)$course->category
        );
        $rc = new \restore_controller(
            $folder,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            (int)$USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return (int)$newcourseid;
    }

    /**
     * Back up a course into an unpacked backup folder.
     *
     * @param int $courseid Course id.
     * @return string Name of the folder in the backup temp folder.
     */
    private function backup(int $courseid): string {
        global $CFG, $USER;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $courseid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            (int)$USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value(true);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $folder = 'qtype_unibio_' . random_string(8);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $CFG->tempdir . '/backup/' . $folder);
        $bc->destroy();
        return $folder;
    }
}
