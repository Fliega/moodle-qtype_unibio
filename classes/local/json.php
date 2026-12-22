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

namespace qtype_unibio\local;

/**
 * Reads JSON objects from the form, the database and the browser.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class json {
    /** @var int Largest accepted definition in bytes. */
    public const MAX_DEFINITION = 1048576;

    /** @var int Largest accepted answer in bytes. */
    public const MAX_ANSWER = 65536;

    /**
     * Decode a JSON object.
     *
     * @param string|null $text JSON.
     * @param int $limit Largest accepted size in bytes.
     * @return array|null Null if the text is too long or not a JSON object.
     */
    public static function decode(?string $text, int $limit = self::MAX_DEFINITION): ?array {
        $text = trim((string)$text);
        if (strlen($text) > $limit || !str_starts_with($text, '{')) {
            return null;
        }
        $data = json_decode($text, true, 32);
        return is_array($data) ? $data : null;
    }

    /**
     * Encode an array as a JSON object.
     *
     * @param array $data Data.
     * @param bool $pretty Whether to add line breaks for people.
     * @return string
     */
    public static function encode(array $data, bool $pretty = false): string {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        return $data ? json_encode($data, $pretty ? $flags | JSON_PRETTY_PRINT : $flags) : '{}';
    }
}
