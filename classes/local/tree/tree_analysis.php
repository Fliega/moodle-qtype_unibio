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

use qtype_unibio\local\analysed_part;

/**
 * Which groups and traits a student found, and what else is on the tree.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tree_analysis {
    /** @var string[] Numbers of the taxa that belong on the tree. */
    private readonly array $taxa;

    /**
     * Prepare the analysis.
     *
     * @param tree_task $task Task.
     * @param tree_answer $answer Answer.
     */
    public function __construct(
        /** @var tree_task Task. */
        private readonly tree_task $task,
        /** @var tree_answer Answer. */
        private readonly tree_answer $answer,
    ) {
        $this->taxa = $task->tree->taxa();
    }

    /**
     * Groups, wrong groups together, wrong taxa, then traits.
     *
     * @return analysed_part[]
     */
    public function parts(): array {
        return [...$this->groups(), ...$this->wrong_taxa(), ...$this->traits()];
    }

    /**
     * Right groups, then all others together.
     *
     * @return analysed_part[]
     */
    private function groups(): array {
        $right = $this->task->tree->groups();
        $given = $this->answer->tree?->relabel(
            fn(string $number): ?string => in_array($number, $this->taxa, true) ? $number : null
        )?->groups() ?? [];
        $parts = [];
        foreach ($right as $key => $group) {
            $part = new analysed_part('(' . $this->task->names($group) . ')', 1 / $this->total(), ['right' => 1, 'none' => 0]);
            $parts[] = $part->found(isset($given[$key]) ? 'right' : 'none');
        }
        $names = array_map(fn(array $group): string => '(' . $this->task->names($group) . ')', array_diff_key($given, $right));
        $extra = new analysed_part('extra', 0.0, ['used' => 0, 'unused' => 0]);
        return [...$parts, $extra->found($names ? 'used' : 'unused', implode('; ', $names))];
    }

    /**
     * Taxa that do not belong on the tree.
     *
     * @return analysed_part[]
     */
    private function wrong_taxa(): array {
        $placed = $this->answer->tree?->taxa() ?? [];
        $parts = [];
        foreach ($this->task->taxa as $number => $name) {
            if (!in_array((string)$number, $this->taxa, true)) {
                $part = new analysed_part($name, 0.0, ['used' => 0, 'unused' => 0]);
                $parts[] = $part->found(in_array((string)$number, $placed, true) ? 'used' : 'unused');
            }
        }
        return $parts;
    }

    /**
     * Traits, with those that belong nowhere.
     *
     * @return analysed_part[]
     */
    private function traits(): array {
        $branches = $this->answer->tree?->branches() ?? [];
        $parts = [];
        foreach ($this->task->traits as $number => $trait) {
            $belongs = isset($this->task->weights[$number]);
            $taxa = $this->answer->traits[$number] ?? null;
            $outcomes = $belongs ? ['right' => 1, 'wrong' => 0, 'none' => 0] : ['used' => 0, 'unused' => 0];
            $part = new analysed_part($trait, ($this->task->weights[$number] ?? 0.0) / $this->total(), $outcomes);
            if ($taxa === null) {
                $parts[] = $part->found($belongs ? 'none' : 'unused');
                continue;
            }
            $right = $belongs && isset($branches[node::key($taxa)])
                && node::key(array_intersect($taxa, $this->taxa)) === $this->task->branches[$number];
            $parts[] = $part->found($belongs ? ($right ? 'right' : 'wrong') : 'used', $this->task->names($taxa));
        }
        return $parts;
    }

    /**
     * Weight of all groups and traits.
     *
     * @return float
     */
    private function total(): float {
        return count($this->task->tree->groups()) + array_sum($this->task->weights);
    }
}
