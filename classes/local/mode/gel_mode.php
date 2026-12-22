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
use qtype_unibio\local\gel\gel_check;
use qtype_unibio\local\gel\gel_grader;
use qtype_unibio\local\gel\gel_task;

/**
 * Gels: students put bands into lanes next to a ladder.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gel_mode implements mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return gel_check::problems($definition);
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
        $task = new gel_task($definition);
        $lanes = [];
        foreach ($task->lanes as $lane) {
            $bands = array_map(static fn(int $size): array => [
                'distance' => (int)round($task->distance($size)),
                'size' => $size,
            ], $lane->bands);
            $lanes[] = [
                'id' => $lane->id,
                'name' => $lane->label,
                'title' => $lane->title,
                'bands' => $lane->given ? $bands : null,
            ];
        }
        return ['mode' => 'gel', 'length' => $task->length, 'maxbands' => gel_task::MAX_BANDS, 'lanes' => $lanes];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $task = new gel_task($definition);
        $given = is_array($answer['lanes'] ?? null) ? $answer['lanes'] : [];
        $clean = [];
        foreach (array_keys($task->open_lanes()) as $id) {
            $bands = $task->read_bands($given[$id] ?? null);
            if ($bands) {
                $clean[$id] = implode(', ', $bands);
            }
        }
        return $clean ? ['lanes' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        return count($answer['lanes'] ?? []) === count((new gel_task($definition))->open_lanes());
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $task = new gel_task($definition);
        $lanes = [];
        foreach ($task->open_lanes() as $id => $lane) {
            $lanes[$id] = implode(', ', array_map(static fn(int $size): float => round($task->distance($size)), $lane->bands));
        }
        return ['lanes' => $lanes];
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        return (new gel_grader(new gel_task($definition), $answer['lanes'] ?? [], $penalty))->parts();
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        return (new gel_grader(new gel_task($definition), $answer['lanes'] ?? [], 0.0))->analysis();
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $task = new gel_task($definition);
        $texts = [];
        foreach ($task->open_lanes() as $id => $lane) {
            $bands = array_map(
                static fn(int $distance): string => get_string('bandsize', 'qtype_unibio', [
                    'distance' => $distance,
                    'size' => $task->size($distance),
                ]),
                $task->read_bands($answer['lanes'][$id] ?? null)
            );
            if ($bands) {
                $texts[] = $lane->label . ': ' . implode(', ', $bands);
            }
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        return implode('; ', array_column((new gel_task($definition))->lanes, 'label'));
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $view = $this->student_view($definition);
        $lanes = [];
        foreach ($view['lanes'] as $lane) {
            $bands = array_map(
                static fn(array $band): string => get_string('bandgiven', 'qtype_unibio', $band),
                $lane['bands'] ?? []
            );
            $lanes[] = [
                'id' => $lane['id'],
                'name' => $lane['name'],
                'given' => $lane['bands'] === null
                    ? null
                    : ['bands' => implode(', ', $bands) ?: get_string('nobands', 'qtype_unibio')],
                'value' => $answer['lanes'][$lane['id']] ?? '',
            ];
        }
        return [
            'view' => $view,
            'stagelabel' => get_string('gelstage', 'qtype_unibio'),
            'stagehelp' => get_string('stagehelp:gel', 'qtype_unibio'),
            'hint' => get_string('hint:bands', 'qtype_unibio', $view['length']),
            'lanes' => $lanes,
        ];
    }
}
