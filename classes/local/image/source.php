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
 * An uploaded image with its size as people see it.
 *
 * Phones store photos as the sensor saw them and note how to turn them. Browsers follow this note, GD does not, so sizes and
 * positions always refer to the turned image. Without the exif extension of PHP, the note cannot be read.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class source {
    /** @var string Type of JPEG files, the only ones that are turned. */
    public const JPEG = 'image/jpeg';

    /**
     * Create a source.
     *
     * @param \stored_file $file File.
     * @param string $type Type of the content.
     * @param int $orientation Orientation from 1 to 8 as in the Exif standard; 1 means upright.
     * @param int $width Width of the upright image.
     * @param int $height Height of the upright image.
     */
    private function __construct(
        /** @var \stored_file File. */
        public readonly \stored_file $file,
        /** @var string Type of the content. */
        public readonly string $type,
        /** @var int Orientation from 1 to 8 as in the Exif standard; 1 means upright. */
        public readonly int $orientation,
        /** @var int Width of the upright image. */
        public readonly int $width,
        /** @var int Height of the upright image. */
        public readonly int $height,
    ) {
    }

    /**
     * Read the size of an image.
     *
     * @param \stored_file $file File.
     * @return self|null Null if the file is no image.
     */
    public static function read(\stored_file $file): ?self {
        $info = $file->get_imageinfo();
        if (!$info || empty($info['width']) || empty($info['height'])) {
            return null;
        }
        $orientation = $info['mimetype'] === self::JPEG ? self::orientation($file) : 1;
        $size = [(int)$info['width'], (int)$info['height']];
        // From 5 on, the image lies on its side.
        [$width, $height] = $orientation >= 5 ? array_reverse($size) : $size;
        return new self($file, $info['mimetype'], $orientation, $width, $height);
    }

    /**
     * Orientation of a JPEG file.
     *
     * @param \stored_file $file File.
     * @return int
     */
    private static function orientation(\stored_file $file): int {
        if (!function_exists('exif_read_data')) {
            return 1;
        }
        $handle = $file->get_content_file_handle();
        // Damaged data lead to a warning; the image can be fine nevertheless.
        $data = @exif_read_data($handle);
        fclose($handle);
        $orientation = (int)($data['Orientation'] ?? 1);
        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }
}
