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

namespace qtype_unibio\local\image;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\shown_image::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\watermark::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\attempt_code::class)]
/**
 * Tests of images in attempts, their watermarks and the search for a code.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\image\shown_image
 * @covers     \qtype_unibio\local\image\watermark
 * @covers     \qtype_unibio\local\image\attempt_code
 */
final class shown_image_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Start an attempt at a question with images.
     *
     * @param \context $context Context of the activity.
     * @param string $which Name of the test question.
     * @return \question_attempt
     */
    private function start(\context $context, string $which = 'protected'): \question_attempt {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = \question_bank::load_question($generator->create_question('unibio', $which, ['category' => $category->id])->id);
        $quba = \question_engine::make_questions_usage_by_activity('qtype_unibio', $context);
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($question, 1);
        $quba->start_question($slot);
        \question_engine::save_questions_usage_by_activity($quba);
        return $quba->get_question_attempt($slot);
    }

    /**
     * First image of an attempt.
     *
     * @param \question_attempt $qa Attempt.
     * @return shown_image
     */
    private function image(\question_attempt $qa): shown_image {
        $question = $qa->get_question();
        return shown_image::of($qa, $question->get_mode()->layers($question->get_definition())['4x']);
    }

    public function test_each_attempt_has_its_own_tilt(): void {
        $first = $this->start(\context_system::instance());
        $second = $this->start(\context_system::instance());
        $this->assertSame($this->image($first)->frame(), $this->image($first)->frame());
        $this->assertNotSame($this->image($first)->frame(), $this->image($second)->frame());
        $this->assertCount(8, explode(' ', $this->image($first)->frame()));
        [$width, $height] = getimagesizefromstring($this->image($first)->paint());
        $tilt = $this->image($first)->tilt;
        $this->assertSame([$tilt->shownwidth, $tilt->shownheight], [$width, $height]);
    }

    public function test_image_without_protection_is_drawn_anew_too(): void {
        $image = $this->image($this->start(\context_system::instance(), 'anatomy'));
        $this->assertNull($image->frame());
        $this->assertSame('', $image->mark());
        $this->assertSame([400, 300], array_slice(getimagesizefromstring($image->paint()), 0, 2));
    }

    public function test_images_of_a_user_are_drawn_one_after_the_other(): void {
        global $CFG, $DB, $USER;
        $image = $this->image($this->start(\context_system::instance(), 'anatomy'));
        $CFG->lock_factory = \core\lock\db_record_lock_factory::class;
        $image->paint();
        $lock = $DB->get_record('lock_db', ['resourcekey' => "qtype_unibio_paint_{$USER->id}"], '*', MUST_EXIST);
        // It is free again for the next image.
        $this->assertNull($lock->owner);
        $this->assertNotEmpty($image->paint());
    }

    public function test_page_has_the_frame(): void {
        global $PAGE;
        $PAGE->set_url('/');
        $qa = $this->start(\context_system::instance());
        $html = $qa->render(new \question_display_options(), '1');
        $this->assertStringContainsString('data-qtubio-frame="' . $this->image($qa)->frame() . '"', $html);
    }

    public function test_watermark_names_the_person_who_looks(): void {
        $qa = $this->start(\context_system::instance());
        $code = attempt_code::make((int)$qa->get_usage_id(), (int)$qa->get_slot());
        $this->assertSame("$code\nadmin", $this->image($qa)->mark());
        $this->setUser($this->getDataGenerator()->create_user(['username' => 'other']));
        $this->assertSame("$code\nother", $this->image($qa)->mark());
    }

    public function test_text_of_watermarks(): void {
        $user = $this->getDataGenerator()->create_user(
            ['firstname' => 'Ada', 'lastname' => 'Ōe', 'username' => 'ada', 'idnumber' => 'M 17', 'email' => 'ada@example.com']
        );
        $this->assertSame('', watermark::text(null, 'C', $user));
        $this->assertSame('', watermark::text('unknown', 'C', $user));
        $all = 'email,idnumber,username,fullname,code';
        $this->assertSame("C\nAda Ōe\nada\nM 17\nada@example.com", watermark::text($all, 'C', $user));
        // The code replaces what is missing or cannot be written.
        $user->idnumber = '';
        $this->assertSame('C', watermark::text('idnumber', 'C', $user));
        $user->lastname = 'حوراني';
        $this->assertSame("C\nada", watermark::text('fullname,username', 'C', $user));
    }

    public function test_items_of_watermarks(): void {
        $this->assertSame('code,username', watermark::clean(['username' => '1', 'fullname' => '0', 'code' => 1, 'password' => 1]));
        $this->assertSame('code,username', watermark::clean(' username, code,password'));
        $this->assertNull(watermark::clean([]));
        $this->assertNull(watermark::clean(null));
        $boxes = ['code' => 1, 'fullname' => 0, 'username' => 1, 'idnumber' => 0, 'email' => 0];
        $this->assertSame($boxes, watermark::checkboxes('code,username'));
    }

    public function test_codes(): void {
        $code = attempt_code::make(1042, 3);
        $this->assertMatchesRegularExpression('/^1042-3-[0-9A-F]{3}$/', $code);
        $this->assertSame([1042, 3], attempt_code::read(' ' . strtolower($code) . ' '));
        foreach (['', '1042-3', str_replace('1042', '1043', $code), $code . '0', '99999999999-1-000'] as $wrong) {
            $this->assertNull(attempt_code::read($wrong));
        }
    }

    public function test_code_leads_to_the_attempt(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $context = \context_module::instance($generator->create_module('quiz', ['course' => $course->id])->cmid);
        $student = $generator->create_and_enrol($course, 'student');
        $qa = $this->start($context);
        $DB->set_field('question_attempt_steps', 'userid', $student->id, ['questionattemptid' => $qa->get_database_id()]);
        $code = attempt_code::make((int)$qa->get_usage_id(), (int)$qa->get_slot());

        $this->setUser($generator->create_and_enrol($course, 'editingteacher'));
        $found = attempt_code::find($code);
        $this->assertSame((int)$student->id, (int)$found['user']->id);
        $this->assertSame('Kidney', $found['question']);
        $this->assertSame($context->id, $found['context']->id);
        $this->assertNull(attempt_code::find(attempt_code::make((int)$qa->get_usage_id() + 100, 1)));

        // Not for students, teachers of other groups or teachers of other courses.
        $this->setUser($student);
        $this->assertNull(attempt_code::find($code));
        $this->setUser($generator->create_and_enrol($course, 'teacher'));
        $this->assertNull(attempt_code::find($code));
        $this->setUser($generator->create_and_enrol($generator->create_course(), 'editingteacher'));
        $this->assertNull(attempt_code::find($code));
    }

    public function test_search_page_escapes_its_input(): void {
        global $PAGE;
        $PAGE->set_url('/question/type/unibio/trace.php');
        $renderer = $PAGE->get_renderer('qtype_unibio');
        $html = $renderer->trace('"><script>', null);
        $this->assertStringNotContainsString('"><script>', $html);
        $this->assertStringContainsString(get_string('trace_nothing', 'qtype_unibio'), $html);
        $this->assertStringNotContainsString(get_string('trace_nothing', 'qtype_unibio'), $renderer->trace('', null));
        $qa = $this->start(\context_system::instance());
        $found = attempt_code::find(attempt_code::make((int)$qa->get_usage_id(), (int)$qa->get_slot()));
        $this->assertStringContainsString('Kidney', $renderer->trace('x', $found));
    }
}
