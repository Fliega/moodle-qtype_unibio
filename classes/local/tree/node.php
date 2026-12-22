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
 * A taxon or a group in a rooted tree.
 *
 * Two trees with the same groups are the same tree, whatever the order of the branches. A group therefore never has a single
 * child, and texts and keys do not depend on the order.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class node {
    /**
     * Create a node.
     *
     * @param string $label Name or number of the taxon; empty for a group.
     * @param node[] $children Children of a group; none for a taxon.
     */
    private function __construct(
        /** @var string Name or number of the taxon; empty for a group. */
        private readonly string $label,
        /** @var node[] Children of a group. */
        private readonly array $children,
    ) {
    }

    /**
     * Create a taxon.
     *
     * @param string $label Name or number.
     * @return self
     */
    public static function taxon(string $label): self {
        return new self($label, []);
    }

    /**
     * Join nodes into a group.
     *
     * @param array $children Nodes; null entries are left out.
     * @return self|null The only node if there is just one, or null if there is none.
     */
    public static function group(array $children): ?self {
        $children = array_values(array_filter($children));
        return count($children) > 1 ? new self('', $children) : $children[0] ?? null;
    }

    /**
     * Labels of all taxa under this node, sorted.
     *
     * @return string[]
     */
    public function taxa(): array {
        if (!$this->children) {
            return [$this->label];
        }
        $taxa = array_merge(...array_map(static fn(node $child): array => $child->taxa(), $this->children));
        sort($taxa, SORT_NATURAL);
        return $taxa;
    }

    /**
     * The same tree with other labels.
     *
     * @param callable $change Gets a label and returns the new one, or null to remove the taxon.
     * @return self|null Null if no taxon is left.
     */
    public function relabel(callable $change): ?self {
        if ($this->children) {
            return self::group(array_map(static fn(node $child): ?node => $child->relabel($change), $this->children));
        }
        $label = $change($this->label);
        return $label === null ? null : self::taxon($label);
    }

    /**
     * What each branch leads to: single taxa, groups and the whole tree.
     *
     * @return array<string, string[]> Labels of the taxa by {@see node::key()}; the whole tree comes first.
     */
    public function branches(): array {
        $taxa = $this->taxa();
        $branches = [self::key($taxa) => $taxa];
        foreach ($this->children as $child) {
            $branches += $child->branches();
        }
        return $branches;
    }

    /**
     * The groups inside the tree. The whole tree is left out, because every tree has it.
     *
     * @return array<string, string[]> Labels of the taxa by key.
     */
    public function groups(): array {
        return array_filter(array_slice($this->branches(), 1, null, true), static fn(array $taxa): bool => count($taxa) > 1);
    }

    /**
     * Key of a set of taxa.
     *
     * @param string[] $taxa Sorted labels. They are numbers in all trees that are compared, so the comma is safe.
     * @return string
     */
    public static function key(array $taxa): string {
        return implode(', ', $taxa);
    }

    /**
     * The tree in Newick format without the semicolon. Two equal trees give the same text.
     *
     * @return string
     */
    public function text(): string {
        if (!$this->children) {
            // Names with special characters are quoted, so a name cannot look like a group.
            $plain = !preg_match('/[()\[\]\':;,_]/', $this->label);
            return $plain ? $this->label : "'" . str_replace("'", "''", $this->label) . "'";
        }
        $children = $this->children;
        usort($children, static fn(node $a, node $b): int => strnatcmp($a->taxa()[0], $b->taxa()[0]));
        return '(' . implode(',', array_map(static fn(node $child): string => $child->text(), $children)) . ')';
    }
}
