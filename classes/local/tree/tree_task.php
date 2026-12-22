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
 * Taxa and traits to arrange, with the right tree.
 *
 * Taxa and traits are numbered in alphabetical order, so that the order does not hint at the tree.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tree_task {
    /** @var array<int, string> Names of all taxa by number from 1 on, with the distractors. */
    public readonly array $taxa;

    /** @var array<int, string> All traits by number from 1 on, with the distractors. */
    public readonly array $traits;

    /** @var node Right tree with the numbers of the taxa. */
    public readonly node $tree;

    /** @var array<int, string> Right branches as keys of {@see node::branches()}, by the number of the trait. */
    public readonly array $branches;

    /** @var array<int, float> Weights of the traits that belong on the tree, by number. */
    public readonly array $weights;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $tree = self::read_tree($definition);
        $this->taxa = self::number([...$tree->taxa(), ...array_map(self::name(...), $definition['taxa_pool'] ?? [])]);
        $numbers = array_map(strval(...), array_flip($this->taxa));
        $this->tree = $tree->relabel(static fn(string $name): string => $numbers[$name]);

        $right = $definition['synapomorphies'] ?? [];
        $traits = array_map(trim(...), array_column($right, 'trait'));
        $this->traits = self::number([...$traits, ...array_map(trim(...), $definition['distractor_labels'] ?? [])]);
        $branches = [];
        $weights = [];
        foreach ($right as $index => $data) {
            $trait = array_search($traits[$index], $this->traits, true);
            $clade = array_map(static fn(string $name): string => $numbers[self::name($name)], $data['branch_clade']);
            sort($clade, SORT_NATURAL);
            $branches[$trait] = node::key($clade);
            $weights[$trait] = (float)($data['weight'] ?? 1);
        }
        $this->branches = $branches;
        $this->weights = $weights;
    }

    /**
     * Read the right tree with names.
     *
     * @param array $definition Definition with "newick_source" or "expected_tree".
     * @return node|null Null if it is not a tree.
     */
    public static function read_tree(array $definition): ?node {
        $source = $definition['newick_source'] ?? null;
        $tree = $source === null
            ? newick::read_nested($definition['expected_tree'] ?? null)
            : (is_string($source) ? newick::read($source) : null);
        return $tree?->relabel(self::name(...));
    }

    /**
     * Name of a taxon as students see it. Newick files have underscores instead of spaces.
     *
     * @param string $name Name in the definition.
     * @return string
     */
    public static function name(string $name): string {
        return trim(str_replace('_', ' ', $name));
    }

    /**
     * Names of a set of taxa.
     *
     * @param string[] $numbers Numbers.
     * @return string
     */
    public function names(array $numbers): string {
        return implode(', ', array_map(fn(string $number): string => $this->taxa[(int)$number], $numbers));
    }

    /**
     * A branch in the language of the user.
     *
     * @param string[] $numbers Numbers of the taxa it leads to.
     * @return string
     */
    public function describe(array $numbers): string {
        $names = $this->names($numbers);
        return count($numbers) > 1 ? get_string('taxongroup', 'qtype_unibio', $names) : $names;
    }

    /**
     * Number texts in alphabetical order from 1 on.
     *
     * @param string[] $texts Texts; repeated ones count once.
     * @return array<int, string>
     */
    private static function number(array $texts): array {
        $texts = array_unique($texts);
        sort($texts, SORT_STRING);
        return $texts ? array_combine(range(1, count($texts)), $texts) : [];
    }
}
