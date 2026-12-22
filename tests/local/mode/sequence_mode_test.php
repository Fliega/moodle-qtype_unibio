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

use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\genetics\sequence_task;
use qtype_unibio\local\part;
use qtype_unibio\local\starter;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\sequence_mode::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\genetics\sequence_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\genetics\sequence_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\part::class)]
/**
 * Tests of the molecular genetics mode.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\mode\sequence_mode
 * @covers     \qtype_unibio\local\genetics\sequence_step
 * @covers     \qtype_unibio\local\genetics\sequence_task
 * @covers     \qtype_unibio\local\part
 */
final class sequence_mode_test extends \advanced_testcase {
    /**
     * Grade an answer to the example question.
     *
     * @param string $mrna mRNA the student wrote.
     * @param string $chain Amino acids the student wrote.
     * @param bool $cascade Whether errors are carried forward.
     * @return part[]
     */
    private function grade(string $mrna, string $chain, bool $cascade = true): array {
        $mode = new sequence_mode();
        $definition = starter::definition();
        $answer = ['steps' => ['mrna_strand' => $mrna, 'polypeptide_chain' => $chain]];
        return $mode->grade($definition, $mode->clean_answer($definition, $answer), $cascade);
    }

    public function test_right_answer_in_any_spelling(): void {
        $parts = $this->grade("5'-aug ccg uac aau gcu uaa-3'", 'met, PRO Tyr-asn ala stop');
        $this->assertSame([1.0, 1.0], array_column($parts, 'score'));
        $this->assertSame(1.0, part::fraction($parts));
        $this->assertFalse($parts[1]->carried);
    }

    public function test_partial_credit_follows_the_edit_distance(): void {
        [$mrna, $chain] = $this->grade('AUGCCGUACAAUGCUUAG', 'Met-Pro-Tyr-Asn-STOP');
        $this->assertEqualsWithDelta(17 / 18, $mrna->score, 1e-9);
        $this->assertEqualsWithDelta(5 / 6, $chain->score, 1e-9);
    }

    public function test_errors_are_carried_forward_only_if_set(): void {
        // CCG became CAG, so the student's own mRNA codes for Gln.
        $answer = ['AUGCAGUACAAUGCUUAA', 'Met-Gln-Tyr-Asn-Ala-STOP'];
        [$mrna, $chain] = $this->grade($answer[0], $answer[1], true);
        $this->assertEqualsWithDelta(17 / 18, $mrna->score, 1e-9);
        $this->assertSame(1.0, $chain->score);
        $this->assertTrue($chain->carried);
        [, $chain] = $this->grade($answer[0], $answer[1], false);
        $this->assertEqualsWithDelta(5 / 6, $chain->score, 1e-9);
        $this->assertFalse($chain->carried);
    }

    public function test_right_chain_after_a_wrong_mrna_keeps_its_marks(): void {
        [, $chain] = $this->grade('AUGCAGUACAAUGCUUAA', 'Met-Pro-Tyr-Asn-Ala-STOP');
        $this->assertSame(1.0, $chain->score);
        $this->assertFalse($chain->carried);
    }

    public function test_error_in_the_start_codon_does_not_move_the_reading_frame(): void {
        // The strand has another AUG at position 11, outside of the frame.
        [, $chain] = $this->grade('AUCCCGUACAAUGCUUAA', 'Ile-Pro-Tyr-Asn-Ala-STOP');
        $this->assertSame(1.0, $chain->score);
    }

    public function test_made_up_mrna_carries_nothing_forward(): void {
        [$mrna, $chain] = $this->grade('UAA', 'STOP');
        $this->assertSame(0.0, $mrna->score);
        $this->assertEqualsWithDelta(1 / 6, $chain->score, 1e-9);
        // The copied template is no mRNA.
        $this->assertSame(0.0, $this->grade('TACGGCATGTTACGAATT', '')[0]->score);
        // A chain without an mRNA is graded on its own.
        $this->assertSame([0.0, 1.0], array_column($this->grade('', 'Met-Pro-Tyr-Asn-Ala-STOP'), 'score'));
    }

    public function test_early_stop_codon_does_not_give_full_marks(): void {
        // CCG became UAG: one amino acid instead of five.
        [$mrna, $chain] = $this->grade('AUGUAGUACAAUGCUUAA', 'Met-STOP');
        $this->assertEqualsWithDelta(16 / 18, $mrna->score, 1e-9);
        // Two of six codes agree with the right chain, which is better than one fifth.
        $this->assertEqualsWithDelta(2 / 6, $chain->score, 1e-9);
        $this->assertFalse($chain->carried);
        // GCU became UAG: four amino acids, one of them wrong because of the mRNA.
        [, $chain] = $this->grade('AUGCAGUACAAUUAGUAA', 'Met-Gln-Tyr-Asn-STOP');
        $this->assertEqualsWithDelta(4 / 5, $chain->score, 1e-9);
        $this->assertTrue($chain->carried);
        // A stop codon that is lost makes the chain longer, which costs nothing.
        [, $chain] = $this->grade('AUGCCGUACAAUGCUCAA', 'Met-Pro-Tyr-Asn-Ala-Gln');
        $this->assertSame(1.0, $chain->score);
        $this->assertSame(0.0, sequence_task::share_of_length('MP*', '*'));
    }

    public function test_unknown_names_never_match(): void {
        $this->assertSame(0.0, $this->grade('AUGCCTUACAAUGCUUAA', '? x xx')[1]->score);
    }

    public function test_weights_and_minimum(): void {
        $mode = new sequence_mode();
        $definition = starter::definition();
        $definition['steps'][0]['weight'] = 3;
        $definition['steps'][1]['weight'] = 1;
        $definition['steps'][1]['minimum_similarity'] = 0.9;
        $answer = ['steps' => ['mrna_strand' => 'AUGCCGUACAAUGCUUAA', 'polypeptide_chain' => ['Met', 'Pro', 'Tyr', 'Asn', 'Ala']]];
        $parts = $mode->grade($definition, $mode->clean_answer($definition, $answer), false);
        $this->assertSame(0.0, $parts[1]->score);
        $this->assertSame(0.75, part::fraction($parts));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new sequence_mode();
        $definition = starter::definition();
        $this->assertSame([], $mode->clean_answer($definition, []));
        $this->assertSame([], $mode->clean_answer($definition, ['steps' => 'text']));
        $this->assertSame([], $mode->clean_answer($definition, ['steps' => ['other' => 'AUG', 'mrna_strand' => ' - ']]));
        $this->assertSame([], $mode->clean_answer($definition, ['steps' => ['mrna_strand' => 5]]));
        $clean = $mode->clean_answer($definition, ['steps' => ['polypeptide_chain' => ['met', ['Pro'], 7]], 'more' => 1]);
        $this->assertSame(['steps' => ['polypeptide_chain' => ['Met']]], $clean);
        $long = $mode->clean_answer($definition, ['steps' => ['mrna_strand' => str_repeat('A', 60000)]]);
        $this->assertSame(2000, strlen($long['steps']['mrna_strand']));
    }

    public function test_student_view_has_no_answers(): void {
        $definition = starter::definition() + ['note' => 'secret'];
        $view = json_encode((new sequence_mode())->student_view($definition));
        foreach (['AUGCCG', 'expected', 'weight', 'secret', 'cascade'] as $text) {
            $this->assertStringNotContainsString($text, $view);
        }
        $this->assertStringContainsString('TACGGCATGTTACGAATT', $view);
    }

    public function test_tiles(): void {
        $mode = new sequence_mode();
        $definition = starter::definition();
        [$bases, $residues] = array_column($mode->student_view($definition)['steps'], 'tiles');
        $this->assertSame(['A', 'U', 'G', 'C', 'T'], $bases);
        $this->assertCount(21, $residues);
        // Without distractors the tiles are the same for every gene.
        $other = array_merge($definition, ['template_dna_3_to_5' => 'TACATT']);
        $this->assertSame($residues, $mode->student_view($other)['steps'][1]['tiles']);
        // With distractors there are fewer, in an order that says nothing about the chain.
        $definition['distractor_codons'] = ['trp', 'Val', 'Met'];
        $tiles = $mode->student_view($definition)['steps'][1]['tiles'];
        $this->assertSame(['Ala', 'Asn', 'Met', 'Pro', 'Trp', 'Tyr', 'Val', 'STOP'], $tiles);
        $open = array_merge($definition, ['template_dna_3_to_5' => 'TACGGC']);
        $this->assertSame(['Met', 'Pro', 'Trp', 'Val', 'STOP'], $mode->student_view($open)['steps'][1]['tiles']);
    }

    public function test_variants_are_genes_that_can_be_solved(): void {
        $mode = new sequence_mode();
        $templates = [];
        for ($seed = 1; $seed <= 50; $seed++) {
            $variant = $mode->build_variant(['random_codons' => 6], new deterministic_rng(crc32('unibio_' . $seed)));
            $this->assertSame(
                $variant,
                $mode->build_variant(['random_codons' => 6], new deterministic_rng(crc32('unibio_' . $seed)))
            );
            $definition = array_merge(starter::definition(), $variant);
            $correct = $mode->correct_answer($definition);
            $this->assertSame(18, strlen($correct['steps']['mrna_strand']));
            $this->assertCount(6, $correct['steps']['polypeptide_chain']);
            $this->assertSame(['Met', 'STOP'], [
                $correct['steps']['polypeptide_chain'][0],
                $correct['steps']['polypeptide_chain'][5],
            ]);
            $this->assertSame(1.0, part::fraction($mode->grade($definition, $correct, true)));
            $templates[] = $variant['template_dna_3_to_5'];
        }
        $this->assertCount(50, array_unique($templates));
    }
}
