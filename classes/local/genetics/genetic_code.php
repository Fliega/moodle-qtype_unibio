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

/**
 * Transcription and translation with the standard genetic code.
 *
 * Amino acids are one-letter codes internally, with * for a stop codon.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class genetic_code {
    /** @var string Stop codon. */
    public const STOP = '*';

    /** @var string Stands for a codon that cannot be read; no answer matches it. */
    public const UNREADABLE = '?';

    /** @var string Bases in the order of the codon table. */
    private const BASES = 'UCAG';

    /** @var string Amino acids of the 64 codons from UUU to GGG. */
    private const AMINO_ACIDS = 'FFLLSSSSYY**CC*WLLLLPPPPHHQQRRRRIIIMTTTTNNKKSSRRVVVVAAAADDEEGGGG';

    /** @var array<string, string> Three-letter names by one-letter code. */
    private const NAMES = [
        'A' => 'Ala', 'R' => 'Arg', 'N' => 'Asn', 'D' => 'Asp', 'C' => 'Cys', 'Q' => 'Gln', 'E' => 'Glu',
        'G' => 'Gly', 'H' => 'His', 'I' => 'Ile', 'L' => 'Leu', 'K' => 'Lys', 'M' => 'Met', 'F' => 'Phe',
        'P' => 'Pro', 'S' => 'Ser', 'T' => 'Thr', 'W' => 'Trp', 'Y' => 'Tyr', 'V' => 'Val', self::STOP => 'STOP',
    ];

    /**
     * The amino acid of a codon.
     *
     * @param string $codon Three RNA bases.
     * @return string One-letter code, * for a stop codon.
     */
    public static function amino_acid(string $codon): string {
        if (!preg_match('/^[UCAG]{3}$/', $codon)) {
            return self::UNREADABLE;
        }
        $index = 0;
        foreach (str_split($codon) as $base) {
            $index = $index * 4 + strpos(self::BASES, $base);
        }
        return self::AMINO_ACIDS[$index];
    }

    /**
     * All codons, or those with a certain meaning.
     *
     * @param bool $stop Whether to return the stop codons or all others.
     * @return string[]
     */
    public static function codons(bool $stop): array {
        $codons = [];
        foreach (str_split(self::BASES) as $first) {
            foreach (str_split(self::BASES) as $second) {
                foreach (str_split(self::BASES) as $third) {
                    $codons[] = $first . $second . $third;
                }
            }
        }
        return array_values(array_filter(
            $codons,
            static fn(string $codon): bool => (self::amino_acid($codon) === self::STOP) === $stop
        ));
    }

    /**
     * The mRNA made from a template strand.
     *
     * @param string $template Template DNA from 3' to 5'.
     * @return string mRNA from 5' to 3'.
     */
    public static function transcribe(string $template): string {
        return strtr($template, ['A' => 'U', 'T' => 'A', 'G' => 'C', 'C' => 'G']);
    }

    /**
     * The template strand that a mRNA is made from.
     *
     * @param string $mrna mRNA from 5' to 3'.
     * @return string Template DNA from 3' to 5'.
     */
    public static function template_for(string $mrna): string {
        return strtr($mrna, ['A' => 'T', 'U' => 'A', 'G' => 'C', 'C' => 'G']);
    }

    /**
     * Position of the first start codon.
     *
     * @param string $mrna mRNA from 5' to 3'.
     * @return int 0 if there is none.
     */
    public static function reading_start(string $mrna): int {
        return strpos($mrna, 'AUG') ?: 0;
    }

    /**
     * Translate a mRNA up to and including the first stop codon.
     *
     * @param string $mrna mRNA from 5' to 3'.
     * @param int $start Position of the first codon.
     * @return string One-letter codes. Bases left over at the end are ignored.
     */
    public static function translate(string $mrna, int $start = 0): string {
        $chain = '';
        $length = strlen($mrna);
        for ($i = $start; $i + 3 <= $length; $i += 3) {
            $residue = self::amino_acid(substr($mrna, $i, 3));
            $chain .= $residue;
            if ($residue === self::STOP) {
                break;
            }
        }
        return $chain;
    }

    /**
     * The one-letter code of an amino acid a person wrote.
     *
     * @param string $name Three-letter name in any case, or a common sign for a stop codon.
     * @return string|null Null if the name is not known.
     */
    public static function code(string $name): ?string {
        $name = ucfirst(strtolower($name));
        if (in_array($name, ['Stop', 'Ter', '*'], true)) {
            return self::STOP;
        }
        return array_search($name, self::NAMES, true) ?: null;
    }

    /**
     * All three-letter names in alphabetical order, with the stop codon at the end.
     *
     * @return string[]
     */
    public static function all_names(): array {
        $names = array_values(array_diff(self::NAMES, [self::NAMES[self::STOP]]));
        sort($names, SORT_STRING);
        return [...$names, self::NAMES[self::STOP]];
    }

    /**
     * Three-letter names of a chain.
     *
     * @param string $chain One-letter codes.
     * @return string[]
     */
    public static function names(string $chain): array {
        return $chain === '' ? [] : array_map(
            static fn(string $code): string => self::NAMES[$code] ?? self::UNREADABLE,
            str_split($chain)
        );
    }
}
