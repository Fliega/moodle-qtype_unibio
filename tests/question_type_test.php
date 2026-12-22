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

namespace qtype_unibio;

use qtype_unibio\local\json;
use qtype_unibio\local\starter;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio::class)]
/**
 * Tests of saving, loading, importing and exporting questions.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio
 */
final class question_type_test extends \advanced_testcase {
    /**
     * Create the gene question.
     *
     * @param array $data Form data to replace.
     * @return \stdClass
     */
    private function create(array $data = []): \stdClass {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        return $generator->create_question('unibio', 'gene', ['category' => $category->id] + $data);
    }

    public function test_save_and_load(): void {
        $record = $this->create(['rules' => '{"random_codons": 6}']);
        $question = \question_bank::load_question($record->id);
        $this->assertInstanceOf(\qtype_unibio_question::class, $question);
        $this->assertSame(starter::definition(), json::decode($question->definition));
        $this->assertSame('{"random_codons": 6}', $question->rules);
        $this->assertTrue($question->cascadegrading);
        $this->assertCount(1, $question->hints);
        $this->assertSame(100, $question->get_num_variants());
    }

    public function test_invalid_definition_is_not_saved(): void {
        $result = \question_bank::get_qtype('unibio')->save_question_options((object)['id' => 1, 'definition' => '{}']);
        $this->assertStringContainsString('mode', $result->error);
    }

    public function test_delete(): void {
        global $DB;
        $record = $this->create();
        $this->assertSame(1, $DB->count_records('qtype_unibio_options'));
        question_delete_question($record->id);
        $this->assertSame(0, $DB->count_records('qtype_unibio_options'));
    }

    public function test_xml_round_trip(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $record = $this->create(['rules' => '{"random_codons": 7}']);
        $original = \question_bank::load_question_data($record->id);
        $original->contextid = \context_system::instance()->id;

        $xml = (new \qformat_xml())->writequestion($original);
        $imported = (new \qformat_xml())->readquestions(['<quiz>' . $xml . '</quiz>'])[0];

        foreach (['biomode', 'definition', 'rules', 'cascadegrading', 'canvaswidth'] as $field) {
            $this->assertEquals($original->options->$field, $imported->$field, $field);
        }
        $this->assertSame('RNA has U instead of T.', $imported->hint[0]['text']);
    }

    public function test_xml_without_settings_gets_defaults(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $xml = '<quiz><question type="unibio"><name><text>A</text></name><questiontext><text>B</text></questiontext>'
            . '<definition>{}</definition></question></quiz>';
        $imported = (new \qformat_xml())->readquestions([$xml])[0];
        $this->assertSame(800, $imported->canvaswidth);
        $this->assertNull($imported->rules);
    }
}
