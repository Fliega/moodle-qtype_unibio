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
 * A mode whose tasks can show uploaded images, listed as z_stack_layers in the definition.
 *
 * The student view has the images in the entry "layers", in the order of the definition. The renderer adds their addresses.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface image_mode extends mode {
    /**
     * Points of a definition that must lie on its images.
     *
     * @param array $definition Definition.
     * @return array<string, array[]> Lists of points with x and y, by the id of the layer.
     */
    public function image_points(array $definition): array;

    /**
     * What to draw over the images in a review that shows the right answer.
     *
     * @param array $definition Definition.
     * @return array[] Shapes for the script; none if the right answer as text is enough.
     */
    public function solution(array $definition): array;
}
