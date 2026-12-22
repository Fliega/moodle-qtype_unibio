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

use qtype_unibio\local\image\layer;

/**
 * Images with structures to label.
 *
 * Several structures can have the same label, for example a glomerulus at two magnifications. Each of them is then right.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class anatomy_task {
    /** @var int Number of lines on which a right position is looked for. */
    private const LINES = 15;

    /** @var array<string, layer> Images by id. */
    public readonly array $layers;

    /** @var structure[] Structures. */
    public readonly array $structures;

    /** @var array<string, string> Labels to choose from, in alphabetical order, by the id used in answers. */
    public readonly array $labels;

    /** @var array<string, float> Weights of the labels that belong on the images. */
    public readonly array $weights;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $this->layers = layer::all($definition);
        $structures = [];
        $weights = [];
        foreach ($definition['entities'] as $entity) {
            $structure = new structure($entity, $entity['z_layer'] ?? array_key_first($this->layers));
            $structures[] = $structure;
            $weights[$structure->label] = max($structure->weight, $weights[$structure->label] ?? 0.0);
        }
        $names = array_map('strval', array_keys($weights));
        $names = array_unique([...$names, ...array_map('trim', $definition['distractor_labels'] ?? [])]);
        sort($names, SORT_STRING);
        $labels = [];
        foreach ($names as $index => $name) {
            $labels['l' . ($index + 1)] = $name;
        }
        $this->structures = $structures;
        $this->weights = $weights;
        $this->labels = $labels;
    }

    /**
     * Label of the structure at a position. Inside several structures, the smallest one counts.
     *
     * @param pin $pin Position.
     * @return string|null Null if there is no structure.
     */
    public function label_at(pin $pin): ?string {
        $found = null;
        foreach ($this->structures as $structure) {
            if ($this->layers[$structure->layer]->number !== $pin->layer || !$structure->contains($pin->x, $pin->y)) {
                continue;
            }
            if ($found === null || $structure->area < $found->area) {
                $found = $structure;
            }
        }
        return $found?->label;
    }

    /**
     * A position where a label is right, away from the outline.
     *
     * @param string $label Label.
     * @return pin|null Null if no pixel counts for this label, because other structures cover it or it is too small.
     */
    public function right_position(string $label): ?pin {
        $positions = [];
        foreach ($this->structures as $structure) {
            if ($structure->label === $label) {
                array_push($positions, ...$this->positions($structure));
            }
        }
        // The position with the most space around it comes first.
        usort($positions, static fn(array $a, array $b): int => $b[1] <=> $a[1]);
        foreach ($positions as [$pin]) {
            if ($this->label_at($pin) === $label) {
                return $pin;
            }
        }
        return null;
    }

    /**
     * Positions in the middle between two outlines, on lines through a structure.
     *
     * @param structure $structure Structure.
     * @return array[] Pairs of a pin and the space around it.
     */
    private function positions(structure $structure): array {
        $positions = [];
        for ($line = 1; $line <= self::LINES; $line++) {
            $y = (int)round($structure->top + ($structure->bottom - $structure->top) * $line / (self::LINES + 1));
            $crossings = [];
            foreach ($this->structures as $other) {
                if ($other->layer === $structure->layer) {
                    array_push($crossings, ...$other->crossings($y));
                }
            }
            sort($crossings);
            for ($i = 1; $i < count($crossings); $i++) {
                $x = (int)round(($crossings[$i - 1] + $crossings[$i]) / 2);
                $pin = new pin($this->layers[$structure->layer]->number, max(0, $x), max(0, $y));
                $positions[] = [$pin, $crossings[$i] - $crossings[$i - 1]];
            }
        }
        return $positions;
    }
}
