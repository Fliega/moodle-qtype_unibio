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

namespace qtype_unibio\local\gel;

use qtype_unibio\local\analysed_part;
use qtype_unibio\local\part;

/**
 * Compares the bands of a student with those of the gel.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gel_grader {
    /** @var part[] Right bands. */
    private array $right = [];

    /** @var part[] Bands that do not belong on the gel. */
    private array $extra = [];

    /** @var int Number of bands that are missing. */
    private int $missing = 0;

    /** @var float Weight of the bands that are missing. */
    private float $missingweight = 0.0;

    /** @var analysed_part[] Each band of the gel for the statistics. */
    private array $bands = [];

    /** @var float Weight of all bands. */
    private readonly float $total;

    /**
     * Grade an answer.
     *
     * @param gel_task $task Task.
     * @param array $answer Clean bands by lane.
     * @param float $penalty Deducted for each wrong band, as a share of an average right one.
     */
    public function __construct(gel_task $task, array $answer, float $penalty) {
        $lanes = $task->open_lanes();
        $count = array_sum(array_map(static fn(lane $lane): int => count($lane->bands), $lanes));
        $this->total = array_sum(array_column($lanes, 'weight'));
        $deduction = $penalty * $this->total / $count;
        foreach ($lanes as $id => $lane) {
            $this->grade_lane($task, $lane, $task->read_bands($answer[$id] ?? null), $deduction);
        }
    }

    /**
     * Grade a lane. No distance is close enough to two bands of the gel, see {@see gel_check}.
     *
     * @param gel_task $task Task.
     * @param lane $lane Lane.
     * @param int[] $given Distances of the student's bands.
     * @param float $deduction Deduction for a wrong band.
     */
    private function grade_lane(gel_task $task, lane $lane, array $given, float $deduction): void {
        $weight = $lane->weight / count($lane->bands);
        foreach ($lane->bands as $size) {
            $distance = $task->distance($size);
            $name = substr($lane->id, 1) . ': ' . $lane->title . ', ' . $size . ' bp';
            $band = new analysed_part($name, $weight / $this->total, ['right' => 1, 'none' => 0]);
            $this->bands[] = $band;
            // The distance is a result of logarithms and can be off in the last digit, also at the edge of the tolerance.
            $close = array_filter($given, static fn(int $band): bool => abs($band - $distance) <= $lane->tolerance + 1e-6);
            if (!$close) {
                $band->found('none');
                $this->missing++;
                $this->missingweight += $weight;
                continue;
            }
            // A second band at the same place is one too many.
            $index = array_key_first($close);
            $this->right[] = new part(self::name($lane, $given[$index]), 1.0, $weight);
            $band->found('right');
            unset($given[$index]);
        }
        foreach ($given as $band) {
            $this->extra[] = part::extra(self::name($lane, $band), $deduction);
        }
    }

    /**
     * Name of a band.
     *
     * @param lane $lane Lane.
     * @param int $distance Distance from the wells.
     * @return string
     */
    private static function name(lane $lane, int $distance): string {
        return get_string('bandat', 'qtype_unibio', ['lane' => $lane->label, 'distance' => $distance]);
    }

    /**
     * Each band of the gel and the bands that do not belong there, for the statistics.
     *
     * @return analysed_part[]
     */
    public function analysis(): array {
        $extra = new analysed_part('extra', 0.0, ['used' => 0, 'unused' => 0]);
        $names = implode('; ', array_column($this->extra, 'label'));
        return [...$this->bands, $extra->found($names === '' ? 'unused' : 'used', $names)];
    }

    /**
     * Scores. Missing bands are counted but not named, because students see this between tries too.
     *
     * @return part[]
     */
    public function parts(): array {
        $label = get_string('missingbands', 'qtype_unibio', $this->missing);
        $missing = $this->missing ? [new part($label, 0.0, $this->missingweight)] : [];
        return [...$this->right, ...$missing, ...$this->extra];
    }
}
