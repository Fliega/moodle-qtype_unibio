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

/**
 * One image of a question, for example a slide at one magnification.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class layer {
    /** @var string Id in the definition. */
    public readonly string $id;

    /** @var int Number from 1 on, used in answers and in the address of the image. */
    public readonly int $number;

    /** @var string Name shown to students. */
    public readonly string $name;

    /** @var string Text alternative, or an empty string. */
    public readonly string $alt;

    /** @var string Name of the teacher's file. It may give away an answer, so students never see it. */
    public readonly string $filename;

    /**
     * Read a checked layer.
     *
     * @param array $data Layer of the definition.
     * @param int $number Number.
     */
    private function __construct(array $data, int $number) {
        $this->id = $data['layer_id'];
        $this->number = $number;
        $this->name = trim($data['label'] ?? $data['layer_id']);
        $this->alt = trim($data['alt'] ?? '');
        $this->filename = $data['filename'];
    }

    /**
     * The layers of a checked definition.
     *
     * @param array $definition Definition.
     * @return array<string, layer> Layers by id.
     */
    public static function all(array $definition): array {
        $layers = [];
        foreach ($definition['z_stack_layers'] ?? [] as $index => $data) {
            $layers[$data['layer_id']] = new self($data, $index + 1);
        }
        return $layers;
    }

    /**
     * The image in the result of a test, which has a number of its own.
     *
     * @param string $id Id of the test.
     * @param int $number Number.
     * @param string $name Name of the test.
     * @param array $entry Checked entry of the definition with "reveal_image" and perhaps "image_alt".
     * @return self
     */
    public static function of_result(string $id, int $number, string $name, array $entry): self {
        return new self(
            ['layer_id' => $id, 'label' => $name, 'alt' => $entry['image_alt'] ?? '', 'filename' => $entry['reveal_image']],
            $number
        );
    }

    /**
     * Name of the file in the address of the image.
     *
     * @return string
     */
    public function public_filename(): string {
        return 'layer' . $this->number . '.' . \core_text::strtolower(pathinfo($this->filename, PATHINFO_EXTENSION));
    }

    /**
     * Text alternative of the image.
     *
     * @return string
     */
    public function description(): string {
        return $this->alt !== '' ? $this->alt : get_string('imagename', 'qtype_unibio', $this->name);
    }
}
