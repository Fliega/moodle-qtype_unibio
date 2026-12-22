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

namespace qtype_unibio\local\gel;

/**
 * One lane of a gel.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lane {
    /** @var float Distance from the right position that still counts, if the definition gives none. */
    private const DEFAULT_TOLERANCE = 12.0;

    /** @var string Name of the lane in answers. It says nothing about the bands. */
    public readonly string $id;

    /** @var string Name for students, with the number. */
    public readonly string $label;

    /** @var string Name without the number, for the head of the lane. */
    public readonly string $title;

    /** @var bool Whether the gel shows the bands. */
    public readonly bool $given;

    /** @var int[] Sizes of the fragments in base pairs, from the largest to the smallest. */
    public readonly array $bands;

    /** @var float Distance from the right position that still counts. */
    public readonly float $tolerance;

    /** @var float Weight of all bands of the lane together. */
    public readonly float $weight;

    /**
     * Read a checked lane.
     *
     * @param array $data Lane of the definition.
     * @param int $number Number shown to students.
     */
    public function __construct(array $data, int $number) {
        $this->id = 'n' . $number;
        $this->title = trim($data['label'] ?? $data['lane_id']);
        $this->label = get_string('lane', 'qtype_unibio', ['number' => $number, 'label' => $this->title]);
        $this->given = $data['readonly'] ?? false;
        $bands = array_values(array_unique($data[$this->given ? 'bands_bp' : 'expected_bands_bp']));
        rsort($bands);
        $this->bands = $bands;
        $this->tolerance = (float)($data['tolerance_px'] ?? self::DEFAULT_TOLERANCE);
        $this->weight = (float)($data['weight'] ?? 1);
    }
}
