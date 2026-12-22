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

/**
 * A circular DNA molecule with regions to label.
 *
 * Regions are numbered by position, so neither their order in the definition nor their ids say anything about the labels.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plasmid_map {
    /** @var string Name of the plasmid, or an empty string. */
    public readonly string $name;

    /** @var int Length in base pairs. */
    public readonly int $length;

    /** @var array<string, region> Regions by id, in the order of their positions. */
    public readonly array $regions;

    /** @var string[] Labels to choose from, in alphabetical order. */
    public readonly array $labels;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $this->name = trim($definition['name'] ?? '');
        $this->length = $definition['length_bp'];
        $features = $definition['features'];
        usort($features, static fn(array $a, array $b): int => self::position($a) <=> self::position($b));
        $regions = [];
        $labels = array_map('trim', $definition['distractor_labels'] ?? []);
        foreach ($features as $index => $feature) {
            $region = new region($feature, $index + 1);
            $regions[$region->id] = $region;
            if (!$region->given) {
                $labels[] = $region->label;
            }
        }
        $labels = array_values(array_unique($labels));
        sort($labels, SORT_STRING);
        $this->regions = $regions;
        $this->labels = $labels;
    }

    /**
     * Regions the student labels.
     *
     * @return array<string, region>
     */
    public function open_regions(): array {
        return array_filter($this->regions, static fn(region $region): bool => !$region->given);
    }

    /**
     * What a feature is sorted by. No two features of a map have the same position.
     *
     * @param array $feature Feature of the definition.
     * @return int[] First and last base pair; 0 as the last one of a site.
     */
    public static function position(array $feature): array {
        return [$feature['start_bp'], $feature['end_bp'] ?? 0];
    }
}
