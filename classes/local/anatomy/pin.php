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
 * Position of a label on an image, written as "2: 450, 300" (image 2) or "450, 300" if there is only one image.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pin {
    /**
     * Create a pin.
     *
     * @param int $layer Number of the image.
     * @param int $x Horizontal position in pixels of the image.
     * @param int $y Vertical position.
     */
    public function __construct(
        /** @var int Number of the image, from 1 on. */
        public readonly int $layer,
        /** @var int Horizontal position. */
        public readonly int $x,
        /** @var int Vertical position. */
        public readonly int $y,
    ) {
    }

    /**
     * Read a position from an answer.
     *
     * @param mixed $value Value from the browser.
     * @param int $layers Number of images.
     * @return self|null Null if this is no position.
     */
    public static function read(mixed $value, int $layers): ?self {
        $pattern = '/^\s*(?:(\d{1,2})\s*:)?\s*(\d{1,5})\s*[,;\s]\s*(\d{1,5})\s*$/D';
        if (!is_string($value) || !preg_match($pattern, $value, $found)) {
            return null;
        }
        // Without a number, the image is clear only if there is no other.
        $layer = $found[1] === '' && $layers === 1 ? 1 : (int)$found[1];
        return $layer >= 1 && $layer <= $layers ? new self($layer, (int)$found[2], (int)$found[3]) : null;
    }

    /**
     * The position as it is stored in answers.
     *
     * @param int $layers Number of images.
     * @return string
     */
    public function text(int $layers): string {
        return ($layers > 1 ? $this->layer . ': ' : '') . $this->x . ', ' . $this->y;
    }
}
