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

use qtype_unibio\local\mode\mode;
use qtype_unibio\local\mode\registry;

/**
 * Checks the JSON a teacher enters, for the form, imports and saving.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class definition_check {
    /**
     * Problems in a definition.
     *
     * @param string|null $text JSON.
     * @return string[]
     */
    public static function definition(?string $text): array {
        $definition = json::decode($text);
        if ($definition === null) {
            return [get_string('error:json', 'qtype_unibio')];
        }
        $mode = self::mode($definition);
        if ($mode === null) {
            return [get_string('error:mode', 'qtype_unibio', implode(', ', registry::names()))];
        }
        return $mode->check_definition($definition);
    }

    /**
     * Problems in the rules for random variants.
     *
     * @param string|null $text JSON; may be empty.
     * @param string|null $definition JSON of the definition the rules belong to.
     * @return string[]
     */
    public static function rules(?string $text, ?string $definition): array {
        if (trim((string)$text) === '') {
            return [];
        }
        $rules = json::decode($text);
        if ($rules === null) {
            return [get_string('error:json', 'qtype_unibio')];
        }
        $mode = self::mode(json::decode($definition) ?? []);
        return $mode === null ? [] : $mode->check_rules($rules);
    }

    /**
     * Problems in the deduction for wrong additions.
     *
     * @param mixed $value Number from the form, an import or a web service.
     * @return string[]
     */
    public static function penalty(mixed $value): array {
        $valid = is_numeric($value) && $value >= 0 && $value <= 1;
        return $valid ? [] : [get_string('error:negativepenalty', 'qtype_unibio')];
    }

    /**
     * The mode of a definition.
     *
     * @param array $definition Decoded definition.
     * @return mode|null
     */
    private static function mode(array $definition): ?mode {
        $name = $definition['mode'] ?? null;
        return is_string($name) ? registry::get($name) : null;
    }
}
