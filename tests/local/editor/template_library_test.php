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

namespace qtype_unibio\local\editor;

use qtype_unibio\local\definition_check;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\json;
use qtype_unibio\local\mode\registry;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\editor\template_library::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\image_files::class)]
/**
 * Tests of the templates.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\editor\template_library
 * @covers     \qtype_unibio\local\image\image_files
 */
final class template_library_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    public function test_every_template_can_be_used(): void {
        global $CFG;
        $folder = $CFG->dirroot . '/question/type/unibio';
        $modes = [];
        foreach (template_library::all() as $name => $mode) {
            $draftid = file_get_unused_draft_itemid();
            $definition = template_library::take($name, $draftid);
            $text = json::encode($definition);
            $this->assertSame($mode, $definition['mode'], $name);
            $this->assertSame([], definition_check::definition($text), $name);
            $this->assertSame([], image_files::problems($text, $draftid), $name);
            $this->assertTrue(get_string_manager()->string_exists("template:$name", 'qtype_unibio'), $name);
            $picture = template_library::has_image($name) ? "templates/$name" : "modes/$mode";
            $this->assertFileExists("$folder/pix/$picture.svg");

            // The answer the plugin works out must be right, also where areas overlap.
            $parts = registry::get($mode)->grade($definition, registry::get($mode)->correct_answer($definition), false, 1.0);
            $this->assertNotEmpty($parts, $name);
            foreach ($parts as $part) {
                $this->assertEqualsWithDelta(1.0, $part->score, 1e-9, "$name: $part->label");
                $this->assertEqualsWithDelta(0.0, $part->deduction, 1e-9, "$name: $part->label");
            }
            $modes[$mode] = ($modes[$mode] ?? 0) + 1;
        }
        $this->assertSame(registry::names(), array_keys($modes));
        $this->assertGreaterThanOrEqual(30, $modes['anatomy']);
    }

    public function test_drawings_have_no_text(): void {
        global $CFG;
        foreach (glob($CFG->dirroot . '/question/type/unibio/pix/templates/*.svg') as $path) {
            $this->assertDoesNotMatchRegularExpression('/<(text|title|desc|metadata)|<!--|id=/', file_get_contents($path), $path);
        }
    }

    public function test_unknown_template(): void {
        $this->assertNull(template_library::definition('../../version'));
        $this->expectException(\invalid_parameter_exception::class);
        template_library::take('nothing', file_get_unused_draft_itemid());
    }

    public function test_images_are_not_overwritten(): void {
        $draftid = \qtype_unibio_test_helper::image_draft(['neuron.png' => [40, 30]]);
        $definition = template_library::take('neuron', $draftid);
        $this->assertSame('neuron (1).png', $definition['z_stack_layers'][0]['filename']);
        $sizes = array_column(image_files::describe_draft($draftid), 'width', 'name');
        ksort($sizes);
        $this->assertSame(['neuron (1).png' => 800, 'neuron.png' => 40], $sizes);
    }

    public function test_the_same_image_is_used_again(): void {
        $draftid = file_get_unused_draft_itemid();
        template_library::take('neuron', $draftid);
        $definition = template_library::take('neuron', $draftid);
        $this->assertSame('neuron.png', $definition['z_stack_layers'][0]['filename']);
        $this->assertCount(1, image_files::describe_draft($draftid));
    }

    public function test_full_draft_area(): void {
        $names = array_map(static fn(int $number): string => "$number.png", range(1, image_files::MAX_FILES));
        $draftid = \qtype_unibio_test_helper::image_draft(array_fill_keys($names, [40, 30]));
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error:draftfull', 'qtype_unibio', image_files::MAX_FILES));
        template_library::take('neuron', $draftid);
    }
}
