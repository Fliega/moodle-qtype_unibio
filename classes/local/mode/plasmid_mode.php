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
use qtype_unibio\local\deterministic_rng;
use qtype_unibio\local\part;
use qtype_unibio\local\plasmid\plasmid_check;
use qtype_unibio\local\plasmid\plasmid_map;
use qtype_unibio\local\plasmid\region;

/**
 * Plasmid maps: students label genes, origins and restriction sites on a ring.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plasmid_mode implements mode {
    #[\Override]
    public function check_definition(array $definition): array {
        return plasmid_check::problems($definition);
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
        $map = new plasmid_map($definition);
        $regions = [];
        foreach ($map->regions as $region) {
            $regions[] = [
                'id' => $region->id,
                'start' => $region->start,
                'end' => $region->end,
                'direction' => $region->direction,
                'given' => $region->given ? $region->label : null,
            ];
        }
        return [
            'mode' => 'plasmid',
            'name' => $map->name,
            'length' => $map->length,
            'regions' => $regions,
            'labels' => $map->labels,
        ];
    }

    #[\Override]
    public function clean_answer(array $definition, array $answer): array {
        $map = new plasmid_map($definition);
        $given = is_array($answer['regions'] ?? null) ? $answer['regions'] : [];
        $clean = [];
        foreach (array_keys($map->open_regions()) as $id) {
            if (in_array($given[$id] ?? null, $map->labels, true)) {
                $clean[$id] = $given[$id];
            }
        }
        return $clean ? ['regions' => $clean] : [];
    }

    #[\Override]
    public function is_complete(array $definition, array $answer): bool {
        return count($answer['regions'] ?? []) === count((new plasmid_map($definition))->open_regions());
    }

    #[\Override]
    public function correct_answer(array $definition): array {
        $regions = (new plasmid_map($definition))->open_regions();
        return ['regions' => array_map(static fn(region $region): string => $region->label, $regions)];
    }

    #[\Override]
    public function grade(array $definition, array $answer, bool $cascade, float $penalty = 0.0): array {
        $parts = [];
        foreach ((new plasmid_map($definition))->open_regions() as $id => $region) {
            $score = ($answer['regions'][$id] ?? null) === $region->label ? 1.0 : 0.0;
            $parts[] = new part($region->name(), $score, $region->weight, false);
        }
        return $parts;
    }

    #[\Override]
    public function analyse(array $definition, array $answer, bool $cascade): array {
        $regions = (new plasmid_map($definition))->open_regions();
        $total = array_sum(array_column($regions, 'weight'));
        $parts = [];
        foreach ($regions as $id => $region) {
            $name = $region->number . ': ' . $region->label;
            $given = $answer['regions'][$id] ?? null;
            $part = new analysed_part($name, $region->weight / $total, ['right' => 1, 'wrong' => 0, 'none' => 0]);
            $parts[] = $given === null
                ? $part->found('none')
                : $part->found($given === $region->label ? 'right' : 'wrong', $given);
        }
        return $parts;
    }

    #[\Override]
    public function summarise(array $definition, array $answer): string {
        $texts = [];
        foreach ((new plasmid_map($definition))->open_regions() as $id => $region) {
            if (isset($answer['regions'][$id])) {
                $texts[] = $region->name() . ': ' . $answer['regions'][$id];
            }
        }
        return implode('; ', $texts);
    }

    #[\Override]
    public function summarise_task(array $definition): string {
        $map = new plasmid_map($definition);
        return trim($map->name . ' ' . get_string('basepairs', 'qtype_unibio', $map->length));
    }

    #[\Override]
    public function export_for_template(array $definition, array $answer): array {
        $map = new plasmid_map($definition);
        $view = $this->student_view($definition);
        $view['size'] = get_string('basepairs', 'qtype_unibio', $map->length);
        $fields = [];
        foreach (array_values($map->regions) as $index => $region) {
            $view['regions'][$index]['name'] = $region->name();
            $chosen = $answer['regions'][$region->id] ?? null;
            $fields[] = [
                'id' => $region->id,
                'name' => $region->name(),
                'given' => $region->given ? ['label' => $region->label] : null,
                'options' => array_map(
                    static fn(string $label): array => ['label' => $label, 'selected' => $label === $chosen],
                    $region->given ? [] : $map->labels
                ),
            ];
        }
        return [
            'view' => $view,
            'stagelabel' => $map->name === ''
                ? get_string('plasmidmap', 'qtype_unibio')
                : get_string('plasmidmapof', 'qtype_unibio', $map->name),
            'stagehelp' => get_string('stagehelp:plasmid', 'qtype_unibio'),
            'regions' => $fields,
            'labels' => $map->labels,
        ];
    }
}
