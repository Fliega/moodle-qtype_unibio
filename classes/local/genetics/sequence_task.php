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
 * A transcription and translation task.
 *
 * The right answers are worked out from the template strand, so they also exist for random variants.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sequence_task {
    /** @var string Template DNA from 3' to 5'. */
    public readonly string $template;

    /** @var array<string, sequence_step> Steps by id. */
    public readonly array $steps;

    /** @var string[] Names of amino acids offered next to the right ones; empty to offer all. */
    private readonly array $distractors;

    /** @var string mRNA made from the template. */
    private readonly string $mrna;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $this->template = self::clean_bases($definition['template_dna_3_to_5']);
        $this->mrna = genetic_code::transcribe($this->template);
        $this->distractors = $definition['distractor_codons'] ?? [];
        $sources = [];
        foreach ($definition['steps'] as $data) {
            if (isset($data['cascade_target'])) {
                $sources[$data['cascade_target']] = $data['step_id'];
            }
        }
        $steps = [];
        foreach ($definition['steps'] as $data) {
            $steps[$data['step_id']] = new sequence_step($data, $data['cascade_from'] ?? $sources[$data['step_id']] ?? null);
        }
        $this->steps = $steps;
    }

    /**
     * The right answer of a step.
     *
     * @param sequence_step $step Step.
     * @return string Bases or one-letter codes.
     */
    public function expected(sequence_step $step): string {
        return $step->kind === sequence_step::MRNA ? $this->mrna : $this->translate($this->mrna);
    }

    /**
     * The tiles a step is built from.
     *
     * Bases include T, which is right in DNA only. Amino acids are all there are, unless the teacher names distractors.
     *
     * @param sequence_step $step Step.
     * @return string[] In an order that does not depend on the right answer.
     */
    public function tiles(sequence_step $step): array {
        if ($step->kind === sequence_step::MRNA) {
            return ['A', 'U', 'G', 'C', 'T'];
        }
        $names = genetic_code::all_names();
        if (!$this->distractors) {
            return $names;
        }
        // The stop codon is always there, so that a missing tile does not tell that the chain has no end.
        $codes = $this->expected($step) . self::encode_residues($this->distractors) . genetic_code::STOP;
        return array_values(array_intersect($names, genetic_code::names($codes)));
    }

    /**
     * Translate a mRNA in the reading frame of the right one.
     *
     * An error of the student in front of or in the start codon must not move the frame to a later AUG.
     *
     * @param string $mrna mRNA from 5' to 3'.
     * @return string One-letter codes.
     */
    public function translate(string $mrna): string {
        return genetic_code::translate($mrna, genetic_code::reading_start($this->mrna));
    }

    /**
     * Similarity of two sequences: 1 minus the edit distance divided by the longer length.
     *
     * @param string $expected Sequence that is not empty.
     * @param string $given Sequence of the student.
     * @return float From 0 to 1.
     */
    public static function similarity(string $expected, string $given): float {
        return max(0.0, 1 - levenshtein($expected, $given) / max(strlen($expected), strlen($given), 1));
    }

    /**
     * How much of the right length a chain made from the student's own mRNA has.
     *
     * An early stop codon makes a short chain, which is less work than the task asks for.
     *
     * @param string $expected Right chain in one-letter codes.
     * @param string $own Chain that follows from the student's mRNA.
     * @return float From 0 to 1, where 1 also stands for longer chains. The stop codon does not count.
     */
    public static function share_of_length(string $expected, string $own): float {
        $length = strlen(rtrim($expected, genetic_code::STOP));
        return min(1.0, strlen(rtrim($own, genetic_code::STOP)) / max($length, 1));
    }

    /**
     * Bases in capitals without spaces, hyphens, digits and prime signs.
     *
     * @param string $text Text.
     * @return string Letters only. Letters that are no bases stay, so that they count as errors.
     */
    public static function clean_bases(string $text): string {
        return strtoupper(preg_replace('/[^a-z]+/i', '', $text));
    }

    /**
     * Split a chain of amino acids into names.
     *
     * @param string $text Names separated by hyphens, spaces or commas.
     * @return string[] Standard names; words that are no amino acids stay as they are.
     */
    public static function clean_residues(string $text): array {
        $words = preg_split('/[^a-z*]+/i', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_map(static function (string $word): string {
            $code = genetic_code::code($word);
            return $code === null ? $word : genetic_code::names($code)[0];
        }, $words);
    }

    /**
     * One-letter codes of a list of names.
     *
     * @param string[] $names Names.
     * @return string A name that is no amino acid becomes a letter that never matches.
     */
    public static function encode_residues(array $names): string {
        return implode('', array_map(static fn(string $name): string => genetic_code::code($name) ?? 'x', $names));
    }
}
