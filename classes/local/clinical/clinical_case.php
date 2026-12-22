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

use qtype_unibio\local\image\layer;

/**
 * A patient, the tests that can be ordered, and the diagnoses to choose from.
 *
 * Tests and diagnoses are numbered in alphabetical order, because teachers tend to write the right ones first.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class clinical_case {
    /** @var string Description of the patient. */
    public readonly string $vignette;

    /** @var array<string, assay> Tests by id. */
    public readonly array $assays;

    /** @var array<string, layer> Images of the results, by the id of the test. */
    public readonly array $images;

    /** @var array<string, string> Diagnoses by id. */
    public readonly array $diagnoses;

    /** @var string Id of the right diagnosis. */
    public readonly string $expected;

    /** @var float Weight of the diagnosis. */
    public readonly float $weight;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $this->vignette = trim($definition['patient_vignette']);
        $entries = $definition['available_assays'];
        usort($entries, static fn(array $a, array $b): int => strcmp(self::name($a), self::name($b)));
        $assays = [];
        $images = [];
        foreach ($entries as $index => $entry) {
            $id = 'a' . ($index + 1);
            $assays[$id] = new assay(
                $id,
                self::name($entry),
                (float)($entry['cost_points'] ?? 0),
                in_array($entry['assay_id'], $definition['required_assays'] ?? [], true),
                (float)($entry['weight'] ?? 1),
                trim($entry['reveal_text'])
            );
            if (isset($entry['reveal_image'])) {
                $images[$id] = layer::of_result($id, $index + 1, $assays[$id]->name, $entry);
            }
        }
        $names = array_map('trim', $definition['diagnosis_options']);
        sort($names, SORT_STRING);
        $diagnoses = [];
        foreach ($names as $index => $name) {
            $diagnoses['d' . ($index + 1)] = $name;
        }
        $this->assays = $assays;
        $this->images = $images;
        $this->diagnoses = $diagnoses;
        $this->expected = array_search(trim($definition['expected_diagnosis']), $diagnoses, true);
        $this->weight = (float)($definition['diagnosis_weight'] ?? 1);
    }

    /**
     * Name of a test for students.
     *
     * @param array $entry Entry of the definition with a valid assay_id.
     * @return string
     */
    public static function name(array $entry): string {
        return trim($entry['label'] ?? str_replace('_', ' ', $entry['assay_id']));
    }

    /**
     * The tests the diagnosis needs.
     *
     * @return array<string, assay>
     */
    public function required(): array {
        return array_filter($this->assays, static fn(assay $assay): bool => $assay->required);
    }
}
