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
use qtype_unibio\local\anatomy\anatomy_check;
use qtype_unibio\local\anatomy\anatomy_task;
use qtype_unibio\local\anatomy\pin;
use qtype_unibio\local\anatomy\structure;
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\image\layer;
use qtype_unibio\local\part;

/**
 * Anatomy and microscopy: students place labels on images, which can show several magnifications.
 *
 * The areas that count are part of the answer key and never reach the browser before the review.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class anatomy_mode implements image_mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return anatomy_check::problems($definition);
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
        $task = new anatomy_task($definition);
        $layers = [];
        foreach ($task->layers as $layer) {
            $layers[] = ['number' => $layer->number, 'name' => $layer->name, 'alt' => $layer->alt];
        }
        $labels = [];
        foreach ($task->labels as $id => $name) {
            $labels[] = ['id' => $id, 'name' => $name];
        }
        return ['mode' => 'anatomy', 'layers' => $layers, 'labels' => $labels, 'count' => count($task->weights)];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $task = new anatomy_task($definition);
        $given = is_array($answer['pins'] ?? null) ? $answer['pins'] : [];
        $clean = [];
        foreach (array_keys($task->labels) as $id) {
            $pin = pin::read($given[$id] ?? null, count($task->layers));
            if ($pin !== null) {
                $clean[$id] = $pin->text(count($task->layers));
            }
        }
        return $clean ? ['pins' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        return count($answer['pins'] ?? []) >= count((new anatomy_task($definition))->weights);
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $task = new anatomy_task($definition);
        $pins = [];
        foreach ($task->labels as $id => $label) {
            if (isset($task->weights[$label])) {
                $pins[$id] = $task->right_position($label)->text(count($task->layers));
            }
        }
        return ['pins' => $pins];
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        $task = new anatomy_task($definition);
        $deduction = $penalty * array_sum($task->weights) / count($task->weights);
        $missing = $task->weights;
        $parts = [];
        foreach ($answer['pins'] ?? [] as $id => $position) {
            $label = $task->labels[$id];
            if (!isset($task->weights[$label])) {
                $parts[] = part::extra($label, $deduction);
                continue;
            }
            $right = $task->label_at(pin::read($position, count($task->layers))) === $label;
            $parts[] = new part($label, $right ? 1.0 : 0.0, $task->weights[$label]);
            unset($missing[$label]);
        }
        // Names of missing labels would tell which ones are distractors.
        if ($missing) {
            $parts[] = new part(get_string('missinglabels', 'qtype_unibio', count($missing)), 0.0, array_sum($missing));
        }
        return $parts;
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $task = new anatomy_task($definition);
        $total = array_sum($task->weights);
        $parts = [];
        foreach ($task->labels as $id => $label) {
            $belongs = isset($task->weights[$label]);
            $outcomes = $belongs ? ['right' => 1, 'elsewhere' => 0, 'outside' => 0, 'none' => 0] : ['used' => 0, 'unused' => 0];
            $part = new analysed_part($label, ($task->weights[$label] ?? 0.0) / $total, $outcomes);
            $parts[] = $part;
            $pin = pin::read($answer['pins'][$id] ?? null, count($task->layers));
            if ($pin === null) {
                $part->found($belongs ? 'none' : 'unused');
                continue;
            }
            $area = $task->label_at($pin);
            $outcome = match (true) {
                !$belongs => 'used',
                $area === $label => 'right',
                default => $area === null ? 'outside' : 'elsewhere',
            };
            $part->found($outcome, $area ?? get_string('outcome:outside', 'qtype_unibio'));
        }
        return $parts;
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $task = new anatomy_task($definition);
        $names = array_column($task->layers, 'name', 'number');
        $texts = [];
        foreach ($answer['pins'] ?? [] as $id => $position) {
            $pin = pin::read($position, count($task->layers));
            $a = ['label' => $task->labels[$id], 'layer' => $names[$pin->layer], 'x' => $pin->x, 'y' => $pin->y];
            $texts[] = get_string('pinplaced', 'qtype_unibio', $a);
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        return implode(', ', (new anatomy_task($definition))->labels);
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $view = $this->student_view($definition);
        $several = count($view['layers']) > 1;
        $labels = [];
        foreach ($view['labels'] as $label) {
            $labels[] = $label + ['value' => $answer['pins'][$label['id']] ?? ''];
        }
        return [
            'view' => $view,
            'stagelabel' => get_string('anatomystage', 'qtype_unibio'),
            'stagehelp' => get_string('stagehelp:anatomy', 'qtype_unibio'),
            'several' => $several,
            'layers' => $view['layers'],
            'labels' => $labels,
            'task' => get_string('labelstoplace', 'qtype_unibio', ['count' => $view['count'], 'all' => count($labels)]),
            'hint' => get_string($several ? 'hint:pins' : 'hint:pin', 'qtype_unibio'),
        ];
    }

    #[\Override]
    public function layers(array $definition, ?array $answer = null): array {
        return layer::all($definition);
    }

    #[\Override]
    public function image_points(array $definition): array {
        $points = [];
        foreach ((new anatomy_task($definition))->structures as $structure) {
            $points[$structure->layer] ??= [];
            array_push($points[$structure->layer], ...($structure->corners ?: [$structure->centre]));
        }
        return $points;
    }

    #[\Override]
    public function solution(array $definition): array {
        $task = new anatomy_task($definition);
        return array_map(static fn(structure $structure): array => [
            'layer' => $task->layers[$structure->layer]->number,
            'label' => $structure->label,
            'corners' => $structure->corners,
            'centre' => $structure->centre,
            'radius' => $structure->radius,
        ], $task->structures);
    }
}
