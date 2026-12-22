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

namespace qtype_unibio\local\mode;

use qtype_unibio\local\anatomy\anatomy_task;
use qtype_unibio\local\anatomy\pin;
use qtype_unibio\local\definition_check;
use qtype_unibio\local\json;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\anatomy_mode::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\anatomy\anatomy_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\anatomy\anatomy_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\anatomy\pin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\anatomy\structure::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\layer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\image\layer_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\label::class)]
/**
 * Tests of labels on images.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\mode\anatomy_mode
 * @covers     \qtype_unibio\local\anatomy\anatomy_check
 * @covers     \qtype_unibio\local\anatomy\anatomy_task
 * @covers     \qtype_unibio\local\anatomy\pin
 * @covers     \qtype_unibio\local\anatomy\structure
 * @covers     \qtype_unibio\local\image\layer
 * @covers     \qtype_unibio\local\image\layer_check
 * @covers     \qtype_unibio\local\label
 */
final class anatomy_mode_test extends \advanced_testcase {
    /**
     * Positions on the second image and the label that counts there.
     *
     * @return array[]
     */
    public static function position_provider(): array {
        return [
            'inner polygon' => [300, 200, 'Glomerulus'],
            'between the outlines' => [170, 100, "Bowman's capsule"],
            'outside' => [20, 20, null],
            'circle' => [520, 320, 'Proximal tubule'],
            'edge of the circle' => [520, 350, 'Proximal tubule'],
            'next to the circle' => [520, 351, null],
        ];
    }

    /**
     * The smallest structure around a point counts.
     *
     * @dataProvider position_provider
     * @param int $x Horizontal position.
     * @param int $y Vertical position.
     * @param string|null $label Expected label.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('position_provider')]
    public function test_label_at_position(int $x, int $y, ?string $label): void {
        $task = new anatomy_task(\qtype_unibio_test_helper::anatomy());
        $this->assertSame($label, $task->label_at(new pin(2, $x, $y)));
    }

    public function test_concave_polygon(): void {
        $definition = \qtype_unibio_test_helper::anatomy();
        // A U whose bounding box has its centre outside.
        $u = [[0, 0], [10, 0], [10, 80], [90, 80], [90, 0], [100, 0], [100, 100], [0, 100]];
        $definition['entities'] = [['label' => 'U', 'z_layer' => '4x', 'coords' => $u]];
        $task = new anatomy_task($definition);
        $this->assertNull($task->label_at(new pin(1, 50, 40)));
        $this->assertSame('U', $task->label_at(new pin(1, 5, 40)));
        $this->assertSame('U', $task->label_at($task->right_position('U')));
    }

    public function test_right_answer_gets_full_marks(): void {
        $mode = new anatomy_mode();
        $definition = \qtype_unibio_test_helper::anatomy();
        $right = $mode->correct_answer($definition);
        // Distractors stay out: l1 is the capsule, l2 the glomerulus, l3 the loop of Henle, l4 the tubule, l5 the ureter.
        $this->assertSame(['l1', 'l2', 'l4'], array_keys($right['pins']));
        $this->assertSame($right, $mode->clean_answer($definition, $right));
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false, 1.0)));
        $this->assertTrue($mode->is_complete($definition, $right));
    }

    public function test_same_label_on_two_images(): void {
        $mode = new anatomy_mode();
        $definition = \qtype_unibio_test_helper::anatomy();
        foreach (['1: 200, 150', '2: 300, 200'] as $position) {
            $parts = $mode->grade($definition, ['pins' => ['l2' => $position]], false);
            $this->assertSame(['Glomerulus', 'Missing labels (2)'], array_column($parts, 'label'));
            $this->assertSame(0.5, part::fraction($parts));
        }
        $this->assertSame(0.0, part::fraction($mode->grade($definition, ['pins' => ['l2' => '1: 300, 200']], false)));
    }

    public function test_distractors_are_deducted(): void {
        $mode = new anatomy_mode();
        $definition = \qtype_unibio_test_helper::anatomy();
        $answer = $mode->correct_answer($definition);
        $answer['pins']['l3'] = '1: 5, 5';
        // The weights are 2, 1 and 1, so half of an average label is a sixth of the grade.
        $this->assertSame(0.8333333, part::fraction($mode->grade($definition, $answer, false, 0.5)));
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $answer, false)));
        $only = ['pins' => ['l3' => '1: 5, 5', 'l5' => '1: 5, 5']];
        $this->assertSame(0.0, part::fraction($mode->grade($definition, $only, false, 1.0)));
        $this->assertFalse($mode->is_complete($definition, $only));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new anatomy_mode();
        $definition = \qtype_unibio_test_helper::anatomy();
        $answer = [
            'l1' => '3: 1, 1',
            'l2' => '10, 10',
            'l3' => ['1: 1, 1'],
            'l4' => '1: -5, 1',
            'l5' => '0: 1, 1',
            'l9' => '1: 1, 1',
        ];
        $this->assertSame([], $mode->clean_answer($definition, ['pins' => $answer]));
        $this->assertSame([], $mode->clean_answer($definition, ['pins' => '1: 1, 1']));
        $clean = $mode->clean_answer($definition, ['pins' => ['l2' => ' 2:30 ,040 ', 'l1' => '1 : 7 8']]);
        $this->assertSame(['pins' => ['l1' => '1: 7, 8', 'l2' => '2: 30, 40']], $clean);
        $this->assertSame("Bowman's capsule: 4x (7, 8); Glomerulus: Glass 2 (30, 40)", $mode->summarise($definition, $clean));
        // With a single image, its number is not needed.
        $this->assertSame('30, 40', pin::read('30, 40', 1)->text(1));
        $this->assertSame('30, 40', pin::read('1: 30, 40', 1)->text(1));
    }

    public function test_student_view_has_no_areas_and_file_names(): void {
        $view = (new anatomy_mode())->student_view(\qtype_unibio_test_helper::anatomy() + ['note' => 'secret']);
        $this->assertSame(3, $view['count']);
        $this->assertSame(['4x', 'Glass 2'], array_column($view['layers'], 'name'));
        $text = json_encode($view);
        foreach (['coords', 'png', 'weight', 'tolerance', 'secret', '520'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_labels_that_look_like_numbers(): void {
        $mode = new anatomy_mode();
        $definition = \qtype_unibio_test_helper::anatomy();
        $definition['entities'][0]['label'] = '7';
        $definition['distractor_labels'] = ['12'];
        $this->assertSame([], $mode->check_definition($definition));
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $mode->correct_answer($definition), false)));
    }

    /**
     * Changes that make the example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $shape = 'It needs "coords"';
        return [
            'no images' => [['z_stack_layers' => null], '"z_stack_layers" must'],
            'image is text' => [['z_stack_layers' => ['a.png']], '"layer_id" must'],
            'same layer id' => [['z_stack_layers' => [1 => ['layer_id' => '4x']]], '"layer_id" must'],
            'path as file name' => [['z_stack_layers' => [['filename' => '../a.png']]], '"filename" must'],
            'layer label' => [['z_stack_layers' => [['label' => '']]], '"label" can'],
            'alt' => [['z_stack_layers' => [['alt' => 5]]], '"label" can'],
            'no entities' => [['entities' => null], '"entities" must'],
            'distractors' => [['distractor_labels' => [' ']], '"distractor_labels" must'],
            'label' => [['entities' => [['label' => '']]], '"label" must'],
            'unknown layer' => [['entities' => [['z_layer' => '100x']]], '"z_layer" must'],
            'no layer' => [['entities' => [['z_layer' => null]]], '"z_layer" must'],
            'coords are text' => [['entities' => [['coords' => 'all']]], $shape],
            'corner is text' => [['entities' => [['coords' => ['a']]]], $shape],
            'negative corner' => [['entities' => [['coords' => [[-1, 0]]]]], $shape],
            'no tolerance' => [['entities' => [3 => ['tolerance' => 0]]], $shape],
            'weight' => [['entities' => [['weight' => 0]]], '"weight" must'],
            'covered' => [['entities' => [3 => ['x' => 300, 'y' => 200, 'tolerance' => 2]]], null],
            'hidden' => [
                ['entities' => [3 => ['x' => 300, 'y' => 200, 'tolerance' => 1.4], 4 => [
                    'label' => 'Cover', 'z_layer' => '40x', 'x' => 300, 'y' => 200, 'tolerance' => 1,
                ]]],
                'No position counts for the label "Proximal tubule"',
            ],
        ];
    }

    /**
     * Each mistake is reported with its own message.
     *
     * @dataProvider broken_provider
     * @param array $change Entries of the example to replace.
     * @param string|null $message Part of the expected message; null if the definition is valid.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_mistakes_are_named(array $change, ?string $message): void {
        $definition = array_replace_recursive(\qtype_unibio_test_helper::anatomy(), $change);
        $problems = definition_check::definition(json::encode($definition));
        $this->assertCount($message === null ? 0 : 1, $problems);
        if ($message !== null) {
            $this->assertStringContainsString($message, $problems[0]);
        }
    }

    public function test_no_random_variants(): void {
        $problems = definition_check::rules('{"random_codons": 6}', json::encode(\qtype_unibio_test_helper::anatomy()));
        $this->assertSame([get_string('error:norules', 'qtype_unibio')], $problems);
    }
}
