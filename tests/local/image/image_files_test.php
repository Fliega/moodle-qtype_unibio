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

use qtype_unibio\local\json;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\image_files::class)]
/**
 * Tests of the image files.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\image\image_files
 */
final class image_files_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Create the question with images.
     *
     * @return \stdClass
     */
    private function create(): \stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        return $generator->create_question('unibio', 'anatomy', ['category' => $category->id]);
    }

    /**
     * Names of the files stored with a question.
     *
     * @param int $contextid Context id.
     * @param int $questionid Question id.
     * @return string[]
     */
    private function stored(int $contextid, int $questionid): array {
        $files = get_file_storage()->get_area_files($contextid, 'qtype_unibio', 'image', $questionid, 'filename', false);
        return array_values(array_map(static fn(\stored_file $file): string => $file->get_filename(), $files));
    }

    public function test_problems_of_files(): void {
        $definition = \qtype_unibio_test_helper::anatomy();
        $text = json::encode($definition);
        $good = \qtype_unibio_test_helper::image_draft(['nephron_4x.png' => [400, 300], 'glomerulus_40x.png' => [600, 400]]);
        $this->assertSame([], image_files::problems($text, $good));
        $this->assertCount(2, image_files::problems($text, 0));
        $small = \qtype_unibio_test_helper::image_draft(['nephron_4x.png' => [400, 300], 'glomerulus_40x.png' => [500, 400]]);
        $problems = image_files::problems($text, $small);
        $this->assertCount(1, $problems);
        $this->assertStringContainsString('500 × 400', $problems[0]);
        $large = \qtype_unibio_test_helper::image_draft(['nephron_4x.png' => [8001, 1], 'glomerulus_40x.png' => [600, 400]]);
        $this->assertStringContainsString('too large', image_files::problems($text, $large)[0]);
        $heavy = \qtype_unibio_test_helper::image_draft(['nephron_4x.png' => [4001, 4000], 'glomerulus_40x.png' => [600, 400]]);
        $this->assertStringContainsString('16 megapixels', image_files::problems($text, $heavy)[0]);
        // Tasks without images need no files.
        $this->assertSame([], image_files::problems(json::encode(\qtype_unibio_test_helper::pathway()), 0));
        $this->assertSame([], image_files::problems(json::encode(\qtype_unibio_test_helper::plasmid()), 0));
    }

    public function test_file_that_is_no_image(): void {
        $definition = \qtype_unibio_test_helper::anatomy();
        $draftid = \qtype_unibio_test_helper::image_draft(['nephron_4x.png' => [400, 300]]);
        \qtype_unibio_test_helper::add_draft_file($draftid, 'glomerulus_40x.png', '<html><script>alert(1)</script></html>');
        $problems = image_files::problems(json::encode($definition), $draftid);
        $this->assertCount(1, $problems);
        $this->assertStringContainsString('is not an image', $problems[0]);
    }

    public function test_students_get_neutral_names(): void {
        $record = $this->create();
        $id = (int)$record->id;
        $this->assertSame('nephron_4x.png', image_files::stored_filename($id, 'layer1.png'));
        $this->assertSame('glomerulus_40x.png', image_files::stored_filename($id, 'layer2.png'));
        foreach (['glomerulus_40x.png', 'layer3.png', 'layer1.jpg', ''] as $name) {
            $this->assertNull(image_files::stored_filename($id, $name));
        }
        $this->assertNull(image_files::stored_filename($id + 1000, 'layer1.png'));
    }

    public function test_access_to_files(): void {
        $question = \question_bank::load_question($this->create()->id);
        $quba = \question_engine::make_questions_usage_by_activity('qtype_unibio', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($question, 1);
        $quba->start_question($slot);
        $options = new \question_display_options();
        $access = static fn(string $component, string $area, int $id): bool =>
            (bool)$quba->check_file_access($slot, $options, $component, $area, [$id, 'nephron_4x.png'], false);
        $this->assertTrue($access('qtype_unibio', 'image', (int)$question->id));
        $this->assertFalse($access('qtype_unibio', 'image', (int)$question->id + 1));
        $this->assertFalse($access('qtype_unibio', 'other', (int)$question->id));
        $this->assertFalse($access('qtype_ddmarker', 'image', (int)$question->id));
    }

    public function test_files_move_and_go_with_the_question(): void {
        $record = $this->create();
        $id = (int)$record->id;
        $old = (int)\question_bank::load_question($id)->contextid;
        $names = ['glomerulus_40x.png', 'nephron_4x.png'];
        $this->assertSame($names, $this->stored($old, $id));
        $generator = $this->getDataGenerator();
        $course = \context_course::instance($generator->create_course()->id);
        $category = $generator->get_plugin_generator('core_question')->create_question_category(['contextid' => $course->id]);
        // From Moodle 5.0 on, the category is in a question bank of the course.
        $new = (int)$category->contextid;
        question_move_questions_to_category([$id], $category->id);
        $this->assertSame([], $this->stored($old, $id));
        $this->assertSame($names, $this->stored($new, $id));
        question_delete_question($id);
        $this->assertSame([], $this->stored($new, $id));
    }

    public function test_xml_round_trip(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $record = $this->create();
        $original = \question_bank::load_question_data($record->id);
        $xml = (new \qformat_xml())->writequestion($original);
        $imported = (new \qformat_xml())->readquestions(['<quiz>' . $xml . '</quiz>'])[0];
        $this->assertSame([], image_files::problems($imported->definition, (int)$imported->images));
        $this->assertSame('0', $imported->obfuscateimage);
    }

    public function test_question_without_its_files_is_not_saved(): void {
        $question = (object)['id' => 1, 'definition' => json::encode(\qtype_unibio_test_helper::anatomy())];
        $result = \question_bank::get_qtype('unibio')->save_question_options($question);
        $this->assertStringContainsString('nephron_4x.png', $result->error);
    }

    public function test_replaced_image_is_another_task(): void {
        $question = \question_bank::load_question($this->create()->id);
        $other = \question_bank::load_question($this->create()->id);
        $other->definition = str_replace('520', '500', $other->definition);
        $this->assertNull($question->validate_can_regrade_with_other_version($other));
        $area = [$other->contextid, 'qtype_unibio', 'image', $other->id, '/', 'nephron_4x.png'];
        get_file_storage()->get_file(...$area)->delete();
        $this->assertNotNull($question->validate_can_regrade_with_other_version($other));
    }
}
