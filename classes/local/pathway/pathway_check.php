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

use qtype_unibio\local\anatomy\anatomy_check;
use qtype_unibio\local\image\layer_check;
use qtype_unibio\local\label;
use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a pathway.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pathway_check {
    /** @var int Width of the drawing without an image. */
    public const WIDTH = 800;

    /** @var int Height of the drawing without an image. */
    public const HEIGHT = 600;

    /** @var int Most nodes. */
    private const MAX_NODES = 30;

    /** @var int Most right edges, and most known mistakes. */
    private const MAX_EDGES = 60;

    /** @var int Longest feedback in characters. */
    private const MAX_FEEDBACK = 1000;

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        $problems = layer_check::problems($definition, 0, 1);
        if ($problems) {
            return $problems;
        }
        $entities = $definition['entities'] ?? null;
        if (!self::is_list($entities, 2, self::MAX_NODES)) {
            return [self::message('entities', ['min' => 2, 'max' => self::MAX_NODES])];
        }
        $problems = self::node_problems($entities, empty($definition['z_stack_layers']));
        return $problems ?: self::edge_problems($definition, array_column($entities, 'id'));
    }

    /**
     * Problems in the nodes.
     *
     * @param array $entities Nodes.
     * @param bool $limited Whether the nodes have to fit into the drawing without an image.
     * @return string[]
     */
    private static function node_problems(array $entities, bool $limited): array {
        $problems = [];
        $seen = [];
        foreach ($entities as $index => $entity) {
            $problem = self::node_problem($entity, $limited);
            if ($problem === null) {
                $names = ['id ' . $entity['id'], 'label ' . trim($entity['label'])];
                $problem = array_intersect($names, $seen) ? self::message('nodetwice') : null;
                array_push($seen, ...$names);
            }
            if ($problem !== null) {
                $problems[] = self::message('entity', ['number' => $index + 1, 'problem' => $problem]);
            }
        }
        return $problems;
    }

    /**
     * The first problem of a node.
     *
     * @param mixed $entity Node.
     * @param bool $limited Whether the node has to fit into the drawing without an image.
     * @return string|null
     */
    private static function node_problem(mixed $entity, bool $limited): ?string {
        if (!is_array($entity) || !label::is_valid($entity['label'] ?? null)) {
            return self::message('featurelabel', label::MAX_LENGTH);
        }
        if (!label::is_valid($entity['id'] ?? null)) {
            return self::message('nodeid', label::MAX_LENGTH);
        }
        [$x, $y] = [$entity['x'] ?? null, $entity['y'] ?? null];
        $valid = anatomy_check::is_coordinate($x) && anatomy_check::is_coordinate($y)
            && !($limited && ($x > self::WIDTH || $y > self::HEIGHT));
        return $valid ? null : self::message('nodeposition', ['width' => self::WIDTH, 'height' => self::HEIGHT]);
    }

    /**
     * Problems in the right edges and the known mistakes.
     *
     * @param array $definition Definition.
     * @param string[] $ids Ids of the nodes.
     * @return string[]
     */
    private static function edge_problems(array $definition, array $ids): array {
        $relations = $definition['relations'] ?? null;
        $mistakes = $definition['misconceptions'] ?? [];
        if (!self::is_list($relations, 1, self::MAX_EDGES) || !self::is_list($mistakes, 0, self::MAX_EDGES)) {
            return [self::message('relations', self::MAX_EDGES)];
        }
        $problems = [];
        $right = [];
        foreach ($relations as $index => $relation) {
            $problem = self::relation_problem($relation, $ids, $right);
            if ($problem !== null) {
                $problems[] = self::message('relation', ['number' => $index + 1, 'problem' => $problem]);
            } else {
                $right[] = [$relation['from'], $relation['to'], $relation['interaction']];
            }
        }
        foreach ($problems ? [] : $mistakes as $index => $mistake) {
            $problem = self::misconception_problem($mistake, $ids, $right);
            if ($problem !== null) {
                $problems[] = self::message('misconception', ['number' => $index + 1, 'problem' => $problem]);
            }
        }
        return $problems;
    }

    /**
     * The first problem of a right edge.
     *
     * @param mixed $relation Edge.
     * @param string[] $ids Ids of the nodes.
     * @param array[] $right Edges before it, with from, to and kind.
     * @return string|null
     */
    private static function relation_problem(mixed $relation, array $ids, array $right): ?string {
        if (!self::connects($relation, $ids)) {
            return self::message('relationnodes');
        }
        if (!edge::is_kind($relation['interaction'] ?? null)) {
            return self::message('interaction');
        }
        foreach ($right as [$from, $to]) {
            if ($from === $relation['from'] && $to === $relation['to']) {
                return self::message('relationtwice');
            }
        }
        return part::is_weight($relation['weight'] ?? 1) ? null : self::message('weight');
    }

    /**
     * The first problem of a known mistake.
     *
     * @param mixed $mistake Edge with feedback.
     * @param string[] $ids Ids of the nodes.
     * @param array[] $right Right edges, with from, to and kind.
     * @return string|null
     */
    private static function misconception_problem(mixed $mistake, array $ids, array $right): ?string {
        if (!self::connects($mistake, $ids)) {
            return self::message('relationnodes');
        }
        $kind = $mistake['interaction'] ?? null;
        if ($kind !== null && !edge::is_kind($kind)) {
            return self::message('interaction');
        }
        if (in_array([$mistake['from'], $mistake['to'], $kind], $right, true)) {
            return self::message('misconceptionright');
        }
        $feedback = $mistake['feedback'] ?? null;
        $valid = is_string($feedback) && trim($feedback) !== '' && \core_text::strlen($feedback) <= self::MAX_FEEDBACK;
        return $valid ? null : self::message('misconceptionfeedback', self::MAX_FEEDBACK);
    }

    /**
     * Whether an entry names two different nodes.
     *
     * @param mixed $edge Entry.
     * @param string[] $ids Ids of the nodes.
     * @return bool
     */
    private static function connects(mixed $edge, array $ids): bool {
        return is_array($edge) && in_array($edge['from'] ?? null, $ids, true) && in_array($edge['to'] ?? null, $ids, true)
            && $edge['from'] !== $edge['to'];
    }

    /**
     * Whether a value is a list of the right length.
     *
     * @param mixed $value Value.
     * @param int $min Fewest entries.
     * @param int $max Most entries.
     * @return bool
     */
    private static function is_list(mixed $value, int $min, int $max): bool {
        return is_array($value) && array_is_list($value) && count($value) >= $min && count($value) <= $max;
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
