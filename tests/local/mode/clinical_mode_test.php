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

use qtype_unibio\local\clinical\clinical_case;
use qtype_unibio\local\definition_check;
use qtype_unibio\local\json;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\clinical\assay::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\clinical\clinical_case::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\clinical\clinical_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\clinical_mode::class)]
/**
 * Tests of clinical cases without attempts.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\clinical\assay
 * @covers     \qtype_unibio\local\clinical\clinical_case
 * @covers     \qtype_unibio\local\clinical\clinical_check
 * @covers     \qtype_unibio\local\mode\clinical_mode
 */
final class clinical_mode_test extends \advanced_testcase {
    public function test_right_answer(): void {
        $mode = new clinical_mode();
        $definition = \qtype_unibio_test_helper::clinical();
        $right = $mode->correct_answer($definition);
        $this->assertSame(['case' => ['diagnosis' => 'd2'], 'orders' => ['a3']], $right);
        $this->assertTrue($mode->is_complete($definition, $right));
        $this->assertFalse($mode->is_complete($definition, ['orders' => ['a3']]));
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false)));
        $this->assertSame(
            'Tests: thick blood smear; Diagnosis: Plasmodium vivax',
            $mode->summarise($definition, $right)
        );
        $this->assertSame('', $mode->summarise($definition, []));
        $this->assertSame('Plasmodium falciparum, Plasmodium vivax, Trypanosoma brucei', $mode->summarise_task($definition));
    }

    public function test_grades(): void {
        $mode = new clinical_mode();
        $definition = \qtype_unibio_test_helper::clinical();
        $grade = static fn(?string $diagnosis, array $orders): float => part::fraction($mode->grade(
            $definition,
            ($diagnosis === null ? [] : ['case' => ['diagnosis' => $diagnosis]]) + ['orders' => $orders],
            false,
            1.0
        ));
        // A guess without the required test, which has a quarter of the weight.
        $this->assertSame(0.75, $grade('d2', []));
        $this->assertSame(0.25, $grade('d1', ['a3']));
        $this->assertSame(0.25, $grade(null, ['a3']));
        // Tests that are not needed cost their share of the whole grade, or nothing if they are free.
        $this->assertSame(0.9, $grade('d2', ['a2', 'a3']));
        $this->assertSame(1.0, $grade('d2', ['a1', 'a3']));
        $this->assertSame(0.0, $grade('d1', ['a2']));

        $parts = $mode->grade($definition, ['orders' => ['a2']], false);
        $this->assertSame(['Diagnosis', 'HIV ELISA', 'Missing tests (1)'], array_column($parts, 'label'));

        unset($definition['required_assays']);
        $this->assertSame(1.0, part::fraction($mode->grade($definition, ['case' => ['diagnosis' => 'd2']], false)));
    }

    public function test_results_are_not_in_the_student_view(): void {
        $definition = \qtype_unibio_test_helper::clinical() + ['note' => 'secret'];
        $mode = new clinical_mode();
        $texts = [json::encode($mode->student_view($definition)), json::encode($mode->export_for_template($definition, []))];
        foreach ($texts as $text) {
            $this->assertStringContainsString('HIV ELISA', $text);
            foreach (['Enlarged', 'Negative', 'No findings', 'Rings', 'vivax_ring', 'expected', 'required', 'secret'] as $secret) {
                $this->assertStringNotContainsString($secret, $text);
            }
        }
        $data = $mode->export_for_template($definition, ['orders' => ['a2']]);
        $this->assertSame([null, 'Negative, optical density < 0.08.', null], array_map(
            static fn(array $test): ?string => $test['result']['text'] ?? null,
            $data['tests']
        ));
        $this->assertSame([null, '10', '5'], array_column($data['tests'], 'cost'));
        $this->assertSame(['a2', 'a3'], array_keys($mode->layers($definition)));
        $this->assertSame(['a2'], array_keys($mode->layers($definition, ['orders' => ['a1', 'a2']])));
        $this->assertSame([], $mode->layers($definition, []));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new clinical_mode();
        $definition = \qtype_unibio_test_helper::clinical();
        foreach (['', 'd4', 'Plasmodium vivax', 2, ['d2'], null] as $value) {
            $this->assertSame([], $mode->clean_answer($definition, ['case' => ['diagnosis' => $value]]));
        }
        $this->assertSame([], $mode->clean_answer($definition, ['case' => 'd2']));
        // Orders are recorded by the server and never taken from the browser.
        $this->assertSame([], $mode->clean_answer($definition, ['orders' => ['a3']]));
        $this->assertSame(
            ['case' => ['diagnosis' => 'd2', 'ordered' => 'a1 a3']],
            $mode->clean_answer($definition, ['case' => ['ordered' => 'a3 a9 a1 a3', 'diagnosis' => 'd2']])
        );
    }

    public function test_names_come_from_ids_without_a_label(): void {
        $this->assertSame('thick blood smear', clinical_case::name(['assay_id' => 'thick_blood_smear']));
        $this->assertSame('Smear', clinical_case::name(['assay_id' => 'thick_blood_smear', 'label' => ' Smear ']));
    }

    /**
     * Mistakes in definitions.
     *
     * @return array[]
     */
    public static function mistakes(): array {
        return [
            'no patient' => [['patient_vignette' => ' '], 'patient_vignette'],
            'no tests' => [['available_assays' => []], 'available_assays'],
            'test without id' => [['available_assays' => [['reveal_text' => 'A']]], 'Test 1: "assay_id"'],
            'same id' => [
                ['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A'], ['assay_id' => 'a', 'reveal_text' => 'B']]],
                'Test 2: "assay_id"',
            ],
            'same name' => [
                ['available_assays' => [
                    ['assay_id' => 'a_b', 'reveal_text' => 'A'],
                    ['assay_id' => 'c', 'label' => 'a b', 'reveal_text' => 'B'],
                ]],
                'Test 2: "label"',
            ],
            'negative cost' => [
                ['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A', 'cost_points' => -0.1]]],
                'cost_points',
            ],
            'cost in percent' => [
                ['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A', 'cost_points' => 10]]],
                'cost_points',
            ],
            'no result' => [['available_assays' => [['assay_id' => 'a']]], 'reveal_text'],
            'SVG' => [
                ['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A', 'reveal_svg' => 'a.svg']]],
                'reveal_svg',
            ],
            'file in a folder' => [
                ['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A', 'reveal_image' => '../a.png']]],
                'reveal_image',
            ],
            'text alternative' => [
                ['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A', 'image_alt' => 5]]],
                'image_alt',
            ],
            'weight' => [['available_assays' => [['assay_id' => 'a', 'reveal_text' => 'A', 'weight' => 0]]], '"weight"'],
            'unknown required test' => [['required_assays' => ['mri']], 'required_assays'],
            'required test twice' => [['required_assays' => ['xray', 'xray']], 'required_assays'],
            'one diagnosis' => [['diagnosis_options' => ['Plasmodium vivax']], 'diagnosis_options'],
            'same diagnosis' => [['diagnosis_options' => ['Plasmodium vivax', 'Plasmodium vivax ']], 'diagnosis_options'],
            'diagnoses as text' => [['diagnosis_options' => 'Plasmodium vivax'], 'diagnosis_options'],
            'unknown diagnosis' => [['expected_diagnosis' => 'Flu'], 'expected_diagnosis'],
            'weight of the diagnosis' => [['diagnosis_weight' => '2'], 'diagnosis_weight'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mistakes')]
    /**
     * Mistakes are named.
     *
     * @param array $changes Entries to replace.
     * @param string $message Part of the message.
     * @dataProvider mistakes
     */
    public function test_mistakes_in_definitions(array $changes, string $message): void {
        $problems = definition_check::definition(json_encode($changes + \qtype_unibio_test_helper::clinical()));
        $this->assertNotEmpty($problems);
        $this->assertStringContainsString($message, implode(' ', $problems));
    }

    public function test_number_of_images_is_limited(): void {
        $definition = \qtype_unibio_test_helper::clinical();
        $this->assertSame([], definition_check::definition(json_encode($definition)));
        for ($i = 1; $i <= 5; $i++) {
            $definition['available_assays'][] = ['assay_id' => "t$i", 'reveal_text' => 'A', 'reveal_image' => "t$i.png"];
        }
        $this->assertStringContainsString('up to 6', definition_check::definition(json_encode($definition))[0]);
        // The same image twice is one file.
        $definition['available_assays'][7]['reveal_image'] = 't1.png';
        $this->assertSame([], definition_check::definition(json_encode($definition)));
        $this->assertNotEmpty(definition_check::rules('{"random_codons": 6}', json_encode($definition)));
    }
}
