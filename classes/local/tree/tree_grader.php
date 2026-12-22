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

namespace qtype_unibio\local\tree;

use qtype_unibio\local\part;

/**
 * Grades a tree group by group.
 *
 * Each group of the right tree and each trait is one part. Distractors are deducted on their own and taken out before groups
 * are compared, so that one of them does not spoil every group around it.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tree_grader {
    /** @var array<string, string[]> Groups of the right tree. */
    private readonly array $right;

    /** @var string[] Numbers of the taxa that belong on the tree. */
    private readonly array $taxa;

    /** @var float Weight of an average right part. */
    private readonly float $mean;

    /**
     * Prepare grading.
     *
     * @param tree_task $task Task.
     * @param tree_answer $answer Answer.
     * @param float $penalty Deducted for each wrong addition, as a share of an average right part.
     */
    public function __construct(
        /** @var tree_task Task. */
        private readonly tree_task $task,
        /** @var tree_answer Answer. */
        private readonly tree_answer $answer,
        /** @var float Deducted for each wrong addition, as a share of an average right part. */
        private readonly float $penalty,
    ) {
        $this->right = $task->tree->groups();
        $this->taxa = $task->tree->taxa();
        $count = count($this->right) + count($task->weights);
        $this->mean = (count($this->right) + array_sum($task->weights)) / $count;
    }

    /**
     * Scores of the groups, the taxa and the traits.
     *
     * @return part[]
     */
    public function parts(): array {
        return [...$this->group_parts(), ...$this->taxon_parts(), ...$this->trait_parts()];
    }

    /**
     * Scores of the groups.
     *
     * @return part[]
     */
    private function group_parts(): array {
        $tree = $this->answer->tree?->relabel(
            fn(string $number): ?string => in_array($number, $this->taxa, true) ? $number : null
        );
        $parts = [];
        $missing = $this->right;
        foreach ($tree?->groups() ?? [] as $key => $group) {
            $label = $this->task->describe($group);
            if (isset($this->right[$key])) {
                $parts[] = new part($label, 1.0, 1.0);
                unset($missing[$key]);
            } else {
                // A group that contradicts a right one already costs that one.
                $parts[] = part::extra($label, $this->contradicts($group) ? 0.0 : $this->penalty * $this->mean);
            }
        }
        if ($missing) {
            $parts[] = new part(get_string('missinggroups', 'qtype_unibio', count($missing)), 0.0, (float)count($missing));
        }
        return $parts;
    }

    /**
     * Whether a group cannot be in the same tree as one of the right groups.
     *
     * @param string[] $group Taxa of the group.
     * @return bool
     */
    private function contradicts(array $group): bool {
        foreach ($this->right as $right) {
            $common = count(array_intersect($group, $right));
            if ($common > 0 && $common < min(count($group), count($right))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Deductions for distractors on the tree and for taxa that are missing.
     *
     * @return part[]
     */
    private function taxon_parts(): array {
        $placed = $this->answer->tree?->taxa() ?? [];
        $parts = [];
        foreach (array_diff($placed, $this->taxa) as $number) {
            $parts[] = part::extra($this->task->taxa[(int)$number], $this->penalty * $this->mean);
        }
        // Without this, a taxon next to the root could be left out for free. The names would tell which ones are distractors.
        $missing = count(array_diff($this->taxa, $placed));
        if ($missing) {
            $parts[] = new part(get_string('missingtaxa', 'qtype_unibio', $missing), 0.0, $missing * $this->mean);
        }
        return $parts;
    }

    /**
     * Scores of the traits.
     *
     * @return part[]
     */
    private function trait_parts(): array {
        $branches = $this->answer->tree?->branches() ?? [];
        $missing = $this->task->weights;
        $parts = [];
        foreach ($this->answer->traits as $number => $taxa) {
            $label = $this->task->traits[$number];
            if (!isset($this->task->weights[$number])) {
                $parts[] = part::extra($label, $this->penalty * $this->mean);
                continue;
            }
            unset($missing[$number]);
            $exists = isset($branches[node::key($taxa)]);
            $right = $exists && node::key(array_intersect($taxa, $this->taxa)) === $this->task->branches[$number];
            $feedback = $exists ? '' : get_string('nobranch', 'qtype_unibio');
            $parts[] = new part($label, $right ? 1.0 : 0.0, $this->task->weights[$number], false, $feedback);
        }
        if ($missing) {
            $parts[] = new part(get_string('missingtraits', 'qtype_unibio', count($missing)), 0.0, array_sum($missing));
        }
        return $parts;
    }
}
