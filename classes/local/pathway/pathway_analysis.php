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

namespace qtype_unibio\local\pathway;

use qtype_unibio\local\analysed_part;

/**
 * Which connections a student found, which known mistakes were made, and what else was drawn.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pathway_analysis {
    /**
     * Prepare the analysis.
     *
     * @param pathway_task $task Task.
     * @param edge[] $given Edges of the student by their pair of nodes.
     */
    public function __construct(
        /** @var pathway_task Task. */
        private readonly pathway_task $task,
        /** @var array<string, edge> Edges of the student. */
        private readonly array $given,
    ) {
    }

    /**
     * Right connections, known mistakes, then all others together.
     *
     * @return analysed_part[]
     */
    public function parts(): array {
        // What is left at the end is explained by nothing else.
        $others = array_diff_key($this->given, $this->task->edges);
        $total = array_sum($this->task->weights);
        $parts = [];
        foreach ($this->task->edges as $pair => $right) {
            $outcomes = ['right' => 1, 'kind' => 0, 'reversed' => 0, 'none' => 0];
            $part = new analysed_part($this->task->code($right), $this->task->weights[$pair] / $total, $outcomes);
            $back = (new edge($right->to, $right->from, null))->pair();
            $drawn = $this->given[$pair] ?? null;
            $parts[] = $part->found(match (true) {
                $drawn !== null => $drawn->kind === $right->kind ? 'right' : 'kind',
                isset($this->given[$back]) && !isset($this->task->edges[$back]) => 'reversed',
                default => 'none',
            });
            if ($drawn === null) {
                unset($others[$back]);
            }
        }
        foreach ($this->task->misconceptions as [$mistake]) {
            $part = new analysed_part($this->task->code($mistake), 0.0, ['mistake' => 0, 'unused' => 0]);
            $drawn = $this->given[$mistake->pair()] ?? null;
            $made = $drawn !== null && $mistake->covers($drawn);
            $parts[] = $made ? $part->found('mistake', $this->task->code($drawn)) : $part->found('unused');
            if ($made) {
                unset($others[$mistake->pair()]);
            }
        }
        $names = implode('; ', array_map($this->task->code(...), $others));
        $extra = new analysed_part('extra', 0.0, ['used' => 0, 'unused' => 0]);
        return [...$parts, $extra->found($names === '' ? 'unused' : 'used', $names)];
    }
}
