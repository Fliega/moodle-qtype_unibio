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
use qtype_unibio\local\kinetics\kinetics_check;
use qtype_unibio\local\kinetics\kinetics_task;
use qtype_unibio\local\kinetics\quantity;
use qtype_unibio\local\part;

/**
 * Kinetics: students find Vmax and Km of an enzyme, or read concentrations off the standard curve of an ELISA.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kinetics_mode implements mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return kinetics_check::problems($definition);
    }

    #[\Override]
    public function check_rules(array $rules): array {
        return [get_string('error:norules', 'qtype_unibio')];
    }

    #[\Override]
    public function build_variant(array $rules, deterministic_rng $rng): array {
        return [];
    }

    #[\Override]
    public function student_view(array $definition): array {
        $task = new kinetics_task($definition);
        $quantities = [];
        foreach ($task->quantities as $quantity) {
            $quantities[] = [
                'id' => $quantity->id,
                'name' => $quantity->name,
                'title' => $quantity->title,
                'detail' => $quantity->detail,
                'axis' => $quantity->axis,
                'series' => $quantity->series,
                'level' => $quantity->level,
            ];
        }
        $showcurve = $task->iselisa && ($definition['show_curve'] ?? true);
        return [
            'mode' => 'kinetics',
            'logarithmic' => $task->iselisa,
            'xlabel' => $task->xlabel,
            'ylabel' => $task->ylabel,
            'series' => $task->series,
            'curve' => $showcurve ? $task->standard_curve($definition['standard_curve']) : null,
            'quantities' => $quantities,
        ];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $given = is_array($answer['values'] ?? null) ? $answer['values'] : [];
        $clean = [];
        foreach (array_keys((new kinetics_task($definition))->quantities) as $id) {
            $value = quantity::read($given[$id] ?? null);
            if ($value !== null) {
                $clean[$id] = $value;
            }
        }
        return $clean ? ['values' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        return count($answer['values'] ?? []) === count((new kinetics_task($definition))->quantities);
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $quantities = (new kinetics_task($definition))->quantities;
        return ['values' => array_map(static fn(quantity $quantity): string => quantity::text($quantity->expected), $quantities)];
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        $parts = [];
        foreach ((new kinetics_task($definition))->quantities as $id => $quantity) {
            $value = $answer['values'][$id] ?? null;
            $right = $value !== null && $quantity->accepts((float)$value);
            $parts[] = new part($quantity->name, $right ? 1.0 : 0.0, $quantity->weight);
        }
        return $parts;
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $quantities = (new kinetics_task($definition))->quantities;
        $total = array_sum(array_column($quantities, 'weight'));
        $parts = [];
        foreach ($quantities as $id => $quantity) {
            $outcomes = ['right' => 1, 'low' => 0, 'high' => 0, 'none' => 0];
            $part = new analysed_part($quantity->code(), $quantity->weight / $total, $outcomes);
            $value = $answer['values'][$id] ?? null;
            $parts[] = match (true) {
                $value === null => $part->found('none'),
                $quantity->accepts((float)$value) => $part->found('right', $value),
                default => $part->found($value < $quantity->expected ? 'low' : 'high', $value),
            };
        }
        return $parts;
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $texts = [];
        foreach ((new kinetics_task($definition))->quantities as $id => $quantity) {
            if (isset($answer['values'][$id])) {
                $texts[] = $quantity->name . ' = ' . $answer['values'][$id];
            }
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        return implode('; ', array_column((new kinetics_task($definition))->quantities, 'name'));
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $task = new kinetics_task($definition);
        $rows = [];
        foreach ($task->concentrations as $index => $concentration) {
            $rows[] = [
                'x' => quantity::text($concentration),
                'values' => array_map(
                    static fn(array $series): string => quantity::text($series['points'][$index][1]),
                    $task->series
                ),
            ];
        }
        $fields = [];
        foreach ($task->quantities as $id => $quantity) {
            $fields[] = ['id' => $id, 'name' => $quantity->name, 'value' => $answer['values'][$id] ?? ''];
        }
        $subtype = $task->iselisa ? 'elisa' : 'curves';
        return [
            'view' => $this->student_view($definition),
            'stagelabel' => get_string('kineticsstage', 'qtype_unibio'),
            'stagehelp' => get_string('stagehelp:' . $subtype, 'qtype_unibio'),
            'hint' => get_string('hint:' . $subtype, 'qtype_unibio'),
            'xlabel' => $task->xlabel,
            'ylabel' => $task->ylabel,
            'series' => array_map(static fn(array $series): array => ['label' => $series['label']], $task->series),
            'rows' => $rows,
            'fields' => $fields,
        ];
    }
}
