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

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\definition_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\genetics\sequence_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\json::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\registry::class)]
/**
 * Tests of the checks on definitions and rules.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\definition_check
 * @covers     \qtype_unibio\local\genetics\sequence_check
 * @covers     \qtype_unibio\local\json
 * @covers     \qtype_unibio\local\mode\registry
 */
final class definition_check_test extends \advanced_testcase {
    public function test_example_is_valid(): void {
        $this->assertSame([], definition_check::definition(json::encode(starter::definition())));
        $short = [
            'mode' => 'sequence',
            'template_dna_3_to_5' => 'tac ggc att',
            'steps' => [['step_id' => 'a', 'kind' => 'polypeptide', 'label' => 'Chain']],
        ];
        $this->assertSame([], definition_check::definition(json::encode($short)));
    }

    public function test_text_that_is_no_definition(): void {
        $notjson = get_string('error:json', 'qtype_unibio');
        foreach ([null, '', '[]', '"text"', '{"mode": ', '{"a":"' . str_repeat('x', json::MAX_DEFINITION) . '"}'] as $text) {
            $this->assertSame([$notjson], definition_check::definition($text));
        }
        foreach (['{}', '{"mode": "other"}', '{"mode": ["sequence"]}'] as $text) {
            $this->assertStringContainsString('sequence', definition_check::definition($text)[0]);
        }
    }

    /**
     * Changes that make the example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        return [
            'subtype' => [['subtype' => 'plasmid'], 'error:subtype'],
            'no template' => [['template_dna_3_to_5' => null], 'error:template'],
            'RNA as template' => [['template_dna_3_to_5' => 'UACGGC'], 'error:template'],
            'long template' => [['template_dna_3_to_5' => str_repeat('A', 601)], 'error:template'],
            'distractors are text' => [['distractor_codons' => 'Val'], 'error:distractorcodons'],
            'unknown distractor' => [['distractor_codons' => ['Val', 'Xyz']], 'error:distractorcodons'],
            'steps are text' => [['steps' => 'none'], 'error:steps'],
            'no id' => [['steps' => [['step_id' => '']]], 'error:stepid'],
            'same id' => [['steps' => [1 => ['step_id' => 'mrna_strand']]], 'error:stepid'],
            'kind' => [['steps' => [['kind' => 'lipid']]], 'error:stepkind'],
            'polarity' => [['steps' => [['polarity' => '3_to_5']]], 'error:polarity'],
            'weight 0' => [['steps' => [['weight' => 0]]], 'error:weight'],
            'weight is text' => [['steps' => [['weight' => '1']]], 'error:weight'],
            'minimum' => [['steps' => [['minimum_similarity' => 1.5]]], 'error:minimumsimilarity'],
            'link to nothing' => [['steps' => [['cascade_target' => 'other']]], 'error:cascade'],
            'link to itself' => [['steps' => [1 => ['cascade_from' => 'polypeptide_chain']]], 'error:cascade'],
            'wrong mRNA' => [['steps' => [['expected_sequence' => 'AUG']]], 'error:expected'],
            'wrong chain' => [['steps' => [1 => ['expected_sequence' => ['Val']]]], 'error:expected'],
        ];
    }

    /**
     * Each mistake is reported with its own message.
     *
     * @dataProvider broken_provider
     * @param array $change Entries of the example to replace.
     * @param string $string Expected language string.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_mistakes_are_named(array $change, string $string): void {
        $problems = definition_check::definition(json::encode(array_replace_recursive(starter::definition(), $change)));
        $this->assertCount(1, $problems);
        // Compare the text up to the first placeholder.
        $message = preg_split('/[\d{]|"mrna_strand"|"polypeptide_chain"/', get_string($string, 'qtype_unibio', (object)[
            'step' => '{', 'expected' => '{',
        ]))[0];
        $this->assertNotSame('', $message);
        $this->assertStringContainsString($message, $problems[0]);
    }

    public function test_penalty(): void {
        foreach ([0, 1, 0.5, '0.50000'] as $value) {
            $this->assertSame([], definition_check::penalty($value));
        }
        foreach ([-0.1, 1.1, 'x', '', null] as $value) {
            $this->assertCount(1, definition_check::penalty($value));
        }
    }

    public function test_rules(): void {
        $definition = json::encode(starter::definition());
        foreach ([null, '', ' ', '{"random_codons": 3}', '{"random_codons": 50}'] as $rules) {
            $this->assertSame([], definition_check::rules($rules, $definition));
        }
        foreach (['x', '{}', '{"random_codons": 2}', '{"random_codons": "6"}', '{"random_codons": 6, "a": 1}'] as $rules) {
            $this->assertCount(1, definition_check::rules($rules, $definition));
        }
    }
}
