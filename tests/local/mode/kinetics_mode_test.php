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
use qtype_unibio\local\kinetics\kinetics_task;
use qtype_unibio\local\kinetics\quantity;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\kinetics\kinetics_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\kinetics\kinetics_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\kinetics\quantity::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\kinetics_mode::class)]
/**
 * Tests of enzyme kinetics and ELISAs.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\kinetics\kinetics_check
 * @covers     \qtype_unibio\local\kinetics\kinetics_task
 * @covers     \qtype_unibio\local\kinetics\quantity
 * @covers     \qtype_unibio\local\mode\kinetics_mode
 */
final class kinetics_mode_test extends \advanced_testcase {
    public function test_points_follow_the_curve(): void {
        $task = new kinetics_task(\qtype_unibio_test_helper::kinetics());
        $points = [[0.5, 20.0], [1.0, 33.3], [2.0, 50.0], [4.0, 66.7], [8.0, 80.0], [16.0, 88.9]];
        $this->assertSame(['label' => 'No inhibitor', 'points' => $points], $task->series[0]);
        $curve = \qtype_unibio_test_helper::elisa()['standard_curve'];
        $this->assertEqualsWithDelta(1.275, kinetics_task::absorbance($curve, 40), 0.0001);
        // With a negative slope, the curve falls.
        $falling = ['slope' => -1.2] + $curve;
        $this->assertGreaterThan(kinetics_task::absorbance($falling, 50), kinetics_task::absorbance($falling, 10));
    }

    public function test_right_answers(): void {
        $mode = new kinetics_mode();
        $definition = \qtype_unibio_test_helper::kinetics();
        $right = $mode->correct_answer($definition);
        $this->assertSame(['values' => ['c1vmax' => '100', 'c1km' => '2', 'c2vmax' => '100', 'c2km' => '6']], $right);
        $this->assertSame($right, $mode->clean_answer($definition, $right));
        $this->assertTrue($mode->is_complete($definition, $right));
        $this->assertFalse($mode->is_complete($definition, ['values' => ['c1km' => '2']]));
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false)));
        $summary = 'No inhibitor: Vmax = 100; No inhibitor: Km = 2; Inhibitor: Vmax = 100; Inhibitor: Km = 6';
        $this->assertSame($summary, $mode->summarise($definition, $right));

        $definition = \qtype_unibio_test_helper::elisa();
        $right = $mode->correct_answer($definition);
        $this->assertSame(['values' => ['s1' => '25', 's2' => '120']], $right);
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false)));
        $this->assertSame(
            'Patient 1 (Absorbance: 0.938); Patient 2 (Absorbance: 1.983)',
            $mode->summarise_task($definition)
        );
    }

    public function test_numbers_count_within_their_tolerance(): void {
        $mode = new kinetics_mode();
        $definition = \qtype_unibio_test_helper::kinetics();
        // 10% for the first curve, 20% for the second one.
        $answer = ['values' => ['c1vmax' => '110', 'c1km' => '2.21', 'c2vmax' => '80', 'c2km' => '7.3']];
        $parts = $mode->grade($definition, $answer, false, 1.0);
        $this->assertSame([1.0, 0.0, 1.0, 0.0], array_column($parts, 'score'));
        $this->assertSame([0.5, 0.5, 1.5, 1.5], array_column($parts, 'weight'));
        $this->assertSame([0.0, 0.0, 0.0, 0.0], array_column($parts, 'deduction'));
        $this->assertSame(0.5, part::fraction($parts));
        $this->assertSame(0.0, part::fraction($mode->grade($definition, [], false)));
        $parts = $mode->grade(\qtype_unibio_test_helper::elisa(), ['values' => ['s1' => '22.4', 's2' => '110']], false);
        $this->assertSame(0.75, part::fraction($parts));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new kinetics_mode();
        $definition = \qtype_unibio_test_helper::kinetics();
        foreach (['', 'x', '0', '-1', '1,5', '1e99', 'NAN', 'INF', '0.0000001', 5, ['5'], null] as $value) {
            $this->assertSame([], $mode->clean_answer($definition, ['values' => ['c1km' => $value]]));
        }
        $this->assertSame([], $mode->clean_answer($definition, ['values' => '5']));
        $this->assertSame([], $mode->clean_answer($definition, ['values' => ['c3km' => '5']]));
        foreach (['2.50' => '2.5', '02' => '2', '1e2' => '100', '.5' => '0.5', '0.00001' => '0.00001'] as $value => $clean) {
            $this->assertSame($clean, quantity::read((string)$value));
        }
    }

    public function test_student_view_has_no_answers(): void {
        $mode = new kinetics_mode();
        $view = $mode->student_view(\qtype_unibio_test_helper::kinetics() + ['note' => 'secret']);
        $this->assertNull($view['curve']);
        $this->assertSame(['c1vmax', 'c1km', 'c2vmax', 'c2km'], array_column($view['quantities'], 'id'));
        $text = json_encode($view);
        foreach (['100', 'expected', 'tolerance', 'weight', 'secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }

        $definition = \qtype_unibio_test_helper::elisa();
        $view = $mode->student_view($definition);
        $this->assertCount(61, $view['curve']);
        $this->assertSame([1.0, 500.0], [$view['curve'][0][0], $view['curve'][60][0]]);
        $this->assertSame([0.938, 1.983], array_column($view['quantities'], 'level'));
        foreach (['ec50', 'slope', 'concentration"', '120'] as $secret) {
            $this->assertStringNotContainsString($secret, json_encode($view));
        }
        $this->assertNull($mode->student_view(['show_curve' => false] + $definition)['curve']);
    }

    public function test_valid_definitions_and_rules(): void {
        foreach (['kinetics', 'elisa'] as $name) {
            $definition = json::encode(\qtype_unibio_test_helper::$name());
            $this->assertSame([], definition_check::definition($definition));
            $problems = definition_check::rules('{"random_codons": 6}', $definition);
            $this->assertSame([get_string('error:norules', 'qtype_unibio')], $problems);
        }
        $falling = array_replace_recursive(\qtype_unibio_test_helper::elisa(), ['standard_curve' => ['slope' => -1]]);
        $this->assertSame([], definition_check::definition(json::encode($falling)));
    }

    /**
     * Changes that make an example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $label = 'Curve 2: "label" must';
        $standard = '"standard_curve" needs';
        $range = 'Sample 1: "concentration" must';
        return [
            'subtype' => [['subtype' => 'lineweaver'], '"subtype" must'],
            'axis label' => [['y_label' => ' '], '"y_label" must'],
            'few concentrations' => [['concentrations' => null], '"concentrations" must'],
            'concentration 0' => [['concentrations' => [0]], '"concentrations" must'],
            'concentration twice' => [['concentrations' => [1]], '"concentrations" must'],
            'curves are text' => [['curves' => 'none'], '"curves" must'],
            'too many curves' => [['curves' => array_fill(0, 4, [])], '"curves" must'],
            'no label' => [['curves' => [1 => ['label' => null]]], $label],
            'same label' => [['curves' => [1 => ['label' => 'No inhibitor']]], $label],
            'Vmax as text' => [['curves' => [['vmax' => '100']]], 'Curve 1: "vmax" and "km" must'],
            'Km outside the points' => [['curves' => [['km' => 16]]], 'Curve 1: "km" must'],
            'tolerance' => [['curves' => [['tolerance' => 1]]], '"tolerance" must'],
            'weight' => [['curves' => [['weight' => 0]]], '"weight" must'],
            'no standard curve' => [['standard_curve' => null], $standard, 'elisa'],
            'top below bottom' => [['standard_curve' => ['top' => 0.1]], $standard, 'elisa'],
            'slope 0' => [['standard_curve' => ['slope' => 0]], $standard, 'elisa'],
            'show curve' => [['show_curve' => 'no'], '"show_curve" must', 'elisa'],
            'samples are text' => [['samples' => 'none'], '"samples" must', 'elisa'],
            'sample outside the standards' => [['samples' => [['concentration' => 501]]], $range, 'elisa'],
            'sample as text' => [['samples' => [['concentration' => '25']]], $range, 'elisa'],
            'flat curve' => [['samples' => [['concentration' => 1.1]]], 'Sample 1: The standard curve is too flat', 'elisa'],
        ];
    }

    /**
     * Each mistake is reported with its own message.
     *
     * @dataProvider broken_provider
     * @param array $change Entries of the example to replace.
     * @param string $message Part of the expected message.
     * @param string $example Name of the example.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_mistakes_are_named(array $change, string $message, string $example = 'kinetics'): void {
        $definition = array_replace_recursive(\qtype_unibio_test_helper::$example(), $change);
        $problems = definition_check::definition(json::encode($definition));
        $this->assertCount(1, $problems);
        $this->assertStringContainsString($message, $problems[0]);
    }
}
