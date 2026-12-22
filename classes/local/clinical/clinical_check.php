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

namespace qtype_unibio\local\clinical;

use qtype_unibio\local\image\image_files;
use qtype_unibio\local\image\layer_check;
use qtype_unibio\local\label;
use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a clinical case.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class clinical_check {
    /** @var int Longest description of the patient in characters. */
    private const MAX_VIGNETTE = 5000;

    /** @var int Longest result of a test in characters. */
    private const MAX_RESULT = 2000;

    /** @var int Most tests. */
    private const MAX_ASSAYS = 20;

    /** @var int[] Fewest and most diagnoses. */
    private const DIAGNOSES = [2, 20];

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        if (!self::is_text($definition['patient_vignette'] ?? null, self::MAX_VIGNETTE)) {
            return [self::message('vignette', self::MAX_VIGNETTE)];
        }
        $entries = $definition['available_assays'] ?? null;
        if (!is_array($entries) || !array_is_list($entries) || !$entries || count($entries) > self::MAX_ASSAYS) {
            return [self::message('assays', self::MAX_ASSAYS)];
        }
        $problems = [];
        $ids = [];
        $names = [];
        foreach ($entries as $index => $entry) {
            $problem = self::assay_problem($entry, $ids, $names);
            if ($problem !== null) {
                $problems[] = self::message('assay', ['number' => $index + 1, 'problem' => $problem]);
                continue;
            }
            $ids[] = $entry['assay_id'];
            $names[] = clinical_case::name($entry);
        }
        if ($problems) {
            return $problems;
        }
        if (count(array_unique(array_column($entries, 'reveal_image'))) > image_files::MAX_FILES) {
            $problems[] = self::message('resultimages', image_files::MAX_FILES);
        }
        if (!self::is_selection($definition['required_assays'] ?? [], $ids)) {
            $problems[] = self::message('requiredassays');
        }
        return [...$problems, ...self::diagnosis_problems($definition)];
    }

    /**
     * The first problem of a test.
     *
     * @param mixed $entry Test.
     * @param string[] $ids Ids of the tests before it.
     * @param string[] $names Names of the tests before it.
     * @return string|null
     */
    private static function assay_problem(mixed $entry, array $ids, array $names): ?string {
        $id = is_array($entry) ? $entry['assay_id'] ?? null : null;
        if (!label::is_valid($id) || in_array($id, $ids, true)) {
            return self::message('assayid', label::MAX_LENGTH);
        }
        $label = $entry['label'] ?? str_replace('_', ' ', $id);
        if (!label::is_valid($label) || in_array(trim($label), $names, true)) {
            return self::message('uniquelabel', label::MAX_LENGTH);
        }
        $cost = $entry['cost_points'] ?? 0;
        if (!(is_int($cost) || is_float($cost)) || $cost < 0 || $cost > 1) {
            return self::message('assaycost');
        }
        return self::result_problem($entry)
            ?? (part::is_weight($entry['weight'] ?? 1) ? null : self::message('weight'));
    }

    /**
     * The first problem of the result of a test.
     *
     * @param array $entry Test.
     * @return string|null
     */
    private static function result_problem(array $entry): ?string {
        if (!self::is_text($entry['reveal_text'] ?? null, self::MAX_RESULT)) {
            return self::message('revealtext', self::MAX_RESULT);
        }
        if (isset($entry['reveal_svg'])) {
            return self::message('revealsvg');
        }
        if (isset($entry['reveal_image']) && !layer_check::is_filename($entry['reveal_image'])) {
            return self::message('revealimage');
        }
        $alt = $entry['image_alt'] ?? '';
        $valid = is_string($alt) && \core_text::strlen($alt) <= layer_check::MAX_ALT;
        return $valid ? null : self::message('imagealt', layer_check::MAX_ALT);
    }

    /**
     * Problems of the diagnoses.
     *
     * @param array $definition Definition.
     * @return string[]
     */
    private static function diagnosis_problems(array $definition): array {
        [$min, $max] = self::DIAGNOSES;
        $options = $definition['diagnosis_options'] ?? null;
        if (!label::is_list($options, $max) || count(array_unique(array_map('trim', $options))) < max($min, count($options))) {
            return [self::message('diagnosisoptions', ['min' => $min, 'max' => $max, 'length' => label::MAX_LENGTH])];
        }
        $problems = [];
        $expected = $definition['expected_diagnosis'] ?? null;
        if (!is_string($expected) || !in_array(trim($expected), array_map('trim', $options), true)) {
            $problems[] = self::message('expecteddiagnosis');
        }
        if (!part::is_weight($definition['diagnosis_weight'] ?? 1)) {
            $problems[] = self::message('diagnosisweight');
        }
        return $problems;
    }

    /**
     * Whether a value is a list of different ids.
     *
     * @param mixed $value Value.
     * @param string[] $ids Ids to choose from.
     * @return bool
     */
    private static function is_selection(mixed $value, array $ids): bool {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }
        $known = array_filter($value, static fn(mixed $id): bool => in_array($id, $ids, true));
        return count(array_unique($known)) === count($value);
    }

    /**
     * Whether a value is a text that is not empty.
     *
     * @param mixed $value Value.
     * @param int $max Longest text in characters.
     * @return bool
     */
    private static function is_text(mixed $value, int $max): bool {
        return is_string($value) && trim($value) !== '' && \core_text::strlen($value) <= $max;
    }

    /**
     * An error message.
     *
     * @param string $name Part of the string name.
     * @param mixed $a Data for the string.
     * @return string
     */
    private static function message(string $name, mixed $a = null): string {
        return get_string('error:' . $name, 'qtype_unibio', $a);
    }
}
