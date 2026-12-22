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

use qtype_unibio\local\label;

/**
 * Finds problems in the list of images of a definition. The files themselves are checked by {@see image_files}.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class layer_check {
    /** @var int Longest text alternative in characters. */
    public const MAX_ALT = 500;

    /**
     * Problems in the layers.
     *
     * @param array $definition Definition.
     * @param int $min Fewest layers.
     * @param int $max Most layers.
     * @return string[]
     */
    public static function problems(array $definition, int $min, int $max): array {
        $layers = $definition['z_stack_layers'] ?? [];
        if (!is_array($layers) || !array_is_list($layers) || count($layers) < $min || count($layers) > $max) {
            return [get_string('error:layers', 'qtype_unibio', ['min' => $min, 'max' => $max])];
        }
        $problems = [];
        $ids = [];
        foreach ($layers as $index => $layer) {
            $problem = self::problem($layer, $ids);
            if ($problem !== null) {
                $problems[] = get_string('error:layer', 'qtype_unibio', ['number' => $index + 1, 'problem' => $problem]);
            } else {
                $ids[] = $layer['layer_id'];
            }
        }
        return $problems;
    }

    /**
     * The first problem of a layer.
     *
     * @param mixed $layer Layer.
     * @param string[] $ids Ids of the layers before it.
     * @return string|null
     */
    private static function problem(mixed $layer, array $ids): ?string {
        $id = is_array($layer) ? $layer['layer_id'] ?? null : null;
        if (!label::is_valid($id) || in_array($id, $ids, true)) {
            return get_string('error:layerid', 'qtype_unibio', label::MAX_LENGTH);
        }
        if (!self::is_filename($layer['filename'] ?? null)) {
            return get_string('error:layerfilename', 'qtype_unibio');
        }
        $alt = $layer['alt'] ?? '';
        $valid = label::is_valid($layer['label'] ?? $id) && is_string($alt) && \core_text::strlen($alt) <= self::MAX_ALT;
        $limits = ['label' => label::MAX_LENGTH, 'alt' => self::MAX_ALT];
        return $valid ? null : get_string('error:layertexts', 'qtype_unibio', $limits);
    }

    /**
     * Whether a value can be the name of an uploaded file.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_filename(mixed $value): bool {
        return is_string($value) && $value !== '' && clean_param($value, PARAM_FILE) === $value;
    }
}
