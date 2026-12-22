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

namespace qtype_unibio\local\genetics;

/**
 * One strand or chain the student writes.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sequence_step {
    /** @var string Messenger RNA. */
    public const MRNA = 'mrna';

    /** @var string Chain of amino acids. */
    public const POLYPEPTIDE = 'polypeptide';

    /** @var string Name of the step in answers. */
    public readonly string $id;

    /** @var string One of the constants of this class. */
    public readonly string $kind;

    /** @var string Label chosen by the teacher, or an empty string. */
    public readonly string $label;

    /** @var float Weight. */
    public readonly float $weight;

    /** @var float Similarity below which the step scores 0. */
    public readonly float $minimum;

    /** @var string|null Step whose errors are carried forward to this one. */
    public readonly ?string $source;

    /**
     * Read a checked step.
     *
     * @param array $data Step of the definition.
     * @param string|null $source Step whose errors are carried forward.
     */
    public function __construct(array $data, ?string $source) {
        $this->id = $data['step_id'];
        $this->kind = self::kind_of($data);
        $this->label = trim((string)($data['label'] ?? ''));
        $this->weight = (float)($data['weight'] ?? 1);
        // Two unrelated strands of four bases still agree in about half of their positions.
        $this->minimum = (float)($data['minimum_similarity'] ?? ($this->kind === self::MRNA ? 0.6 : 0));
        $this->source = $source;
    }

    /**
     * The kind of a step. Without an entry "kind", a list of names means amino acids.
     *
     * @param array $data Step of the definition.
     * @return string|null Null if the kind is not known.
     */
    public static function kind_of(array $data): ?string {
        $default = is_array($data['expected_sequence'] ?? null) ? self::POLYPEPTIDE : self::MRNA;
        $kind = $data['kind'] ?? $default;
        return in_array($kind, [self::MRNA, self::POLYPEPTIDE], true) ? $kind : null;
    }
}
