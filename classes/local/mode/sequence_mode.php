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

use qtype_unibio\local\analysed_part;
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\genetics\genetic_code;
use qtype_unibio\local\genetics\sequence_check;
use qtype_unibio\local\genetics\sequence_step;
use qtype_unibio\local\genetics\sequence_task;
use qtype_unibio\local\part;

/**
 * Molecular genetics: students write the mRNA of a template strand and the chain it codes for.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sequence_mode implements mode {
    /** @var int Fewest codons in a random template: start, one amino acid and stop. */
    private const MIN_CODONS = 3;

    /** @var int Most codons in a random template. */
    private const MAX_CODONS = 50;

    /** @var int Longest accepted sequence in letters, several times the longest template. */
    private const MAX_LENGTH = 2000;

    #[\Override]
    public function check_definition(array $definition): array {
        return sequence_check::problems($definition);
    }

    #[\Override]
    public function check_rules(array $rules): array {
        $codons = $rules['random_codons'] ?? null;
        if (count($rules) !== 1 || !is_int($codons) || $codons < self::MIN_CODONS || $codons > self::MAX_CODONS) {
            $limits = ['min' => self::MIN_CODONS, 'max' => self::MAX_CODONS];
            return [get_string('error:randomcodons', 'qtype_unibio', $limits)];
        }
        return [];
    }

    #[\Override]
    public function build_variant(array $rules, deterministic_rng $rng): array {
        $mrna = 'AUG';
        $codons = genetic_code::codons(false);
        for ($i = 2; $i < $rules['random_codons']; $i++) {
            $mrna .= $rng->pick($codons);
        }
        $mrna .= $rng->pick(genetic_code::codons(true));
        return ['template_dna_3_to_5' => genetic_code::template_for($mrna)];
    }

    #[\Override]
    public function student_view(array $definition): array {
        $task = new sequence_task($definition);
        $steps = [];
        foreach ($task->steps as $step) {
            $steps[] = [
                'id' => $step->id,
                'kind' => $step->kind,
                'label' => $step->label,
                'tiles' => $task->tiles($step),
            ];
        }
        return ['mode' => 'sequence', 'template' => $task->template, 'steps' => $steps];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $given = is_array($answer['steps'] ?? null) ? $answer['steps'] : [];
        $clean = [];
        foreach ((new sequence_task($definition))->steps as $step) {
            $value = $given[$step->id] ?? '';
            $value = is_array($value) ? implode(' ', array_filter($value, 'is_string')) : $value;
            if (!is_string($value)) {
                continue;
            }
            $value = substr($value, 0, self::MAX_LENGTH);
            $value = $step->kind === sequence_step::MRNA
                ? sequence_task::clean_bases($value)
                : sequence_task::clean_residues($value);
            if ($value) {
                $clean[$step->id] = $value;
            }
        }
        return $clean ? ['steps' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        return count($answer['steps'] ?? []) === count($definition['steps']);
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $task = new sequence_task($definition);
        $steps = [];
        foreach ($task->steps as $step) {
            $expected = $task->expected($step);
            $steps[$step->id] = $step->kind === sequence_step::MRNA ? $expected : genetic_code::names($expected);
        }
        return ['steps' => $steps];
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        return array_values(self::grade_steps(new sequence_task($definition), $answer, $cascade));
    }

    /**
     * Scores of the steps.
     *
     * @param sequence_task $task Task.
     * @param array $answer Clean answer.
     * @param bool $cascade Whether errors are carried forward.
     * @return array<string, part> Parts by the id of the step.
     */
    private static function grade_steps(sequence_task $task, array $answer, bool $cascade): array {
        $given = $answer['steps'] ?? [];
        $parts = [];
        foreach ($task->steps as $id => $step) {
            $sequence = $given[$id] ?? '';
            $sequence = is_array($sequence) ? sequence_task::encode_residues($sequence) : $sequence;
            $score = self::score($step, $task->expected($step), $sequence);
            $carried = false;
            // A source step that is too far off scores 0 and carries nothing forward.
            if ($cascade && $step->source !== null && $parts[$step->source]->score > 0) {
                $chain = $task->translate($given[$step->source]);
                $own = self::score($step, $chain, $sequence) * sequence_task::share_of_length($task->expected($step), $chain);
                $carried = $own > $score;
                $score = max($score, $own);
            }
            $parts[$id] = new part(self::label($step), $score, $step->weight, $carried);
        }
        return $parts;
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $task = new sequence_task($definition);
        $scores = self::grade_steps($task, $answer, $cascade);
        $total = array_sum(array_column($scores, 'weight'));
        $parts = [];
        foreach ($task->steps as $id => $step) {
            $ismrna = $step->kind === sequence_step::MRNA;
            $special = $ismrna ? ['thymine' => 0.5, 'reversed' => 0] : ['carried' => 1];
            $outcomes = ['right' => 1] + $special + ['close' => 0.5, 'wrong' => 0, 'none' => 0];
            $part = new analysed_part($step->label ?: $step->id, $step->weight / $total, $outcomes);
            $given = $answer['steps'][$id] ?? null;
            if ($given === null) {
                $parts[] = $part->found('none');
                continue;
            }
            $outcome = self::outcome($scores[$id], $task->expected($step), $given);
            $parts[] = $part->found($outcome, self::text($given), $scores[$id]->score);
        }
        return $parts;
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $texts = [];
        foreach ((new sequence_task($definition))->steps as $id => $step) {
            if (isset($answer['steps'][$id])) {
                $texts[] = self::label($step) . ': ' . self::text($answer['steps'][$id]);
            }
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        return "3'-" . (new sequence_task($definition))->template . "-5'";
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $view = $this->student_view($definition);
        $view['templatetrack'] = [
            'name' => get_string('templatestrand', 'qtype_unibio'),
            'caption' => get_string('caption:template', 'qtype_unibio'),
        ];
        $steps = [];
        foreach (array_values((new sequence_task($definition))->steps) as $index => $step) {
            $view['steps'][$index]['name'] = self::label($step);
            $view['steps'][$index]['caption'] = get_string('caption:' . $step->kind, 'qtype_unibio');
            $steps[] = [
                'id' => $step->id,
                'label' => self::label($step),
                'tiles' => $view['steps'][$index]['tiles'],
                'hint' => get_string('hint:' . $step->kind, 'qtype_unibio'),
                'value' => self::text($answer['steps'][$step->id] ?? ''),
            ];
        }
        return [
            'view' => $view,
            'stagelabel' => get_string('sequencestage', 'qtype_unibio'),
            'stagehelp' => get_string('stagehelp:sequence', 'qtype_unibio'),
            'template' => $view['template'],
            'steps' => $steps,
        ];
    }

    /**
     * Score of a sequence.
     *
     * @param sequence_step $step Step.
     * @param string $expected Right sequence.
     * @param string $given Sequence of the student.
     * @return float From 0 to 1; 0 below the minimum of the step.
     */
    private static function score(sequence_step $step, string $expected, string $given): float {
        if ($expected === '' || $given === '') {
            return 0.0;
        }
        $similarity = sequence_task::similarity($expected, $given);
        return $similarity < $step->minimum ? 0.0 : $similarity;
    }

    /**
     * What happened to a step that has an answer.
     *
     * @param part $part Score of the step.
     * @param string $expected Right sequence.
     * @param string|string[] $given Sequence of the student.
     * @return string Id of an outcome, see {@see analysed_part}.
     */
    private static function outcome(part $part, string $expected, string|array $given): string {
        return match (true) {
            $part->carried => 'carried',
            $part->score >= 1 => 'right',
            $given === strtr($expected, 'U', 'T') => 'thymine',
            $given === strrev($expected) => 'reversed',
            default => $part->score > 0 ? 'close' : 'wrong',
        };
    }

    /**
     * Label of a step.
     *
     * @param sequence_step $step Step.
     * @return string
     */
    private static function label(sequence_step $step): string {
        return $step->label !== '' ? $step->label : get_string('step:' . $step->kind, 'qtype_unibio');
    }

    /**
     * A sequence as text.
     *
     * @param string|string[] $sequence Bases or names of amino acids.
     * @return string
     */
    private static function text(string|array $sequence): string {
        return is_array($sequence) ? implode('-', $sequence) : $sequence;
    }
}
