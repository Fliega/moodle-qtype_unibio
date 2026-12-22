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
use qtype_unibio\local\tree\tree_analysis;
use qtype_unibio\local\tree\tree_answer;
use qtype_unibio\local\tree\tree_check;
use qtype_unibio\local\tree\tree_grader;
use qtype_unibio\local\tree\tree_task;

/**
 * Trees: students build a cladogram and put traits on its branches.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tree_mode implements mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return tree_check::problems($definition);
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
        $task = new tree_task($definition);
        return [
            'mode' => 'tree',
            'taxa' => array_values($task->taxa),
            'traits' => array_values($task->traits),
            'taxoncount' => count($task->tree->taxa()),
            'traitcount' => count($task->weights),
        ];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $fields = is_array($answer['tree'] ?? null) ? $answer['tree'] : [];
        $clean = (new tree_answer(new tree_task($definition), $fields))->fields();
        return $clean ? ['tree' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        $task = new tree_task($definition);
        $given = new tree_answer($task, $answer['tree'] ?? []);
        // Every right tree has a group, so taxa side by side are not an answer yet.
        return $given->tree !== null && $given->tree->groups()
            && count($given->tree->taxa()) >= count($task->tree->taxa())
            && count($given->traits) >= count($task->weights);
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $task = new tree_task($definition);
        $fields = ['newick' => $task->tree->text()];
        foreach ($task->branches as $number => $branch) {
            $fields['t' . $number] = $branch;
        }
        return $this->clean_answer($definition, ['tree' => $fields]);
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        $task = new tree_task($definition);
        return (new tree_grader($task, new tree_answer($task, $answer['tree'] ?? []), $penalty))->parts();
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $task = new tree_task($definition);
        return (new tree_analysis($task, new tree_answer($task, $answer['tree'] ?? [])))->parts();
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $task = new tree_task($definition);
        $given = new tree_answer($task, $answer['tree'] ?? []);
        $texts = array_filter([$given->tree?->relabel(static fn(string $number): string => $task->taxa[(int)$number])->text()]);
        foreach ($given->traits as $number => $taxa) {
            $a = ['trait' => $task->traits[$number], 'branch' => $task->describe($taxa)];
            $texts[] = get_string('traitplaced', 'qtype_unibio', $a);
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        $task = new tree_task($definition);
        return implode('; ', array_filter([implode(', ', $task->taxa), implode(', ', $task->traits)]));
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $view = $this->student_view($definition);
        $traits = [];
        foreach ($view['traits'] as $index => $name) {
            $id = 't' . ($index + 1);
            $traits[] = ['id' => $id, 'name' => $name, 'value' => $answer['tree'][$id] ?? ''];
        }
        $taxacount = ['count' => $view['taxoncount'], 'all' => count($view['taxa'])];
        $traitcount = ['count' => $view['traitcount'], 'all' => count($traits)];
        return [
            'view' => $view,
            'stagelabel' => get_string('treestage', 'qtype_unibio'),
            'stagehelp' => get_string($traits ? 'stagehelp:treetraits' : 'stagehelp:tree', 'qtype_unibio'),
            'taxa' => array_map(static fn(string $name): array => ['name' => $name], $view['taxa']),
            'taxontask' => get_string('taxatoplace', 'qtype_unibio', $taxacount),
            'value' => $answer['tree']['newick'] ?? '',
            'hastraits' => (bool)$traits,
            'traits' => $traits,
            'traittask' => get_string('traitstoplace', 'qtype_unibio', $traitcount),
        ];
    }
}
