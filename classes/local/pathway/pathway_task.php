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
 * Nodes to connect, with the right edges and known mistakes.
 *
 * Nodes are numbered in alphabetical order, so that neither ids nor order hint at the pathway.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pathway_task {
    /** @var array[] Nodes with label, x and y, by number from 1 on. */
    public readonly array $nodes;

    /** @var array<string, edge> Right edges by their pair of nodes. */
    public readonly array $edges;

    /** @var array<string, float> Weights of the right edges, by the same keys. */
    public readonly array $weights;

    /** @var array[] Known mistakes: pairs of an edge and the feedback on it. */
    public readonly array $misconceptions;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $entities = $definition['entities'];
        usort($entities, static fn(array $a, array $b): int => strcmp(trim($a['label']), trim($b['label'])));
        $nodes = [];
        $numbers = [];
        foreach ($entities as $index => $entity) {
            $nodes[$index + 1] = ['label' => trim($entity['label']), 'x' => $entity['x'], 'y' => $entity['y']];
            $numbers[$entity['id']] = $index + 1;
        }
        $edges = [];
        $weights = [];
        foreach ($definition['relations'] as $relation) {
            $edge = new edge($numbers[$relation['from']], $numbers[$relation['to']], $relation['interaction']);
            $edges[$edge->pair()] = $edge;
            $weights[$edge->pair()] = (float)($relation['weight'] ?? 1);
        }
        $misconceptions = [];
        foreach ($definition['misconceptions'] ?? [] as $data) {
            $edge = new edge($numbers[$data['from']], $numbers[$data['to']], $data['interaction'] ?? null);
            $misconceptions[] = [$edge, trim($data['feedback'])];
        }
        $this->nodes = $nodes;
        $this->edges = $edges;
        $this->weights = $weights;
        $this->misconceptions = $misconceptions;
    }

    /**
     * Feedback on a wrong edge.
     *
     * @param edge $edge Edge of a student.
     * @return string Empty if it is no known mistake.
     */
    public function feedback(edge $edge): string {
        foreach ($this->misconceptions as [$mistake, $feedback]) {
            if ($mistake->covers($edge)) {
                return $feedback;
            }
        }
        return '';
    }

    /**
     * An edge with signs instead of words, for statistics.
     *
     * @param edge $edge Edge.
     * @return string
     */
    public function code(edge $edge): string {
        return $this->nodes[$edge->from]['label'] . ' ' . $edge->sign() . ' ' . $this->nodes[$edge->to]['label'];
    }

    /**
     * An edge in the language of the user.
     *
     * @param edge $edge Edge.
     * @return string
     */
    public function describe(edge $edge): string {
        $a = ['from' => $this->nodes[$edge->from]['label'], 'to' => $this->nodes[$edge->to]['label']];
        return get_string('edge:' . $edge->kind, 'qtype_unibio', $a);
    }
}
