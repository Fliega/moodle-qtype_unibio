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

/**
 * Draws an uploaded image anew: upright, tilted, with a watermark, and without anything else that was in the file.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class painter {
    /** @var int Quality of JPEG images. */
    private const QUALITY = 90;

    /** @var int Angle of the watermark in degrees. */
    private const MARK_ANGLE = 25;

    /** @var int Transparency of the watermark, from 0 (solid) to 127 (invisible). */
    private const MARK_ALPHA = 98;

    /** @var int[][] How to make an image upright, by orientation: mode for imageflip() or 0, then the angle to the left. */
    private const TURNS = [
        2 => [IMG_FLIP_HORIZONTAL, 0],
        3 => [0, 180],
        4 => [IMG_FLIP_VERTICAL, 0],
        5 => [IMG_FLIP_VERTICAL, 270],
        6 => [0, 270],
        7 => [IMG_FLIP_HORIZONTAL, 270],
        8 => [0, 90],
    ];

    /**
     * Whether this server can write text into images.
     *
     * @return bool
     */
    public static function can_write(): bool {
        return function_exists('imagettftext');
    }

    /**
     * Draw an image.
     *
     * @param source $source Uploaded image.
     * @param tilt|null $tilt Tilt.
     * @param string $mark Text of the watermark, or an empty string.
     * @return string Content of a file, JPEG if the uploaded one is, otherwise PNG.
     * @throws \moodle_exception If the file cannot be read.
     */
    public static function paint(source $source, ?tilt $tilt, string $mark): string {
        raise_memory_limit(MEMORY_EXTRA);
        // Damaged files lead to a warning in addition to the return value.
        $image = @imagecreatefromstring($source->file->get_content());
        if (!$image) {
            throw new \moodle_exception('error:imagebroken', 'qtype_unibio', '', $source->file->get_filename());
        }
        imagepalettetotruecolor($image);
        $image = self::turn($image, $source->orientation);
        if ($tilt !== null) {
            $image = self::tilt($image, $tilt);
        }
        if ($mark !== '' && self::can_write()) {
            self::mark($image, $mark);
        }
        ob_start();
        if ($source->type === source::JPEG) {
            imagejpeg($image, null, self::QUALITY);
        } else {
            imagesavealpha($image, true);
            imagepng($image);
        }
        return ob_get_clean();
    }

    /**
     * Make an image upright.
     *
     * @param \GdImage $image Image.
     * @param int $orientation Orientation.
     * @return \GdImage
     */
    private static function turn(\GdImage $image, int $orientation): \GdImage {
        [$flip, $angle] = self::TURNS[$orientation] ?? [0, 0];
        if ($flip) {
            imageflip($image, $flip);
        }
        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    /**
     * Tilt an image.
     *
     * @param \GdImage $image Image.
     * @param tilt $tilt Tilt.
     * @return \GdImage
     */
    private static function tilt(\GdImage $image, tilt $tilt): \GdImage {
        $background = self::edge_colour($image);
        $sine = sin(deg2rad($tilt->angle));
        $cosine = cos(deg2rad($tilt->angle));
        // At the edge, GD mixes the image with white. With enough space around it first, this edge is cut off in the end.
        $halfwidth = max($tilt->middlex, $tilt->shownwidth - $tilt->middlex);
        $halfheight = max($tilt->middley, $tilt->shownheight - $tilt->middley);
        $spacex = (int)ceil($cosine * $halfwidth + abs($sine) * $halfheight - $tilt->width / 2) + 3;
        $spacey = (int)ceil($cosine * $halfheight + abs($sine) * $halfwidth - $tilt->height / 2) + 3;
        $padded = self::canvas($tilt->width + 2 * $spacex, $tilt->height + 2 * $spacey, $background);
        imagecopy($padded, $image, $spacex, $spacey, 0, 0, $tilt->width, $tilt->height);
        unset($image);
        // The function imagerotate() moves the image by up to five pixels, imageaffine() does not.
        imagesetinterpolation($padded, IMG_BILINEAR_FIXED);
        $turned = imageaffine($padded, [$cosine, $sine, -$sine, $cosine, 0, 0]);
        unset($padded);
        $canvas = self::canvas($tilt->shownwidth, $tilt->shownheight, $background);
        $x = (int)round($tilt->middlex - imagesx($turned) / 2);
        $y = (int)round($tilt->middley - imagesy($turned) / 2);
        imagecopy($canvas, $turned, $x, $y, 0, 0, imagesx($turned), imagesy($turned));
        return $canvas;
    }

    /**
     * A new image of one colour. Copies into it keep their transparency.
     *
     * @param int $width Width.
     * @param int $height Height.
     * @param int $colour Colour.
     * @return \GdImage
     */
    private static function canvas(int $width, int $height, int $colour): \GdImage {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagefill($canvas, 0, 0, $colour);
        return $canvas;
    }

    /**
     * Mean colour of the edge of an image, for the space around it when it is tilted.
     *
     * @param \GdImage $image Image.
     * @return int Colour; transparent if a part of the edge is.
     */
    private static function edge_colour(\GdImage $image): int {
        $right = imagesx($image) - 1;
        $bottom = imagesy($image) - 1;
        $sums = ['red' => 0, 'green' => 0, 'blue' => 0];
        $steps = 50;
        for ($i = 0; $i <= $steps; $i++) {
            $x = intdiv($right * $i, $steps);
            $y = intdiv($bottom * $i, $steps);
            foreach ([[$x, 0], [$x, $bottom], [0, $y], [$right, $y]] as $point) {
                $colour = imagecolorsforindex($image, imagecolorat($image, ...$point));
                if ($colour['alpha'] > 0) {
                    return imagecolorallocatealpha($image, 255, 255, 255, 127);
                }
                foreach ($sums as $name => $sum) {
                    $sums[$name] = $sum + $colour[$name];
                }
            }
        }
        return imagecolorallocate($image, ...array_map(
            static fn(int $sum): int => intdiv($sum, 4 * ($steps + 1)),
            array_values($sums)
        ));
    }

    /**
     * Write a faint text all over an image.
     *
     * @param \GdImage $image Image.
     * @param string $text Text, which can have several lines.
     */
    private static function mark(\GdImage $image, string $text): void {
        global $CFG;
        $font = $CFG->libdir . '/default.ttf';
        $width = imagesx($image);
        $height = imagesy($image);
        $size = max(9, min($width, $height) / 38);
        $box = imagettfbbox($size, 0, $font, $text);
        [$textwidth, $textheight] = [$box[2] - $box[0], $box[1] - $box[7]];
        $sine = sin(deg2rad(self::MARK_ANGLE));
        $cosine = cos(deg2rad(self::MARK_ANGLE));
        $stepx = (int)ceil($textwidth * $cosine + $textheight * $sine + 3 * $size);
        $stepy = (int)ceil($textwidth * $sine + $textheight * $cosine + 2 * $size);
        imagealphablending($image, true);
        // One of the two can be seen on any background.
        $dark = imagecolorallocatealpha($image, 0, 0, 0, self::MARK_ALPHA);
        $light = imagecolorallocatealpha($image, 255, 255, 255, self::MARK_ALPHA);
        $shift = max(1, (int)round($size / 12));
        $odd = false;
        for ($y = (int)($stepy * 0.7); $y < $height + $stepy; $y += $stepy) {
            for ($x = $odd ? -intdiv($stepx, 2) : (int)$size; $x < $width; $x += $stepx) {
                imagettftext($image, $size, self::MARK_ANGLE, $x + $shift, $y + $shift, $light, $font, $text);
                imagettftext($image, $size, self::MARK_ANGLE, $x, $y, $dark, $font, $text);
            }
            $odd = !$odd;
        }
    }
}
