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

namespace qtype_unibio\local\editor;

use qtype_unibio\local\image\image_files;
use qtype_unibio\local\json;
use qtype_unibio\local\mode\registry;

/**
 * Ready definitions a teacher can start from.
 *
 * A template is a file library/<mode>/<name>.json with a language string "template:<name>". Those with an image have a drawing in
 * pix/templates, as SVG for the list and as PNG for the question.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template_library {
    /** @var string Folder of the plugin. */
    private const ROOT = __DIR__ . '/../../..';

    /**
     * All templates.
     *
     * @return array<string, string> Names of the modes by name of the template.
     */
    public static function all(): array {
        $templates = [];
        foreach (registry::names() as $mode) {
            foreach (glob(self::ROOT . "/library/$mode/*.json") as $path) {
                $templates[basename($path, '.json')] = $mode;
            }
        }
        return $templates;
    }

    /**
     * The definition of a template.
     *
     * @param string $name Name.
     * @return array|null Null if there is no such template.
     */
    public static function definition(string $name): ?array {
        $mode = self::all()[$name] ?? null;
        return $mode === null ? null : json::decode(file_get_contents(self::ROOT . "/library/$mode/$name.json"));
    }

    /**
     * Whether a template has a drawing.
     *
     * @param string $name Name of an existing template.
     * @return bool
     */
    public static function has_image(string $name): bool {
        return is_file(self::image_path($name));
    }

    /**
     * Take a template for a question, with a copy of its image.
     *
     * @param string $name Name.
     * @param int $draftid Draft area of the question's images.
     * @return array Definition.
     * @throws \invalid_parameter_exception If there is no such template.
     */
    public static function take(string $name, int $draftid): array {
        $definition = self::definition($name);
        if ($definition === null) {
            throw new \invalid_parameter_exception('Unknown template');
        }
        if (self::has_image($name)) {
            $filename = image_files::add_to_draft($draftid, self::image_path($name));
            $definition['z_stack_layers'][0]['filename'] = $filename;
        }
        return $definition;
    }

    /**
     * Path of the image of a template.
     *
     * @param string $name Name of an existing template.
     * @return string
     */
    private static function image_path(string $name): string {
        return self::ROOT . "/pix/templates/$name.png";
    }
}
