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
use qtype_unibio\local\image\layer;
use qtype_unibio\local\part;
use qtype_unibio\local\pathway\edge;
use qtype_unibio\local\pathway\pathway_analysis;
use qtype_unibio\local\pathway\pathway_check;
use qtype_unibio\local\pathway\pathway_task;

/**
 * Pathways: students connect nodes with activating and inhibiting edges.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pathway_mode implements image_mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return pathway_check::problems($definition);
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
        $layers = [];
        foreach (layer::all($definition) as $layer) {
            $layers[] = ['number' => $layer->number, 'name' => $layer->name, 'alt' => $layer->alt];
        }
        return [
            'mode' => 'pathway',
            'layers' => $layers,
            'width' => pathway_check::WIDTH,
            'height' => pathway_check::HEIGHT,
            'nodes' => array_values((new pathway_task($definition))->nodes),
        ];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $text = is_array($answer['edges'] ?? null) ? $answer['edges']['list'] ?? '' : '';
        $edges = is_string($text) ? edge::read_all($text, count($definition['entities'])) : [];
        $lines = array_map(static fn(edge $edge): string => $edge->text(), $edges);
        return $lines ? ['edges' => ['list' => implode("\n", $lines)]] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        // The number of missing edges is part of the answer, so one edge is enough.
        return (bool)$answer;
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $lines = array_map(static fn(edge $edge): string => $edge->text(), (new pathway_task($definition))->edges);
        return $this->clean_answer($definition, ['edges' => ['list' => implode("\n", $lines)]]);
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        $task = new pathway_task($definition);
        $deduction = $penalty * array_sum($task->weights) / count($task->weights);
        $missing = $task->weights;
        $parts = [];
        foreach (self::edges($task, $answer) as $pair => $edge) {
            $right = $task->edges[$pair] ?? null;
            $feedback = $right?->kind === $edge->kind ? '' : $task->feedback($edge);
            $parts[] = $right === null
                ? part::extra($task->describe($edge), $deduction, $feedback)
                : new part(
                    $task->describe($edge),
                    $right->kind === $edge->kind ? 1.0 : 0.0,
                    $task->weights[$pair],
                    false,
                    $feedback
                );
            unset($missing[$pair]);
        }
        // The missing edges themselves are the right answer, which the review may not show yet.
        if ($missing) {
            $parts[] = new part(get_string('missingedges', 'qtype_unibio', count($missing)), 0.0, array_sum($missing));
        }
        return $parts;
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $task = new pathway_task($definition);
        return (new pathway_analysis($task, self::edges($task, $answer)))->parts();
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $task = new pathway_task($definition);
        return implode('; ', array_map($task->describe(...), self::edges($task, $answer)));
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        return implode(', ', array_column((new pathway_task($definition))->nodes, 'label'));
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $view = $this->student_view($definition);
        return [
            'view' => $view,
            'stagelabel' => get_string('pathwaystage', 'qtype_unibio'),
            'stagehelp' => get_string('stagehelp:pathway', 'qtype_unibio'),
            'nodes' => $view['nodes'],
            'value' => $answer['edges']['list'] ?? '',
        ];
    }

    #[\Override]
    public function layers(array $definition, ?array $answer = null): array {
        return layer::all($definition);
    }

    #[\Override]
    public function image_points(array $definition): array {
        $points = array_map(static fn(array $node): array => [$node['x'], $node['y']], $definition['entities']);
        return array_map(static fn(): array => $points, layer::all($definition));
    }

    #[\Override]
    public function solution(array $definition): array {
        return [];
    }

    /**
     * The edges of a clean answer.
     *
     * @param pathway_task $task Task.
     * @param array $answer Clean answer.
     * @return array<string, edge>
     */
    private static function edges(pathway_task $task, array $answer): array {
        return edge::read_all($answer['edges']['list'] ?? '', count($task->nodes));
    }
}
