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
 * What the watermark of a question says.
 *
 * Names and numbers are those of the person who looks at the image, not of the person who made the attempt. So a picture leads
 * to the one who took it, and nobody learns anything about others from a watermark.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class watermark {
    /** @var string The code of the attempt. */
    public const CODE = 'code';

    /** @var string[] What a watermark can contain, in this order. */
    public const ITEMS = [self::CODE, 'fullname', 'username', 'idnumber', 'email'];

    /** @var string Characters GD can write: it knows no scripts that go from right to left or join their letters. */
    private const WRITABLE = '/^[\p{Latin}\p{Greek}\p{Cyrillic}\p{Common}\p{Inherited}]+$/u';

    /**
     * Items in the form in which they are stored.
     *
     * @param mixed $value List separated by commas, or the checkboxes of the form.
     * @return string|null Null if there are none.
     */
    public static function clean(mixed $value): ?string {
        $items = is_array($value) ? array_keys(array_filter($value)) : explode(',', (string)$value);
        return implode(',', array_intersect(self::ITEMS, array_map('trim', $items))) ?: null;
    }

    /**
     * Values of the checkboxes in the form.
     *
     * @param string|null $value Stored items.
     * @return int[] 1 or 0 by item.
     */
    public static function checkboxes(?string $value): array {
        $items = explode(',', (string)$value);
        $boxes = [];
        foreach (self::ITEMS as $item) {
            $boxes[$item] = (int)in_array($item, $items, true);
        }
        return $boxes;
    }

    /**
     * Text of a watermark.
     *
     * If something is missing or cannot be written, the code of the attempt takes its place.
     *
     * @param string|null $value Stored items.
     * @param string $code Code of the attempt.
     * @param \stdClass $viewer User who looks at the image.
     * @return string One item per line; empty if there is no watermark.
     */
    public static function text(?string $value, string $code, \stdClass $viewer): string {
        $value = self::clean($value);
        if ($value === null) {
            return '';
        }
        $lines = [];
        foreach (explode(',', $value) as $item) {
            $line = match ($item) {
                self::CODE => $code,
                'fullname' => fullname($viewer),
                default => trim((string)($viewer->$item ?? '')),
            };
            $lines[] = preg_match(self::WRITABLE, $line) ? $line : $code;
        }
        return implode("\n", array_unique($lines));
    }
}
