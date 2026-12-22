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

use qtype_unibio\local\label;
use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a tree.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tree_check {
    /** @var int Fewest taxa on the tree. With two, there is only one tree. */
    private const MIN_TAXA = 3;

    /** @var int Most taxa on the tree. */
    private const MAX_TAXA = 30;

    /** @var int Most entries in the pool, which can repeat the taxa of the tree. */
    private const MAX_POOL = 50;

    /** @var int Most traits, and most wrong ones. */
    private const MAX_TRAITS = 20;

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        $tree = tree_task::read_tree($definition);
        if ($tree === null) {
            return [self::message(isset($definition['newick_source']) ? 'newick' : 'expectedtree')];
        }
        $problems = array_filter([self::tree_problem($definition, $tree), self::list_problem($definition)]);
        return array_values($problems) ?: self::trait_problems($definition, $tree);
    }

    /**
     * The first problem of the tree.
     *
     * @param array $definition Definition.
     * @param node $tree Tree with names.
     * @return string|null
     */
    private static function tree_problem(array $definition, node $tree): ?string {
        $taxa = $tree->taxa();
        $count = count($taxa);
        if (!label::is_list($taxa, self::MAX_TAXA) || $count < self::MIN_TAXA || count(array_unique($taxa)) < $count) {
            return self::message('taxa', ['min' => self::MIN_TAXA, 'max' => self::MAX_TAXA, 'length' => label::MAX_LENGTH]);
        }
        if (!$tree->groups()) {
            return self::message('treeflat');
        }
        $other = $definition['expected_tree'] ?? null;
        if ($other !== null && tree_task::read_tree(['expected_tree' => $other])?->text() !== $tree->text()) {
            return self::message('treesdiffer', $tree->text());
        }
        return ($definition['allow_clade_rotation'] ?? true) === true ? null : self::message('rotation');
    }

    /**
     * The first problem of the lists of distractors.
     *
     * @param array $definition Definition.
     * @return string|null
     */
    private static function list_problem(array $definition): ?string {
        $a = ['length' => label::MAX_LENGTH];
        $pool = $definition['taxa_pool'] ?? [];
        // An underscore alone is a valid text but an empty name.
        if (!label::is_list($pool, self::MAX_POOL) || in_array('', array_map(tree_task::name(...), $pool), true)) {
            return self::message('taxapool', $a + ['count' => self::MAX_POOL]);
        }
        return label::is_list($definition['distractor_labels'] ?? [], self::MAX_TRAITS)
            ? null
            : self::message('distractorlabels', $a + ['count' => self::MAX_TRAITS]);
    }

    /**
     * Problems in the traits.
     *
     * @param array $definition Definition.
     * @param node $tree Tree with names.
     * @return string[]
     */
    private static function trait_problems(array $definition, node $tree): array {
        $traits = $definition['synapomorphies'] ?? [];
        if (!is_array($traits) || !array_is_list($traits) || count($traits) > self::MAX_TRAITS) {
            return [self::message('synapomorphies', self::MAX_TRAITS)];
        }
        $branches = array_values($tree->branches());
        $seen = array_map(trim(...), $definition['distractor_labels'] ?? []);
        $problems = [];
        foreach ($traits as $index => $data) {
            $problem = self::trait_problem($data, $branches, $seen);
            if ($problem === null) {
                $seen[] = trim($data['trait']);
            } else {
                $problems[] = self::message('synapomorphy', ['number' => $index + 1, 'problem' => $problem]);
            }
        }
        return $problems;
    }

    /**
     * The first problem of a trait.
     *
     * @param mixed $data Trait.
     * @param array[] $branches Names of the taxa behind each branch.
     * @param string[] $seen Traits before it and the distractors.
     * @return string|null
     */
    private static function trait_problem(mixed $data, array $branches, array $seen): ?string {
        if (!is_array($data) || !label::is_valid($data['trait'] ?? null)) {
            return self::message('trait', label::MAX_LENGTH);
        }
        if (in_array(trim($data['trait']), $seen, true)) {
            return self::message('traittwice');
        }
        $clade = $data['branch_clade'] ?? null;
        $clade = label::is_list($clade, self::MAX_TAXA) ? array_map(tree_task::name(...), $clade) : [];
        sort($clade, SORT_NATURAL);
        if (!in_array($clade, $branches, true)) {
            return self::message('branchclade');
        }
        return part::is_weight($data['weight'] ?? 1) ? null : self::message('weight');
    }

    /**
     * An error message.
     *
     * @param string $name Part of the string name.
     * @param mixed $a Data for the string.
     * @return string
     */
    private static function message(string $name, mixed $a = null): string {
        return get_string('error:' . $name, 'qtype_unibio', $a);
    }
}
