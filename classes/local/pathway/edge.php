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

/**
 * A connection between two nodes of a pathway, written as "1 -> 3" (activates) or "1 -| 3" (inhibits).
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class edge {
    /** @var string The first node promotes the second one. */
    public const ACTIVATES = 'activates';

    /** @var string The first node suppresses the second one. */
    public const INHIBITS = 'inhibits';

    /** @var array<string, string> Kinds by the sign used in answers. */
    private const SIGNS = ['->' => self::ACTIVATES, '→' => self::ACTIVATES, '-|' => self::INHIBITS, '⊣' => self::INHIBITS];

    /**
     * Create an edge.
     *
     * @param int $from Number of the first node.
     * @param int $to Number of the second node.
     * @param string|null $kind One of the constants, or null for any kind.
     */
    public function __construct(
        /** @var int Number of the first node. */
        public readonly int $from,
        /** @var int Number of the second node. */
        public readonly int $to,
        /** @var string|null Kind, or null for any kind. */
        public readonly ?string $kind,
    ) {
    }

    /**
     * Whether a value is a kind of edge.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_kind(mixed $value): bool {
        return in_array($value, [self::ACTIVATES, self::INHIBITS], true);
    }

    /**
     * Read the edges of an answer.
     *
     * @param string $text Edges, separated by line breaks, commas or semicolons. Anything else is left out.
     * @param int $nodes Number of nodes.
     * @return array<string, edge> Edges by their pair of nodes, in the order of the numbers. The last one of a pair counts.
     */
    public static function read_all(string $text, int $nodes): array {
        $edges = [];
        foreach (preg_split('/[\r\n,;]+/', $text) as $line) {
            if (!preg_match('/^\s*(\d{1,3})\s*(->|→|-\||⊣)\s*(\d{1,3})\s*$/D', $line, $found)) {
                continue;
            }
            $edge = new self((int)$found[1], (int)$found[3], self::SIGNS[$found[2]]);
            if (min($edge->from, $edge->to) >= 1 && max($edge->from, $edge->to) <= $nodes && $edge->from !== $edge->to) {
                $edges[$edge->pair()] = $edge;
            }
        }
        uasort($edges, static fn(edge $a, edge $b): int => [$a->from, $a->to] <=> [$b->from, $b->to]);
        return $edges;
    }

    /**
     * The two nodes of the edge.
     *
     * @return string
     */
    public function pair(): string {
        return $this->from . '>' . $this->to;
    }

    /**
     * Whether another edge is the same one. Without a kind, this edge stands for both kinds.
     *
     * @param self $edge Edge of a student.
     * @return bool
     */
    public function covers(self $edge): bool {
        return $this->pair() === $edge->pair() && in_array($this->kind, [null, $edge->kind], true);
    }

    /**
     * Sign of the kind.
     *
     * @return string Both signs if the edge has no kind.
     */
    public function sign(): string {
        return array_search($this->kind, self::SIGNS, true) ?: '-> / -|';
    }

    /**
     * The edge as it is stored in answers.
     *
     * @return string
     */
    public function text(): string {
        return $this->from . ' ' . $this->sign() . ' ' . $this->to;
    }
}
