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

#[\PHPUnit\Framework\Attributes\CoversClass(attempt_access::class)]
/**
 * Tests of who may look for the attempt of a watermark.
 *
 * @package    qtype_unibio
 * @copyright  2027 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\attempt_access
 */
final class attempt_access_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \context_module Quiz in the course. */
    private \context_module $quiz;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id]);
        $this->quiz = \context_module::instance($quiz->cmid);
    }

    /**
     * Id of a standard role.
     *
     * @param string $shortname Short name.
     * @return int
     */
    private function role(string $shortname): int {
        global $DB;
        return (int)$DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * The current user does not get the page.
     *
     * @param string $who Shown if the page opens.
     */
    private function assert_refused(string $who): void {
        $this->assertFalse(attempt_access::can_search(), $who);
        try {
            attempt_access::require_search();
            $this->fail("Open for: $who");
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    public function test_refused_without_the_right_anywhere(): void {
        global $CFG;
        $generator = $this->getDataGenerator();
        $this->setUser(null);
        $this->assert_refused('nobody');
        $this->setGuestUser();
        $this->assert_refused('guest');
        $this->setUser($generator->create_user());
        $this->assert_refused('person without a course');
        $suspended = $generator->create_user();
        $generator->enrol_user($suspended->id, $this->course->id, 'editingteacher', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->setUser($suspended);
        $this->assertTrue(has_capability('moodle/grade:viewall', $this->quiz));
        $this->assert_refused('suspended teacher');

        $this->setUser($generator->create_and_enrol($this->course, 'student'));
        $this->assert_refused('student');
        $this->expectException(\required_capability_exception::class);
        require($CFG->dirroot . '/question/type/unibio/trace.php');
    }

    public function test_students_of_many_courses_cost_no_more(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $queries = [];
        foreach ([1, 12] as $number) {
            $student = $generator->create_user();
            for ($i = 0; $i < $number; $i++) {
                $generator->enrol_user($student->id, $generator->create_course()->id, 'student');
            }
            $this->setUser($student);
            $before = $DB->perf_get_queries();
            $this->assertFalse(attempt_access::can_search());
            $queries[] = $DB->perf_get_queries() - $before;
        }
        $this->assertLessThanOrEqual($queries[0], $queries[1]);
    }

    public function test_right_forbidden_in_the_course(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $context = \context_course::instance($this->course->id);
        assign_capability('moodle/grade:viewall', CAP_PROHIBIT, $this->role('editingteacher'), $context->id, true);
        $this->setUser($teacher);
        $this->assert_refused('teacher without grades');
        // Another course where nothing is forbidden opens the page again.
        $this->getDataGenerator()->enrol_user($teacher->id, $this->getDataGenerator()->create_course()->id, 'teacher');
        $this->setUser($teacher);
        $this->assertTrue(attempt_access::can_search());
    }

    public function test_right_from_any_place(): void {
        $generator = $this->getDataGenerator();
        // Nobody has attempted anything: teachers get the page all the same.
        foreach (['editingteacher', 'teacher'] as $role) {
            $this->setUser($generator->create_and_enrol($this->course, $role));
            $this->assertTrue(attempt_access::can_search(), $role);
        }
        $places = [
            'site' => \context_system::instance(),
            'category' => \context_coursecat::instance($this->course->category),
        ];
        foreach ($places as $place => $context) {
            $manager = $generator->create_user();
            role_assign($this->role('manager'), $manager->id, $context->id);
            $this->setUser($manager);
            $this->assertTrue(attempt_access::can_search(), $place);
            attempt_access::require_search();
        }
    }

    public function test_right_in_a_single_activity(): void {
        $generator = $this->getDataGenerator();
        // A student of the course who helps with one quiz.
        $helper = $generator->create_and_enrol($this->course, 'student');
        role_assign($this->role('teacher'), $helper->id, $this->quiz->id);
        $this->setUser($helper);
        $this->assertTrue(attempt_access::can_search());

        // A permission for all students in one quiz.
        $student = $generator->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        $this->assert_refused('student');
        assign_capability('moodle/grade:viewall', CAP_ALLOW, $this->role('student'), $this->quiz->id, true);
        $this->setUser($student);
        $this->assertTrue(attempt_access::can_search());
        // It does not count in other courses.
        $this->setUser($generator->create_and_enrol($generator->create_course(), 'student'));
        $this->assert_refused('student of another course');
    }
}
