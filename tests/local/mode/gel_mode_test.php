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
use qtype_unibio\local\gel\gel_task;
use qtype_unibio\local\json;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\gel\gel_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\gel\gel_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\gel\gel_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\gel\lane::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\gel_mode::class)]
/**
 * Tests of the gels.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\gel\gel_check
 * @covers     \qtype_unibio\local\gel\gel_grader
 * @covers     \qtype_unibio\local\gel\gel_task
 * @covers     \qtype_unibio\local\gel\lane
 * @covers     \qtype_unibio\local\mode\gel_mode
 */
final class gel_mode_test extends \advanced_testcase {
    /**
     * Grade an answer to the example.
     *
     * @param array $lanes Bands by lane.
     * @param float $penalty Deduction for wrong bands.
     * @return part[]
     */
    private function grade(array $lanes, float $penalty = 0.5): array {
        $mode = new gel_mode();
        $definition = \qtype_unibio_test_helper::gel();
        return $mode->grade($definition, $mode->clean_answer($definition, ['lanes' => $lanes]), false, $penalty);
    }

    public function test_distance_falls_with_the_logarithm_of_the_size(): void {
        $task = new gel_task(\qtype_unibio_test_helper::gel());
        $this->assertSame(500, $task->length);
        foreach ([10000 => 0, 1000 => 250, 100 => 500, 4200 => 94.1877, 1800 => 186.1819] as $size => $distance) {
            $this->assertEqualsWithDelta($distance, $task->distance($size), 0.0001);
        }
        foreach ([0 => 10000, 94 => 4210, 250 => 1000, 251 => 991, 500 => 100] as $distance => $size) {
            $this->assertSame($size, $task->size($distance));
        }
    }

    public function test_right_answer(): void {
        $mode = new gel_mode();
        $definition = \qtype_unibio_test_helper::gel();
        $right = $mode->correct_answer($definition);
        $this->assertSame(['lanes' => ['n2' => '94, 186', 'n3' => '55']], $right);
        $this->assertSame($right, $mode->clean_answer($definition, $right));
        $this->assertTrue($mode->is_complete($definition, $right));
        $this->assertFalse($mode->is_complete($definition, ['lanes' => ['n2' => '94']]));
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false, 1.0)));
        $this->assertSame(
            'Lane 2: EcoRI: 94 (about 4210 bp), 186 (about 1800 bp); Lane 3: HindIII: 55 (about 6030 bp)',
            $mode->summarise($definition, $right)
        );
        $this->assertSame('Lane 1: Ladder; Lane 2: EcoRI; Lane 3: HindIII', $mode->summarise_task($definition));
    }

    public function test_bands_count_within_the_tolerance(): void {
        // The band of 4200 bp is at 94.2, with a tolerance of 10.
        foreach (['85' => 1, '104' => 1, '84' => 0, '105' => 0] as $band => $found) {
            $parts = $this->grade(['n2' => (string)$band], 0.0);
            $this->assertEqualsWithDelta($found / 3, part::fraction($parts), 0.0001, (string)$band);
        }
    }

    public function test_a_band_exactly_at_the_edge_of_the_tolerance_counts(): void {
        $definition = [
            'mode' => 'gel',
            'gel_calibration' => ['well_y' => 0, 'dye_front_y' => 463, 'bp_min' => 183, 'bp_max' => 27817],
            'lanes' => [['label' => 'Cut', 'expected_bands_bp' => [183], 'tolerance_px' => 1]],
        ];
        $this->assertSame([], definition_check::definition(json::encode($definition)));
        // The logarithms put this band at 463.00000000000006.
        foreach (['462' => 1.0, '461' => 0.0] as $band => $fraction) {
            $parts = (new gel_mode())->grade($definition, ['lanes' => ['n1' => (string)$band]], false);
            $this->assertSame($fraction, part::fraction($parts), (string)$band);
        }
    }

    public function test_missing_and_wrong_bands(): void {
        $parts = $this->grade(['n2' => '100, 300', 'n3' => '55']);
        $labels = ['Lane 2: EcoRI, band at 100', 'Lane 3: HindIII, band at 55', 'Missing bands (1)', 'Lane 2: EcoRI, band at 300'];
        $this->assertSame($labels, array_column($parts, 'label'));
        $this->assertSame([1.0, 1.0, 1.0, 0.0], array_column($parts, 'weight'));
        $this->assertSame(0.5, $parts[3]->deduction);
        $this->assertSame(0.5, part::fraction($parts));
        // A second mark for the same band is wrong too.
        $this->assertEqualsWithDelta(2.5 / 3, part::fraction($this->grade(['n2' => '94, 95, 186', 'n3' => '55'])), 0.0001);
        // Bands everywhere are worth nothing.
        $everywhere = implode(',', range(10, 485, 25));
        $this->assertSame(0.0, part::fraction($this->grade(['n2' => $everywhere, 'n3' => $everywhere])));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new gel_mode();
        $definition = \qtype_unibio_test_helper::gel();
        $clean = static fn(mixed $lanes): array => $mode->clean_answer($definition, ['lanes' => $lanes]);
        $this->assertSame(['lanes' => ['n2' => '7, 94, 186']], $clean(['n2' => " 186;94\n094 501 99999999999999999999 7,"]));
        // Text, other types, and lanes that are given or do not exist.
        foreach (['n2' => '94 bp', 'n3' => ['94'], 'n1' => '94', 'n9' => '94'] as $id => $value) {
            $this->assertSame([], $clean([$id => $value]));
        }
        $this->assertSame([], $clean('94'));
        $this->assertSame([], $mode->clean_answer($definition, []));
        $many = $clean(['n2' => implode(' ', range(1, 400))]);
        $this->assertCount(gel_task::MAX_BANDS, explode(', ', $many['lanes']['n2']));
    }

    public function test_measured_positions_can_have_decimals(): void {
        $task = new gel_task(\qtype_unibio_test_helper::gel());
        $this->assertSame([94, 186], $task->read_bands('186.4, 93.5'));
        $this->assertSame([94], $task->read_bands('94.2 94 93.8'));
        // A comma separates two bands.
        $this->assertSame([5, 175], $task->read_bands('175,5'));
        $this->assertSame([500], $task->read_bands('500, 500.4, 501, 99999999999999999999'));
        $this->assertSame([], $task->read_bands('.'));
        $this->assertSame([], $task->read_bands('94 bp'));
    }

    public function test_student_view_has_no_answers(): void {
        $view = (new gel_mode())->student_view(\qtype_unibio_test_helper::gel() + ['note' => 'secret']);
        $this->assertSame(['distance' => 131, 'size' => 3000], $view['lanes'][0]['bands'][2]);
        $this->assertSame([null, null], array_column(array_slice($view['lanes'], 1), 'bands'));
        $text = json_encode($view);
        foreach (['4200', '1800', '6000', 'tolerance', 'weight', 'digest_ecori', 'secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_an_empty_control_lane_can_be_shown(): void {
        $definition = \qtype_unibio_test_helper::gel();
        $definition['lanes'][] = ['lane_id' => 'Control', 'readonly' => true, 'bands_bp' => []];
        $this->assertSame([], definition_check::definition(json::encode($definition)));
        $data = (new gel_mode())->export_for_template($definition, []);
        $this->assertSame(['bands' => 'no bands'], $data['lanes'][3]['given']);
        $rules = definition_check::rules('{"random_codons": 6}', json::encode($definition));
        $this->assertSame([get_string('error:norules', 'qtype_unibio')], $rules);
    }

    /**
     * Changes that make the example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $calibration = '"gel_calibration" needs';
        $expected = 'Lane 2: "expected_bands_bp" must';
        return [
            'no calibration' => [['gel_calibration' => null], $calibration],
            'calibration as text' => [['gel_calibration' => ['well_y' => '50']], $calibration],
            'short gel' => [['gel_calibration' => ['dye_front_y' => 149]], $calibration],
            'long gel' => [['gel_calibration' => ['dye_front_y' => 1051]], $calibration],
            'sizes turned around' => [['gel_calibration' => ['bp_min' => 10000]], $calibration],
            'size 0' => [['gel_calibration' => ['bp_min' => 0]], $calibration],
            'lanes are text' => [['lanes' => 'none'], '"lanes" must'],
            'too many lanes' => [['lanes' => array_fill(0, 13, [])], '"lanes" must'],
            'blank label' => [['lanes' => [1 => ['label' => ' ']]], 'Lane 2: It needs a "label"'],
            'readonly' => [['lanes' => [1 => ['readonly' => 1]]], '"readonly" must'],
            'no bands' => [['lanes' => [1 => ['expected_bands_bp' => null]]], $expected],
            'size as text' => [['lanes' => [1 => ['expected_bands_bp' => ['4200']]]], $expected],
            'band above the wells' => [['lanes' => [1 => ['expected_bands_bp' => [10001]]]], $expected],
            'given band below the front' => [['lanes' => [['bands_bp' => [99]]]], 'Lane 1: "bands_bp" must'],
            'tolerance' => [['lanes' => [1 => ['tolerance_px' => 0]]], '"tolerance_px" must'],
            'weight' => [['lanes' => [1 => ['weight' => 0]]], '"weight" must'],
            'close bands' => [['lanes' => [1 => ['expected_bands_bp' => [3600]]]], 'only 16.7 apart'],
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
        $definition = array_replace_recursive(\qtype_unibio_test_helper::gel(), $change);
        $problems = definition_check::definition(json::encode($definition));
        $this->assertCount(1, $problems);
        $this->assertStringContainsString($message, $problems[0]);
    }

    public function test_a_gel_without_open_lanes(): void {
        $definition = \qtype_unibio_test_helper::gel();
        $definition['lanes'] = [$definition['lanes'][0]];
        $problems = definition_check::definition(json::encode($definition));
        $this->assertSame([get_string('error:lanesgiven', 'qtype_unibio')], $problems);
    }
}
