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

use qtype_unibio\local\analysed_part;
use qtype_unibio\local\clinical\assay;
use qtype_unibio\local\clinical\clinical_case;
use qtype_unibio\local\clinical\clinical_check;
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\part;

/**
 * Clinical cases: students order tests, read the results and choose a diagnosis.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class clinical_mode implements order_mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return clinical_check::problems($definition);
    }

    #[\Override]
    public function check_rules(array $rules): array {
        return [get_string('error:norules', 'qtype_unibio')];
    }

    #[\Override]
    public function build_variant(array $rules, deterministic_rng $rng): array {
        return [];
    }

    #[\Override]
    public function student_view(array $definition): array {
        $case = new clinical_case($definition);
        $tests = [];
        foreach ($case->assays as $id => $assay) {
            $tests[] = ['id' => $id, 'name' => $assay->name, 'cost' => $assay->cost];
        }
        return [
            'mode' => 'clinical',
            'vignette' => $case->vignette,
            'tests' => $tests,
            'diagnoses' => $case->diagnoses,
        ];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $case = new clinical_case($definition);
        $given = is_array($answer['case'] ?? null) ? $answer['case'] : [];
        $clean = [];
        $diagnosis = $given['diagnosis'] ?? null;
        if (is_string($diagnosis) && isset($case->diagnoses[$diagnosis])) {
            $clean['diagnosis'] = $diagnosis;
        }
        // The tests the browser knows of. They are not graded, but an answer after a new test counts as a new one.
        $ordered = is_string($given['ordered'] ?? null) ? explode(' ', $given['ordered']) : [];
        $ordered = array_intersect(array_keys($case->assays), $ordered);
        if ($ordered) {
            $clean['ordered'] = implode(' ', $ordered);
        }
        return $clean ? ['case' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        return isset($answer['case']['diagnosis']);
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $case = new clinical_case($definition);
        return ['case' => ['diagnosis' => $case->expected], self::ORDERS => array_keys($case->required())];
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        $case = new clinical_case($definition);
        $missing = array_map(static fn(assay $assay): float => $assay->weight, $case->required());
        $total = $case->weight + array_sum($missing);
        $right = ($answer['case']['diagnosis'] ?? null) === $case->expected;
        $parts = [new part(get_string('diagnosis', 'qtype_unibio'), $right ? 1.0 : 0.0, $case->weight)];
        foreach ($answer[self::ORDERS] ?? [] as $id) {
            $assay = $case->assays[$id];
            if ($assay->required) {
                $parts[] = new part($assay->name, 1.0, $assay->weight);
                unset($missing[$id]);
            } else if ($assay->cost > 0) {
                $parts[] = part::extra($assay->name, $assay->cost * $total);
            }
        }
        // Names of missing tests would be hints between two tries.
        if ($missing) {
            $parts[] = new part(get_string('missingtests', 'qtype_unibio', count($missing)), 0.0, array_sum($missing));
        }
        return $parts;
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $case = new clinical_case($definition);
        $total = $case->weight + array_sum(array_column($case->required(), 'weight'));
        $diagnosis = new analysed_part('diagnosis', $case->weight / $total, ['right' => 1, 'wrong' => 0, 'none' => 0]);
        $given = $answer['case']['diagnosis'] ?? null;
        $given === null
            ? $diagnosis->found('none')
            : $diagnosis->found($given === $case->expected ? 'right' : 'wrong', $case->diagnoses[$given]);
        $parts = [$diagnosis];
        foreach ($case->assays as $id => $assay) {
            $share = $assay->required ? $assay->weight / $total : 0.0;
            $part = new analysed_part($assay->name, $share, ['ordered' => 1, 'notordered' => 0]);
            $parts[] = $part->found(in_array($id, $answer[self::ORDERS] ?? [], true) ? 'ordered' : 'notordered');
        }
        return $parts;
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $case = new clinical_case($definition);
        $texts = [];
        $tests = array_map(static fn(string $id): string => $case->assays[$id]->name, $answer[self::ORDERS] ?? []);
        if ($tests) {
            $texts[] = get_string('testsare', 'qtype_unibio', implode(', ', $tests));
        }
        if (isset($answer['case']['diagnosis'])) {
            $texts[] = get_string('diagnosisis', 'qtype_unibio', $case->diagnoses[$answer['case']['diagnosis']]);
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        return implode(', ', (new clinical_case($definition))->diagnoses);
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $case = new clinical_case($definition);
        $orders = $answer[self::ORDERS] ?? [];
        $tests = [];
        foreach ($case->assays as $id => $assay) {
            $cost = $assay->cost > 0 ? format_float(100 * $assay->cost, 1, true, true) : null;
            $tests[] = [
                'id' => $id,
                'name' => $assay->name,
                'cost' => $cost,
                'price' => $cost === null
                    ? get_string('testfree', 'qtype_unibio')
                    : get_string('testcost', 'qtype_unibio', $cost),
                'result' => in_array($id, $orders, true) ? ['text' => $assay->result, 'image' => null] : null,
            ];
        }
        $diagnoses = [];
        foreach ($case->diagnoses as $id => $name) {
            $diagnoses[] = ['id' => $id, 'name' => $name, 'selected' => $id === ($answer['case']['diagnosis'] ?? null)];
        }
        return [
            'view' => $this->student_view($definition),
            'vignette' => $case->vignette,
            'tests' => $tests,
            'ordered' => implode(' ', $orders),
            'diagnoses' => $diagnoses,
        ];
    }

    #[\Override]
    public function layers(array $definition, ?array $answer = null): array {
        $images = (new clinical_case($definition))->images;
        return $answer === null ? $images : array_intersect_key($images, array_flip($answer[self::ORDERS] ?? []));
    }

    #[\Override]
    public function image_points(array $definition): array {
        return [];
    }

    #[\Override]
    public function solution(array $definition): array {
        return [];
    }

    #[\Override]
    public function results(array $definition): array {
        return array_map(static fn(assay $assay): string => $assay->result, (new clinical_case($definition))->assays);
    }
}
