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

namespace qtype_unibio\local\anatomy;

use qtype_unibio\local\image\image_files;
use qtype_unibio\local\image\layer_check;
use qtype_unibio\local\label;
use qtype_unibio\local\part;

/**
 * Finds problems in the definition of an anatomy task.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class anatomy_check {
    /** @var int Most structures. */
    private const MAX_STRUCTURES = 40;

    /** @var int Most distractors. */
    private const MAX_DISTRACTORS = 20;

    /** @var int Most corners of a polygon. */
    private const MAX_CORNERS = 200;

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        $problems = layer_check::problems($definition, 1, image_files::MAX_FILES);
        if ($problems) {
            return $problems;
        }
        $entities = $definition['entities'] ?? null;
        if (!is_array($entities) || !array_is_list($entities) || !$entities || count($entities) > self::MAX_STRUCTURES) {
            return [self::message('entities', ['min' => 1, 'max' => self::MAX_STRUCTURES])];
        }
        if (!label::is_list($definition['distractor_labels'] ?? [], self::MAX_DISTRACTORS)) {
            $problems[] = self::message(
                'distractorlabels',
                ['count' => self::MAX_DISTRACTORS, 'length' => label::MAX_LENGTH]
            );
        }
        $layers = array_column($definition['z_stack_layers'], 'layer_id');
        foreach ($entities as $index => $entity) {
            $problem = self::entity_problem($entity, $layers);
            if ($problem !== null) {
                $problems[] = self::message('entity', ['number' => $index + 1, 'problem' => $problem]);
            }
        }
        return $problems ?: self::hidden_structures(new anatomy_task($definition));
    }

    /**
     * The first problem of an entity.
     *
     * @param mixed $entity Entity.
     * @param string[] $layers Ids of the layers.
     * @return string|null
     */
    private static function entity_problem(mixed $entity, array $layers): ?string {
        if (!is_array($entity) || !label::is_valid($entity['label'] ?? null)) {
            return self::message('featurelabel', label::MAX_LENGTH);
        }
        $layer = $entity['z_layer'] ?? (count($layers) === 1 ? $layers[0] : null);
        if (!in_array($layer, $layers, true)) {
            return self::message('entitylayer');
        }
        if (!(isset($entity['coords']) ? self::is_polygon($entity['coords']) : self::is_circle($entity))) {
            return self::message('entityshape', self::MAX_CORNERS);
        }
        return part::is_weight($entity['weight'] ?? 1) ? null : self::message('weight');
    }

    /**
     * Whether a value is a list of corners.
     *
     * @param mixed $corners Value.
     * @return bool
     */
    private static function is_polygon(mixed $corners): bool {
        if (!is_array($corners) || !array_is_list($corners) || count($corners) < 3 || count($corners) > self::MAX_CORNERS) {
            return false;
        }
        foreach ($corners as $corner) {
            $valid = is_array($corner) && array_is_list($corner) && count($corner) === 2
                && self::is_coordinate($corner[0]) && self::is_coordinate($corner[1]);
            if (!$valid) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether an entity is a point with a tolerance.
     *
     * @param array $entity Entity.
     * @return bool
     */
    private static function is_circle(array $entity): bool {
        $tolerance = $entity['tolerance'] ?? null;
        return self::is_coordinate($entity['x'] ?? null) && self::is_coordinate($entity['y'] ?? null)
            && self::is_coordinate($tolerance) && $tolerance >= 1;
    }

    /**
     * Whether a value is a position on an image.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_coordinate(mixed $value): bool {
        return (is_int($value) || is_float($value)) && $value >= 0 && $value <= image_files::MAX_SIDE;
    }

    /**
     * Labels no student could place.
     *
     * @param anatomy_task $task Task.
     * @return string[]
     */
    private static function hidden_structures(anatomy_task $task): array {
        $problems = [];
        foreach (array_keys($task->weights) as $label) {
            if ($task->right_position((string)$label) === null) {
                $problems[] = self::message('entityhidden', $label);
            }
        }
        return $problems;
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
