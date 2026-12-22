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

/**
 * An area of an image that counts as one structure: a polygon, or a circle around a point.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure {
    /** @var string Right label. */
    public readonly string $label;

    /** @var string Id of the layer. */
    public readonly string $layer;

    /** @var float Weight. */
    public readonly float $weight;

    /** @var array[] Corners with x and y; empty for a circle. */
    public readonly array $corners;

    /** @var float[] Centre of a circle; empty for a polygon. */
    public readonly array $centre;

    /** @var float Radius of a circle. */
    public readonly float $radius;

    /** @var float Area in square pixels. */
    public readonly float $area;

    /** @var float Smallest vertical position. */
    public readonly float $top;

    /** @var float Largest vertical position. */
    public readonly float $bottom;

    /**
     * Read a checked entity.
     *
     * @param array $data Entity of the definition.
     * @param string $layer Id of the layer.
     */
    public function __construct(array $data, string $layer) {
        $this->label = trim($data['label']);
        $this->layer = $layer;
        $this->weight = (float)($data['weight'] ?? 1);
        $this->corners = $data['coords'] ?? [];
        $this->centre = $this->corners ? [] : [(float)$data['x'], (float)$data['y']];
        $this->radius = (float)($data['tolerance'] ?? 0);
        $heights = $this->centre
            ? [$this->centre[1] - $this->radius, $this->centre[1] + $this->radius]
            : array_column($this->corners, 1);
        $this->top = (float)min($heights);
        $this->bottom = (float)max($heights);
        $this->area = $this->area();
    }

    /**
     * Whether a point lies in the structure.
     *
     * @param float $x Horizontal position.
     * @param float $y Vertical position.
     * @return bool
     */
    public function contains(float $x, float $y): bool {
        if ($this->centre) {
            return hypot($x - $this->centre[0], $y - $this->centre[1]) <= $this->radius;
        }
        // A point is inside if a line to the left crosses the outline an odd number of times.
        $left = array_filter($this->crossings($y), static fn(float $crossing): bool => $crossing <= $x);
        return count($left) % 2 === 1;
    }

    /**
     * Where a horizontal line crosses the outline.
     *
     * @param float $y Vertical position of the line.
     * @return float[] Horizontal positions, in no order.
     */
    public function crossings(float $y): array {
        if ($y < $this->top || $y > $this->bottom) {
            return [];
        }
        if ($this->centre) {
            $square = $this->radius ** 2 - ($y - $this->centre[1]) ** 2;
            return $square > 0 ? [$this->centre[0] - sqrt($square), $this->centre[0] + sqrt($square)] : [];
        }
        $crossings = [];
        $previous = $this->corners[count($this->corners) - 1];
        foreach ($this->corners as $corner) {
            // The two sides of this comparison differ only if the edge is not horizontal.
            if (($corner[1] > $y) !== ($previous[1] > $y)) {
                $share = ($y - $corner[1]) / ($previous[1] - $corner[1]);
                $crossings[] = $corner[0] + $share * ($previous[0] - $corner[0]);
            }
            $previous = $corner;
        }
        return $crossings;
    }

    /**
     * Area in square pixels.
     *
     * @return float
     */
    private function area(): float {
        if ($this->centre) {
            return M_PI * $this->radius ** 2;
        }
        $double = 0.0;
        $previous = $this->corners[count($this->corners) - 1];
        foreach ($this->corners as $corner) {
            $double += $previous[0] * $corner[1] - $corner[0] * $previous[1];
            $previous = $corner;
        }
        return abs($double) / 2;
    }
}
