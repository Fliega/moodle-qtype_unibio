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

use qtype_unibio\local\analysed_part;
use qtype_unibio\local\definition_check;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\image\watermark;
use qtype_unibio\local\json;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * Loads, saves, imports and exports biology questions.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio extends question_type {
    /** @var array<string, string|int|float|null> Columns of the options table with the values used when one is missing. */
    public const OPTION_FIELDS = [
        'biomode' => 'sequence',
        'canvaswidth' => 800,
        'canvasheight' => 600,
        'definition' => '',
        'rules' => null,
        'cascadegrading' => 0,
        'negativepenalty' => 0,
        'obfuscateimage' => 1,
        'watermark' => null,
        'interactionlog' => 0,
    ];

    /** @var int Largest side of the drawing area that fits into its column. */
    private const MAX_CANVAS = 99999;

    /**
     * Settings that the form offers only as a choice, made safe for the database.
     *
     * Files for import and backups can be edited by anybody. A number that is too large, or a word, would end with an error
     * of the database.
     *
     * @param array $settings Settings by column.
     * @return array The same settings with values the columns can hold.
     */
    public static function clean_settings(array $settings): array {
        foreach (['canvaswidth', 'canvasheight'] as $name) {
            $value = $settings[$name] ?? null;
            $fits = is_numeric($value) && $value >= 1 && $value <= self::MAX_CANVAS;
            $settings[$name] = $fits ? (int)$value : self::OPTION_FIELDS[$name];
        }
        foreach (['cascadegrading', 'obfuscateimage', 'interactionlog'] as $name) {
            $value = $settings[$name] ?? self::OPTION_FIELDS[$name];
            $settings[$name] = (int)(is_numeric($value) ? $value != 0 : filter_var($value, FILTER_VALIDATE_BOOLEAN));
        }
        return $settings;
    }

    #[\Override]
    public function extra_question_fields() {
        return ['qtype_unibio_options', ...array_keys(self::OPTION_FIELDS)];
    }

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        foreach (['cascadegrading', 'obfuscateimage', 'interactionlog'] as $field) {
            if (isset($fromform->$field)) {
                $this->set_default_value($field, (string)$fromform->$field);
            }
        }
        if (isset($fromform->watermark)) {
            $this->set_default_value('watermark', (string)watermark::clean($fromform->watermark));
        }
    }

    #[\Override]
    public function save_question_options($question) {
        // Imports and web services get here without the checks of the form.
        $problems = [
            ...definition_check::definition($question->definition ?? null),
            ...definition_check::rules($question->rules ?? null, $question->definition ?? null),
            ...definition_check::penalty($question->negativepenalty ?? 0),
        ];
        $draftid = (int)($question->images ?? 0);
        $problems = $problems ?: image_files::problems($question->definition, $draftid);
        if ($problems) {
            return (object)['error' => implode(' ', $problems)];
        }
        // The definition names its mode; the column is a copy for reports.
        $question->biomode = json::decode($question->definition)['mode'];
        $question->rules = trim((string)($question->rules ?? '')) === '' ? null : $question->rules;
        $question->watermark = watermark::clean($question->watermark ?? null);
        foreach (self::clean_settings(array_intersect_key((array)$question, self::OPTION_FIELDS)) as $name => $value) {
            $question->$name = $value;
        }
        parent::save_question_options($question);
        if ($draftid) {
            image_files::save($draftid, (int)$question->context->id, (int)$question->id);
        }
        $this->save_hints($question);
        return true;
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
        get_file_storage()->move_area_files_to_new_context(
            $oldcontextid,
            $newcontextid,
            image_files::COMPONENT,
            image_files::AREA,
            $questionid
        );
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
        get_file_storage()->delete_area_files($contextid, image_files::COMPONENT, image_files::AREA, $questionid);
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    #[\Override]
    public function get_possible_responses($questiondata) {
        $parts = $this->make_question($questiondata)->analyse([]);
        return array_map(static fn(analysed_part $part): array => $part->possible(), $parts);
    }

    #[\Override]
    public function break_down_stats_and_response_analysis_by_variant($questiondata) {
        // With 100 variants, each one would have only a few answers. Parts and outcomes are the same for all of them.
        return false;
    }

    #[\Override]
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $files = get_file_storage()->get_area_files(
            $question->contextid,
            image_files::COMPONENT,
            image_files::AREA,
            $question->id,
            'filename',
            false
        );
        return parent::export_to_xml($question, $format, $extra) . $format->write_files($files);
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = $this->name();
        foreach (self::OPTION_FIELDS as $field => $default) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], $default);
        }
        $question->images = $format->import_files_as_draft($format->getpath($data, ['#', 'file'], []));
        $format->import_hints($question, $data);
        return $question;
    }
}
