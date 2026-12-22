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

use qtype_unibio\local\definition_check;
use qtype_unibio\local\json;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\plasmid_mode::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\plasmid\plasmid_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\plasmid\plasmid_map::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\plasmid\region::class)]
/**
 * Tests of the plasmid maps.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\mode\plasmid_mode
 * @covers     \qtype_unibio\local\plasmid\plasmid_check
 * @covers     \qtype_unibio\local\plasmid\plasmid_map
 * @covers     \qtype_unibio\local\plasmid\region
 */
final class plasmid_mode_test extends \advanced_testcase {
    public function test_regions_are_numbered_by_position(): void {
        $mode = new plasmid_mode();
        $definition = \qtype_unibio_test_helper::plasmid();
        $right = ['regions' => ['r1' => 'EcoRI', 'r2' => 'ori', 'r3' => 'AmpR']];
        $this->assertSame($right, $mode->correct_answer($definition));
        $view = $mode->student_view($definition);
        $definition['features'] = array_reverse($definition['features']);
        $this->assertSame($view, $mode->student_view($definition));
    }

    public function test_grading_by_weight(): void {
        $mode = new plasmid_mode();
        $definition = \qtype_unibio_test_helper::plasmid();
        $right = $mode->correct_answer($definition);
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false)));
        $this->assertTrue($mode->is_complete($definition, $right));

        $swapped = ['regions' => ['r1' => 'BamHI', 'r3' => 'AmpR']];
        $parts = $mode->grade($definition, $swapped, true);
        $this->assertSame([0.0, 0.0, 1.0], array_column($parts, 'score'));
        $this->assertSame(0.5, part::fraction($parts));
        $this->assertFalse($mode->is_complete($definition, $swapped));
        $this->assertSame(
            'Region 1 (396 bp): BamHI; Region 3 (1600 to 2460 bp, counterclockwise): AmpR',
            $mode->summarise($definition, $swapped)
        );
        $this->assertSame('pDemo 3000 bp', $mode->summarise_task($definition));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new plasmid_mode();
        $definition = \qtype_unibio_test_helper::plasmid();
        // Labels that were not offered, other types, and regions that are given or do not exist.
        $answer = ['r1' => 'Other', 'r2' => ['ori'], 'r4' => 'ori', 'r9' => 'ori'];
        $this->assertSame([], $mode->clean_answer($definition, ['regions' => $answer]));
        $this->assertSame([], $mode->clean_answer($definition, ['regions' => 'ori']));
        $this->assertSame([], $mode->clean_answer($definition, []));
        $clean = $mode->clean_answer($definition, ['regions' => ['r3' => 'ori', 'r1' => 'TetR'], 'more' => 1]);
        $this->assertSame(['regions' => ['r1' => 'TetR', 'r3' => 'ori']], $clean);
    }

    public function test_student_view_does_not_link_labels_to_regions(): void {
        $view = (new plasmid_mode())->student_view(\qtype_unibio_test_helper::plasmid() + ['note' => 'secret']);
        $this->assertSame(['AmpR', 'BamHI', 'EcoRI', 'TetR', 'ori'], $view['labels']);
        $this->assertSame([null, null, null, 'lacZ'], array_column($view['regions'], 'given'));
        unset($view['labels']);
        $text = json_encode($view);
        foreach (['AmpR', 'EcoRI', 'ori', 'weight', 'secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_valid_definition_and_rules(): void {
        $definition = json::encode(\qtype_unibio_test_helper::plasmid());
        $this->assertSame([], definition_check::definition($definition));
        $this->assertSame([], definition_check::rules('', $definition));
        $problems = definition_check::rules('{"random_codons": 6}', $definition);
        $this->assertSame([get_string('error:norules', 'qtype_unibio')], $problems);
    }

    /**
     * Changes that make the example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $label = '"label" must';
        $position = '"start_bp" and';
        return [
            'no length' => [['length_bp' => null], '"length_bp" must'],
            'short' => [['length_bp' => 99], '"length_bp" must'],
            'features are text' => [['features' => 'none'], '"features" must'],
            'name' => [['name' => str_repeat('p', 61)], '"name" must'],
            'distractors' => [['distractor_labels' => [1]], '"distractor_labels" must'],
            'feature is text' => [['features' => ['AmpR']], $label],
            'blank label' => [['features' => [['label' => ' ']]], $label],
            'start is text' => [['features' => [['start_bp' => '5']]], $position],
            'start 0' => [['features' => [['start_bp' => 0]]], $position],
            'end after the last base' => [['features' => [['end_bp' => 3001]]], $position],
            'direction' => [['features' => [['direction' => 'left']]], '"direction" must'],
            'direction of a site' => [['features' => [3 => ['direction' => 'clockwise']]], '"direction" must'],
            'given' => [['features' => [['given' => 1]]], '"given" must'],
            'weight' => [['features' => [['weight' => -1]]], '"weight" must'],
            'same position' => [['features' => [2 => ['start_bp' => 1600, 'end_bp' => 2460]]], 'same position'],
            'nothing to do' => [
                ['features' => [['given' => true], [], ['given' => true], ['given' => true]]],
                'At least one feature',
            ],
        ];
    }

    /**
     * Each mistake is reported with its own message.
     *
     * @dataProvider broken_provider
     * @param array $change Entries of the example to replace.
     * @param string $message Part of the expected message.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_mistakes_are_named(array $change, string $message): void {
        $definition = array_replace_recursive(\qtype_unibio_test_helper::plasmid(), $change);
        $problems = definition_check::definition(json::encode($definition));
        $this->assertCount(1, $problems);
        $this->assertStringContainsString($message, $problems[0]);
    }
}
