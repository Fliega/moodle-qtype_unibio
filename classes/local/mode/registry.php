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

namespace qtype_unibio\local\mode;

/**
 * Finds the class of a mode.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry {
    /** @var array<string, class-string<mode>> Modes by name. */
    private const MODES = [
        'sequence' => sequence_mode::class,
        'plasmid' => plasmid_mode::class,
        'anatomy' => anatomy_mode::class,
        'pathway' => pathway_mode::class,
        'tree' => tree_mode::class,
        'gel' => gel_mode::class,
        'kinetics' => kinetics_mode::class,
        'clinical' => clinical_mode::class,
    ];

    /**
     * Get a mode.
     *
     * @param string $name Name as in the definition.
     * @return mode|null Null if there is no such mode.
     */
    public static function get(string $name): ?mode {
        $class = self::MODES[$name] ?? null;
        return $class === null ? null : new $class();
    }

    /**
     * Names of all modes.
     *
     * @return string[]
     */
    public static function names(): array {
        return array_keys(self::MODES);
    }
}
