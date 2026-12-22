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

use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a transcription and translation task.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sequence_check {
    /** @var int Longest template in bases. */
    public const MAX_BASES = 600;

    /** @var int Most steps in a question. */
    private const MAX_STEPS = 10;

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        if (($definition['subtype'] ?? 'transcription_translation') !== 'transcription_translation') {
            return [self::message('subtype')];
        }
        $template = $definition['template_dna_3_to_5'] ?? null;
        $clean = is_string($template) ? sequence_task::clean_bases($template) : '';
        if (!preg_match('/^[ACGT]{3,' . self::MAX_BASES . '}$/', $clean)) {
            return [self::message('template', self::MAX_BASES)];
        }
        $steps = $definition['steps'] ?? null;
        if (!is_array($steps) || !array_is_list($steps) || !$steps || count($steps) > self::MAX_STEPS) {
            return [self::message('steps', self::MAX_STEPS)];
        }
        $problems = self::is_residue_list($definition['distractor_codons'] ?? []) ? [] : [self::message('distractorcodons')];
        $ids = [];
        foreach ($steps as $index => $step) {
            $problem = self::step_problem($step, $ids);
            if ($problem !== null) {
                $problems[] = self::message('step', ['number' => $index + 1, 'problem' => $problem]);
                continue;
            }
            $ids[] = $step['step_id'];
        }
        // The answers can only be compared once all steps can be read.
        return $problems ?: self::link_problems($steps) ?: self::answer_problems($definition);
    }

    /**
     * The first problem of a step.
     *
     * @param mixed $step Step.
     * @param string[] $ids Ids of the steps before.
     * @return string|null
     */
    private static function step_problem(mixed $step, array $ids): ?string {
        $id = is_array($step) ? $step['step_id'] ?? null : null;
        if (!is_string($id) || !preg_match('/^[a-z][a-z0-9_]{0,49}$/', $id) || in_array($id, $ids, true)) {
            return self::message('stepid');
        }
        if (sequence_step::kind_of($step) === null) {
            return self::message('stepkind');
        }
        if (($step['polarity'] ?? '5_to_3') !== '5_to_3') {
            return self::message('polarity');
        }
        if (!part::is_weight($step['weight'] ?? 1)) {
            return self::message('weight');
        }
        $minimum = $step['minimum_similarity'] ?? 0;
        $valid = (is_int($minimum) || is_float($minimum)) && $minimum >= 0 && $minimum <= 1;
        return $valid ? null : self::message('minimumsimilarity');
    }

    /**
     * Problems in the links between steps: only an earlier mRNA can be carried forward to a chain.
     *
     * @param array[] $steps Steps.
     * @return string[]
     */
    private static function link_problems(array $steps): array {
        $kinds = [];
        foreach ($steps as $step) {
            $kinds[$step['step_id']] = sequence_step::kind_of($step);
        }
        $order = array_keys($kinds);
        $links = [];
        foreach ($steps as $step) {
            if (isset($step['cascade_from'])) {
                $links[] = [$step['cascade_from'], $step['step_id']];
            }
            if (isset($step['cascade_target'])) {
                $links[] = [$step['step_id'], $step['cascade_target']];
            }
        }
        foreach ($links as [$from, $to]) {
            $valid = is_string($from) && is_string($to)
                && ($kinds[$from] ?? '') === sequence_step::MRNA
                && ($kinds[$to] ?? '') === sequence_step::POLYPEPTIDE
                && array_search($from, $order, true) < array_search($to, $order, true);
            if (!$valid) {
                return [self::message('cascade')];
            }
        }
        return [];
    }

    /**
     * Expected sequences that do not follow from the template.
     *
     * @param array $definition Definition.
     * @return string[]
     */
    private static function answer_problems(array $definition): array {
        $task = new sequence_task($definition);
        $problems = [];
        foreach ($definition['steps'] as $data) {
            $step = $task->steps[$data['step_id']];
            $expected = $task->expected($step);
            if (isset($data['expected_sequence']) && self::given_answer($step, $data['expected_sequence']) !== $expected) {
                $problems[] = self::message('expected', [
                    'step' => $step->id,
                    'expected' => $step->kind === sequence_step::MRNA
                        ? $expected
                        : implode('-', genetic_code::names($expected)),
                ]);
            }
        }
        return $problems;
    }

    /**
     * An expected sequence in the form used for grading.
     *
     * @param sequence_step $step Step.
     * @param mixed $sequence Sequence in the definition.
     * @return string|null Null if it cannot be read.
     */
    private static function given_answer(sequence_step $step, mixed $sequence): ?string {
        if ($step->kind === sequence_step::MRNA) {
            return is_string($sequence) ? sequence_task::clean_bases($sequence) : null;
        }
        $text = is_array($sequence) ? implode(' ', array_filter($sequence, 'is_string')) : $sequence;
        return is_string($text) ? sequence_task::encode_residues(sequence_task::clean_residues($text)) : null;
    }

    /**
     * Whether a value is a list of names of amino acids.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_residue_list(mixed $value): bool {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }
        $known = array_filter($value, static fn(mixed $name): bool => is_string($name) && genetic_code::code($name) !== null);
        return count($known) === count($value);
    }

    /**
     * An error message.
     *
     * @param string $name Part of the string name.
     * @param mixed $a Data for the string.
     * @return string
     */
    private static function message(string $name, mixed $a = null): string {
        return get_string('error:' . $name, 'qtype_unibio', $a);
    }
}
