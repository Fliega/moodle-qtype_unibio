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

namespace qtype_unibio\local\plasmid;

use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a plasmid map.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plasmid_check {
    /** @var int Shortest plasmid in base pairs. */
    private const MIN_LENGTH = 100;

    /** @var int Longest plasmid in base pairs. */
    private const MAX_LENGTH = 1000000;

    /** @var int Most features, and most distractors. More labels do not fit next to the map. */
    private const MAX_FEATURES = 20;

    /** @var int Longest label in characters. */
    private const MAX_LABEL = 60;

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        $length = $definition['length_bp'] ?? null;
        if (!is_int($length) || $length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            return [self::message('length', ['min' => self::MIN_LENGTH, 'max' => self::MAX_LENGTH])];
        }
        $features = $definition['features'] ?? null;
        if (!is_array($features) || !array_is_list($features) || !$features || count($features) > self::MAX_FEATURES) {
            return [self::message('features', self::MAX_FEATURES)];
        }
        return [...self::text_problems($definition), ...self::feature_problems($features, $length)];
    }

    /**
     * Problems in the name and the distractors.
     *
     * @param array $definition Definition.
     * @return string[]
     */
    private static function text_problems(array $definition): array {
        $problems = [];
        if (isset($definition['name']) && !self::is_label($definition['name'])) {
            $problems[] = self::message('name', self::MAX_LABEL);
        }
        $distractors = $definition['distractor_labels'] ?? [];
        $valid = is_array($distractors) && array_is_list($distractors) && count($distractors) <= self::MAX_FEATURES
            && count(array_filter($distractors, self::is_label(...))) === count($distractors);
        if (!$valid) {
            $problems[] = self::message('distractorlabels', ['count' => self::MAX_FEATURES, 'length' => self::MAX_LABEL]);
        }
        return $problems;
    }

    /**
     * Problems in the features.
     *
     * @param array $features Features.
     * @param int $length Length of the plasmid.
     * @return string[]
     */
    private static function feature_problems(array $features, int $length): array {
        $problems = [];
        $positions = [];
        $open = 0;
        foreach ($features as $index => $feature) {
            $problem = self::feature_problem($feature, $length);
            if ($problem === null) {
                $position = plasmid_map::position($feature);
                $problem = in_array($position, $positions, true) ? self::message('featuretwice') : null;
                $positions[] = $position;
                $open += ($feature['given'] ?? false) ? 0 : 1;
            }
            if ($problem !== null) {
                $problems[] = self::message('feature', ['number' => $index + 1, 'problem' => $problem]);
            }
        }
        return $problems || $open ? $problems : [self::message('allgiven')];
    }

    /**
     * The first problem of a feature.
     *
     * @param mixed $feature Feature.
     * @param int $length Length of the plasmid.
     * @return string|null
     */
    private static function feature_problem(mixed $feature, int $length): ?string {
        if (!is_array($feature) || !self::is_label($feature['label'] ?? null)) {
            return self::message('featurelabel', self::MAX_LABEL);
        }
        $end = $feature['end_bp'] ?? null;
        if (!self::is_position($feature['start_bp'] ?? null, $length) || !($end === null || self::is_position($end, $length))) {
            return self::message('featureposition', $length);
        }
        if (isset($feature['direction']) && ($end === null || !self::is_direction($feature['direction']))) {
            return self::message('direction');
        }
        if (!is_bool($feature['given'] ?? false)) {
            return self::message('given');
        }
        return part::is_weight($feature['weight'] ?? 1) ? null : self::message('weight');
    }

    /**
     * Whether a value is a text that fits next to the map.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_label(mixed $value): bool {
        return is_string($value) && trim($value) !== '' && \core_text::strlen($value) <= self::MAX_LABEL;
    }

    /**
     * Whether a value is a base pair of the plasmid.
     *
     * @param mixed $value Value.
     * @param int $length Length of the plasmid.
     * @return bool
     */
    private static function is_position(mixed $value, int $length): bool {
        return is_int($value) && $value >= 1 && $value <= $length;
    }

    /**
     * Whether a value is a direction.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_direction(mixed $value): bool {
        return in_array($value, [region::CLOCKWISE, region::COUNTERCLOCKWISE], true);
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
