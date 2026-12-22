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
 * One gene, origin or restriction site on a plasmid map.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class region {
    /** @var string Along the numbering of the map. */
    public const CLOCKWISE = 'clockwise';

    /** @var string Against the numbering of the map. */
    public const COUNTERCLOCKWISE = 'counterclockwise';

    /** @var string Name of the region in answers. It says nothing about the label. */
    public readonly string $id;

    /** @var int Number shown to students. */
    public readonly int $number;

    /** @var int First base pair. */
    public readonly int $start;

    /** @var int|null Last base pair, smaller than the first one if the region crosses the origin; null for a site. */
    public readonly ?int $end;

    /** @var string|null One of the constants of this class, or null if the map shows no direction. */
    public readonly ?string $direction;

    /** @var string Right label. */
    public readonly string $label;

    /** @var bool Whether the map shows the label. */
    public readonly bool $given;

    /** @var float Weight. */
    public readonly float $weight;

    /**
     * Read a checked feature.
     *
     * @param array $data Feature of the definition.
     * @param int $number Number shown to students.
     */
    public function __construct(array $data, int $number) {
        $this->id = 'r' . $number;
        $this->number = $number;
        $this->start = $data['start_bp'];
        $this->end = $data['end_bp'] ?? null;
        $this->direction = $data['direction'] ?? null;
        $this->label = trim($data['label']);
        $this->given = $data['given'] ?? false;
        $this->weight = (float)($data['weight'] ?? 1);
    }

    /**
     * Number and position in the language of the user.
     *
     * @return string
     */
    public function name(): string {
        $position = $this->end === null
            ? get_string('position:site', 'qtype_unibio', $this->start)
            : get_string('position:span', 'qtype_unibio', ['start' => $this->start, 'end' => $this->end]);
        if ($this->direction !== null) {
            $position = get_string('position:' . $this->direction, 'qtype_unibio', $position);
        }
        return get_string('region', 'qtype_unibio', ['number' => $this->number, 'position' => $position]);
    }
}
