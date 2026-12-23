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

use qtype_unibio\local\json;
use qtype_unibio\local\mode\image_mode;
use qtype_unibio\local\mode\registry;

/**
 * The image files of questions.
 *
 * Files keep the names the teacher gave them. Students get addresses with neutral names, because a name such as
 * glomerulus.png would answer the question.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class image_files {
    /** @var string Component of the files. */
    public const COMPONENT = 'qtype_unibio';

    /** @var string File area; the item id is the question id. */
    public const AREA = 'image';

    /** @var int Most images of a question. */
    public const MAX_FILES = 6;

    /** @var int Largest width or height in pixels. */
    public const MAX_SIDE = 8000;

    /** @var int Most pixels. Images are drawn anew for each attempt, which takes about 15 bytes of memory per pixel. */
    public const MAX_PIXELS = 16000000;

    /** @var int Most pixels of an image that is drawn. Questions from before the limit for uploads can have larger images. */
    public const MAX_DRAWN_PIXELS = 2 * self::MAX_PIXELS;

    /** @var string[] Accepted types. SVG is missing because its text can be read in the browser. */
    private const TYPES = ['.png', '.jpg', '.jpeg', '.gif'];

    /**
     * Options of the file manager and of saving.
     *
     * @return array
     */
    public static function options(): array {
        return ['subdirs' => 0, 'maxfiles' => self::MAX_FILES, 'accepted_types' => self::TYPES];
    }

    /**
     * Problems of the uploaded files.
     *
     * @param string|null $text JSON of a checked definition.
     * @param int $draftid Draft area with the files; 0 if there is none.
     * @return string[]
     */
    public static function problems(?string $text, int $draftid): array {
        $definition = json::decode($text) ?? [];
        $mode = self::mode($definition);
        if ($mode === null) {
            return [];
        }
        $files = self::draft_files($draftid);
        $points = $mode->image_points($definition);
        $problems = [];
        foreach ($mode->layers($definition) as $id => $layer) {
            $file = $files[$layer->filename] ?? null;
            $problems[] = $file === null
                ? get_string('error:imagemissing', 'qtype_unibio', $layer->filename)
                : self::file_problem($file, $points[$id] ?? []);
        }
        return array_values(array_filter($problems));
    }

    /**
     * Save uploaded files with a question.
     *
     * @param int $draftid Draft area.
     * @param int $contextid Context of the question.
     * @param int $questionid Question id.
     */
    public static function save(int $draftid, int $contextid, int $questionid): void {
        file_save_draft_area_files($draftid, $contextid, self::COMPONENT, self::AREA, $questionid, self::options());
    }

    /**
     * The images in a draft area, for the editor.
     *
     * @param int $draftid Draft area of the current user.
     * @return array[] Name, url, width and height of each image; other files are left out.
     */
    public static function describe_draft(int $draftid): array {
        $images = [];
        foreach (self::draft_files($draftid) as $name => $file) {
            $source = source::read($file);
            if ($source !== null) {
                $url = \moodle_url::make_draftfile_url($draftid, '/', $name)->out(false);
                $images[] = ['name' => $name, 'url' => $url, 'width' => $source->width, 'height' => $source->height];
            }
        }
        return $images;
    }

    /**
     * Copy an image of the plugin into a draft area of the current user. No file is overwritten.
     *
     * @param int $draftid Draft area.
     * @param string $path Path of the image.
     * @return string Name of the file in the draft area.
     * @throws \moodle_exception If the draft area is full.
     */
    public static function add_to_draft(int $draftid, string $path): string {
        global $USER;
        $files = self::draft_files($draftid);
        $name = basename($path);
        if (isset($files[$name]) && $files[$name]->get_contenthash() === \file_storage::hash_from_path($path)) {
            return $name;
        }
        if ($draftid <= 0 || count($files) >= self::MAX_FILES) {
            throw new \moodle_exception('error:draftfull', 'qtype_unibio', '', self::MAX_FILES);
        }
        $place = [\context_user::instance($USER->id)->id, 'user', 'draft', $draftid, '/'];
        $name = get_file_storage()->get_unused_filename(...[...$place, $name]);
        $record = array_combine(['contextid', 'component', 'filearea', 'itemid', 'filepath'], $place);
        get_file_storage()->create_file_from_pathname($record + ['filename' => $name, 'userid' => $USER->id], $path);
        return $name;
    }

    /**
     * Address of an image in an attempt.
     *
     * @param \question_attempt $qa Attempt.
     * @param layer $layer Layer.
     * @return string
     */
    public static function url(\question_attempt $qa, layer $layer): string {
        $question = $qa->get_question(false);
        return \moodle_url::make_pluginfile_url(
            $question->contextid,
            self::COMPONENT,
            self::AREA,
            $qa->get_usage_id() . '/' . $qa->get_slot() . '/' . $question->id,
            '/',
            $layer->public_filename()
        )->out(false);
    }

    /**
     * The uploaded file of a layer.
     *
     * @param \question_definition $question Question.
     * @param layer $layer Layer.
     * @return \stored_file|null
     */
    public static function stored_file(\question_definition $question, layer $layer): ?\stored_file {
        $place = [$question->contextid, self::COMPONENT, self::AREA, $question->id, '/', $layer->filename];
        return get_file_storage()->get_file(...$place) ?: null;
    }

    /**
     * The teacher's name of a file students know under its neutral name.
     *
     * @param int $questionid Question id.
     * @param string $publicname Neutral name.
     * @return string|null Null if there is no such image.
     */
    public static function stored_filename(int $questionid, string $publicname): ?string {
        global $DB;
        $text = $DB->get_field('qtype_unibio_options', 'definition', ['questionid' => $questionid]);
        $definition = json::decode($text ?: null) ?? [];
        foreach (self::mode($definition)?->layers($definition) ?? [] as $layer) {
            if ($layer->public_filename() === $publicname) {
                return $layer->filename;
            }
        }
        return null;
    }

    /**
     * Content hashes of the images a question shows, to find out whether two versions show the same.
     *
     * @param \question_definition $question Question.
     * @param array $definition Its definition.
     * @return string[] Hashes in the order of the layers; empty for a missing file.
     */
    public static function hashes(\question_definition $question, array $definition): array {
        $hashes = [];
        foreach (self::mode($definition)?->layers($definition) ?? [] as $layer) {
            $hashes[] = self::stored_file($question, $layer)?->get_contenthash() ?? '';
        }
        return $hashes;
    }

    /**
     * The mode of a definition if it uses images.
     *
     * @param array $definition Definition.
     * @return image_mode|null
     */
    private static function mode(array $definition): ?image_mode {
        $mode = registry::get((string)($definition['mode'] ?? ''));
        return $mode instanceof image_mode ? $mode : null;
    }

    /**
     * Files in a draft area of the current user.
     *
     * @param int $draftid Draft area.
     * @return array<string, \stored_file> Files by name.
     */
    private static function draft_files(int $draftid): array {
        global $USER;
        $files = [];
        if ($draftid) {
            $contextid = \context_user::instance($USER->id)->id;
            foreach (get_file_storage()->get_area_files($contextid, 'user', 'draft', $draftid, 'filename', false) as $file) {
                $files[$file->get_filename()] = $file;
            }
        }
        return $files;
    }

    /**
     * The problem of a file.
     *
     * @param \stored_file $file File.
     * @param array[] $points Points that must lie on the image.
     * @return string|null
     */
    private static function file_problem(\stored_file $file, array $points): ?string {
        $name = $file->get_filename();
        $source = source::read($file);
        $extension = '.' . \core_text::strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($source === null || !in_array($extension, self::TYPES, true)) {
            return get_string('error:imagetype', 'qtype_unibio', ['name' => $name, 'types' => implode(', ', self::TYPES)]);
        }
        $size = ['name' => $name, 'width' => $source->width, 'height' => $source->height];
        if (max($source->width, $source->height) > self::MAX_SIDE || $source->width * $source->height > self::MAX_PIXELS) {
            $limits = ['max' => self::MAX_SIDE, 'megapixels' => intdiv(self::MAX_PIXELS, 1000000)];
            return get_string('error:imagesize', 'qtype_unibio', $size + $limits);
        }
        foreach ($points as [$x, $y]) {
            if ($x > $source->width || $y > $source->height) {
                return get_string('error:imagepoint', 'qtype_unibio', $size + ['x' => $x, 'y' => $y]);
            }
        }
        return null;
    }
}
