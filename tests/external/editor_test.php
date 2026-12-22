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
use qtype_unibio\local\json;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\external\preview_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\external\use_template::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\editor\access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_renderer::class)]
/**
 * Tests of the web services of the editor.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\external\preview_task
 * @covers     \qtype_unibio\external\use_template
 * @covers     \qtype_unibio\local\editor\access
 * @covers     \qtype_unibio_renderer
 */
final class editor_test extends \advanced_testcase {
    /** @var \context Context of the question category. */
    private \context $context;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->context = \context_course::instance($course->id);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
    }

    /**
     * Ask for a preview.
     *
     * @param array $definition Definition.
     * @param array $data Parameters to replace.
     * @return array Result.
     */
    private function preview(array $definition, array $data = []): array {
        $data += ['rules' => '', 'draftid' => 0, 'showanswer' => false];
        $result = preview_task::execute(
            $this->context->id,
            json::encode($definition),
            $data['rules'],
            $data['draftid'],
            $data['showanswer']
        );
        return external_api::clean_returnvalue(preview_task::execute_returns(), $result);
    }

    public function test_preview_of_every_mode(): void {
        foreach (['plasmid', 'anatomy', 'pathway', 'tree', 'gel', 'kinetics', 'elisa', 'clinical'] as $name) {
            $draftid = \qtype_unibio_test_helper::image_draft([
                'nephron_4x.png' => [400, 300],
                'glomerulus_40x.png' => [600, 400],
                'vivax_ring.png' => [300, 200],
                'elisa_negative.png' => [200, 100],
            ]);
            $definition = \qtype_unibio_test_helper::$name();
            foreach ([false, true] as $showanswer) {
                $result = $this->preview($definition, ['draftid' => $draftid, 'showanswer' => $showanswer]);
                $this->assertSame([], $result['problems'], $name);
                $this->assertStringContainsString('data-qtubio-mode="' . $definition['mode'] . '"', $result['html']);
                $this->assertCount(4, $result['images']);
            }
        }
    }

    public function test_preview_shows_the_answer_only_if_wanted(): void {
        $draftid = \qtype_unibio_test_helper::image_draft(['vivax_ring.png' => [300, 200], 'elisa_negative.png' => [200, 100]]);
        $definition = \qtype_unibio_test_helper::clinical();
        $hidden = $this->preview($definition, ['draftid' => $draftid])['html'];
        $this->assertStringNotContainsString('Enlarged erythrocytes', $hidden);
        $this->assertStringNotContainsString('data-qtubio-order ', $hidden);
        $shown = $this->preview($definition, ['draftid' => $draftid, 'showanswer' => true])['html'];
        $this->assertStringContainsString('Enlarged erythrocytes', $shown);
        $this->assertStringContainsString("/user/draft/$draftid/vivax_ring.png", $shown);
        $this->assertMatchesRegularExpression('/<option value="d2" selected>/', $shown);
    }

    public function test_preview_of_a_variant(): void {
        $result = $this->preview(\qtype_unibio\local\starter::definition(), ['rules' => '{"random_codons": 7}']);
        $this->assertSame([], $result['problems']);
        $this->assertStringNotContainsString('TACGGCATGTTACGAATT', $result['html']);
    }

    public function test_preview_reports_problems(): void {
        $result = $this->preview(['mode' => 'gel']);
        $this->assertCount(1, $result['problems']);
        $this->assertSame('', $result['html']);
        $result = $this->preview(\qtype_unibio_test_helper::gel(), ['rules' => '{"random_codons": 7}']);
        $this->assertSame([get_string('error:norules', 'qtype_unibio')], $result['problems']);
        $result = $this->preview(\qtype_unibio_test_helper::anatomy());
        $this->assertCount(2, $result['problems']);
    }

    public function test_texts_are_escaped(): void {
        $definition = \qtype_unibio_test_helper::plasmid();
        $definition['features'][0]['label'] = '<script>alert(1)</script>';
        $this->assertStringNotContainsString('<script>', $this->preview($definition)['html']);
    }

    public function test_use_template(): void {
        $draftid = file_get_unused_draft_itemid();
        $result = use_template::execute($this->context->id, 'animal_cell', $draftid);
        $result = external_api::clean_returnvalue(use_template::execute_returns(), $result);
        $definition = json::decode($result['definition']);
        $this->assertSame('animal_cell.png', $definition['z_stack_layers'][0]['filename']);
        $this->assertSame([], $this->preview($definition, ['draftid' => $draftid])['problems']);
    }

    public function test_students_cannot_preview(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol(get_course($this->context->instanceid), 'student'));
        $this->expectException(\required_capability_exception::class);
        $this->preview(\qtype_unibio_test_helper::gel());
    }

    public function test_students_cannot_use_templates(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol(get_course($this->context->instanceid), 'student'));
        $this->expectException(\required_capability_exception::class);
        use_template::execute($this->context->id, 'animal_cell', file_get_unused_draft_itemid());
    }

    public function test_editor_lists_modes_and_templates(): void {
        global $PAGE;
        $PAGE->set_url('/');
        $html = $PAGE->get_renderer('qtype_unibio')->editor($this->context->id, true);
        $this->assertStringContainsString('data-qtubio-template="animal_cell"', $html);
        $this->assertStringContainsString('<option value="clinical">', $html);
        // Missing strings look like [[field:name]].
        $this->assertDoesNotMatchRegularExpression('/\[\[[a-z]/', $html);
    }
}
