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

namespace qtype_unibio\local\image;

use qtype_unibio\local\deterministic_rng;

/**
 * A slight rotation with uneven margins, so that searching the web for the image is harder.
 *
 * Nothing is cut off, because an area at the edge may count. Answers and definitions keep the positions of the uploaded image;
 * the script of the question converts them with the numbers from {@see self::frame()}.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tilt {
    /** @var int Smallest and largest angle in hundredths of a degree. */
    private const ANGLES = [50, 150];

    /** @var int Largest margin on each side in thousandths of the width or height. */
    private const MARGIN = 20;

    /** @var float Angle in degrees, clockwise. */
    public readonly float $angle;

    /** @var int Width of the tilted image. */
    public readonly int $shownwidth;

    /** @var int Height of the tilted image. */
    public readonly int $shownheight;

    /** @var float Horizontal position of the middle of the uploaded image in the tilted one. */
    public readonly float $middlex;

    /** @var float Vertical position of the middle of the uploaded image in the tilted one. */
    public readonly float $middley;

    /**
     * Choose a tilt.
     *
     * @param string $seed The same seed gives the same tilt.
     * @param int $width Width of the uploaded image.
     * @param int $height Height of the uploaded image.
     */
    public function __construct(
        string $seed,
        /** @var int Width of the uploaded image. */
        public readonly int $width,
        /** @var int Height of the uploaded image. */
        public readonly int $height,
    ) {
        $rng = new deterministic_rng(crc32($seed));
        $this->angle = $rng->pick([-1, 1]) * $rng->next_int(...self::ANGLES) / 100;
        $sine = abs(sin(deg2rad($this->angle)));
        $cosine = cos(deg2rad($this->angle));
        $innerwidth = (int)ceil($width * $cosine + $height * $sine);
        $innerheight = (int)ceil($width * $sine + $height * $cosine);
        $margins = [];
        foreach ([$width, $width, $height, $height] as $side) {
            $margins[] = (int)round($side * $rng->next_int(0, self::MARGIN) / 1000);
        }
        $this->shownwidth = $innerwidth + $margins[0] + $margins[1];
        $this->shownheight = $innerheight + $margins[2] + $margins[3];
        $this->middlex = $margins[0] + $innerwidth / 2;
        $this->middley = $margins[2] + $innerheight / 2;
    }

    /**
     * How to convert positions: the six numbers of an SVG matrix from the uploaded to the shown image, then width and height
     * of the uploaded one.
     *
     * @return float[]
     */
    public function frame(): array {
        $sine = sin(deg2rad($this->angle));
        $cosine = cos(deg2rad($this->angle));
        return [
            $cosine,
            $sine,
            -$sine,
            $cosine,
            $this->middlex - ($cosine * $this->width - $sine * $this->height) / 2,
            $this->middley - ($sine * $this->width + $cosine * $this->height) / 2,
            $this->width,
            $this->height,
        ];
    }
}
