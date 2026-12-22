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

/**
 * The tree of a student with the traits on it.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tree_answer {
    /** @var node|null Tree with the numbers of the taxa, or null if there is none. */
    public readonly ?node $tree;

    /** @var array<int, string[]> Taxa behind the branch of each trait, by the number of the trait. */
    public readonly array $traits;

    /**
     * Read an answer.
     *
     * @param tree_task $task Task.
     * @param array $fields Texts from the browser: the tree as "newick" and the traits as "t1", "t2" and so on.
     */
    public function __construct(tree_task $task, array $fields) {
        $text = $fields['newick'] ?? '';
        $this->tree = is_string($text) ? newick::read_numbers($text, count($task->taxa)) : null;
        $traits = [];
        foreach (array_keys($task->traits) as $number) {
            $text = $fields['t' . $number] ?? '';
            preg_match_all('/\d+/', is_string($text) ? $text : '', $found);
            $taxa = array_intersect(array_keys($task->taxa), array_map(intval(...), $found[0]));
            if ($taxa) {
                $traits[$number] = array_map(strval(...), array_values($taxa));
            }
        }
        $this->traits = $traits;
    }

    /**
     * The answer in its standard form.
     *
     * @return string[] Same fields as in the constructor, without empty ones.
     */
    public function fields(): array {
        $fields = $this->tree ? ['newick' => $this->tree->text()] : [];
        foreach ($this->traits as $number => $taxa) {
            $fields['t' . $number] = node::key($taxa);
        }
        return $fields;
    }
}
