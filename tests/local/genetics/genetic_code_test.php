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

namespace qtype_unibio\local\genetics;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\genetics\genetic_code::class)]
/**
 * Tests of transcription and translation.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\genetics\genetic_code
 */
final class genetic_code_test extends \basic_testcase {
    public function test_codon_table(): void {
        $expected = [
            'UUU' => 'F', 'UUA' => 'L', 'CUG' => 'L', 'AUU' => 'I', 'AUA' => 'I', 'AUG' => 'M', 'GUC' => 'V', 'UCG' => 'S',
            'AGU' => 'S', 'CCA' => 'P', 'ACC' => 'T', 'GCG' => 'A', 'UAU' => 'Y', 'CAC' => 'H', 'CAG' => 'Q', 'AAC' => 'N',
            'AAG' => 'K', 'GAU' => 'D', 'GAA' => 'E', 'UGC' => 'C', 'UGG' => 'W', 'CGA' => 'R', 'AGA' => 'R', 'GGG' => 'G',
            'UAA' => '*', 'UAG' => '*', 'UGA' => '*', 'UTA' => '?', 'AU' => '?',
        ];
        foreach ($expected as $codon => $residue) {
            $this->assertSame($residue, genetic_code::amino_acid($codon), $codon);
        }
        $this->assertSame(['UAA', 'UAG', 'UGA'], genetic_code::codons(true));
        $this->assertCount(61, genetic_code::codons(false));
    }

    public function test_transcription_and_translation(): void {
        $mrna = genetic_code::transcribe('TACGGCATGTTACGAATT');
        $this->assertSame('AUGCCGUACAAUGCUUAA', $mrna);
        $this->assertSame('TACGGCATGTTACGAATT', genetic_code::template_for($mrna));
        $this->assertSame('MPYNA*', genetic_code::translate($mrna));
        $this->assertSame(['Met', 'Pro', 'Tyr', 'Asn', 'Ala', 'STOP'], genetic_code::names('MPYNA*'));
        // Nothing after the stop codon is read, and bases left over are ignored.
        $this->assertSame('M*', genetic_code::translate('GGAUGUGAAUGCC', genetic_code::reading_start('GGAUGUGAAUGCC')));
        $this->assertSame('MP', genetic_code::translate('AUGCCGU'));
        $this->assertSame('', genetic_code::translate('AU'));
        $this->assertSame([], genetic_code::names(''));
        $this->assertSame(0, genetic_code::reading_start('CCC'));
    }

    public function test_names_people_write(): void {
        $this->assertSame('M', genetic_code::code('MET'));
        $this->assertSame('*', genetic_code::code('stop'));
        $this->assertSame('*', genetic_code::code('*'));
        $this->assertNull(genetic_code::code('Xyz'));
    }
}
