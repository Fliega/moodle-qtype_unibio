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

namespace qtype_unibio\local\kinetics;

/**
 * One number the student reads off a diagram.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quantity {
    /** @var float Relative tolerance if the definition gives none. */
    public const DEFAULT_TOLERANCE = 0.1;

    /** @var float Smallest number accepted in an answer. */
    private const MIN = 0.000001;

    /** @var float Largest number accepted in an answer. */
    private const MAX = 1000000000;

    /**
     * Create a quantity.
     *
     * @param string $id Name in answers. It says nothing about the number.
     * @param string $name Name for students.
     * @param string $title Label of the curve or sample, for the drawing.
     * @param string $detail What tells it apart from others with the same label, or its value on the y axis.
     * @param string $axis Axis it is read from: x or y.
     * @param int $series Index of the series of points it belongs to.
     * @param float|null $level Value on the y axis to look up; null if there is none.
     * @param float $expected Right number.
     * @param float $tolerance Largest error that still counts, as a share of the right number.
     * @param float $weight Weight.
     */
    public function __construct(
        /** @var string Name in answers. */
        public readonly string $id,
        /** @var string Name for students. */
        public readonly string $name,
        /** @var string Label of the curve or sample. */
        public readonly string $title,
        /** @var string Addition to the label. */
        public readonly string $detail,
        /** @var string Axis it is read from: x or y. */
        public readonly string $axis,
        /** @var int Index of the series of points. */
        public readonly int $series,
        /** @var float|null Value on the y axis to look up. */
        public readonly ?float $level,
        /** @var float Right number. */
        public readonly float $expected,
        /** @var float Largest relative error. */
        public readonly float $tolerance,
        /** @var float Weight. */
        public readonly float $weight,
    ) {
    }

    /**
     * Name that is the same in every language, for statistics.
     *
     * @return string
     */
    public function code(): string {
        return rtrim($this->title . ' ' . preg_replace('/^[cs]\d+/', '', $this->id));
    }

    /**
     * Whether a number is close enough.
     *
     * @param float $value Number of the student.
     * @return bool
     */
    public function accepts(float $value): bool {
        // A small margin for rounding, so that a number exactly at the limit counts.
        return abs($value - $this->expected) <= $this->expected * ($this->tolerance + 1e-9);
    }

    /**
     * Read a number from an answer.
     *
     * @param mixed $value Value from the browser. Number fields send a decimal point in every language.
     * @return string|null Standard form, or null if this is not a number above 0.
     */
    public static function read(mixed $value): ?string {
        if (!is_string($value) || !is_numeric($value) || $value < self::MIN || $value > self::MAX) {
            return null;
        }
        return self::text((float)$value);
    }

    /**
     * A number with a decimal point, without an exponent and without zeros at the end.
     *
     * @param float $value Number.
     * @return string
     */
    public static function text(float $value): string {
        return rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
    }
}
