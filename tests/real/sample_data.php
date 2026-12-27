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

use qtype_unibio\local\editor\template_library;
use qtype_unibio\local\json;

/**
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_sample_data {
    /** @var array[] Settings that differ from the usual ones, by the name of the template. */
    private const SETTINGS = [
        'short_gene' => ['cascadegrading' => 1],
        'pbr322_digest' => ['negativepenalty' => 0.5],
        'renin_angiotensin' => ['negativepenalty' => 0.5],
        'great_apes' => ['negativepenalty' => 0.25],
        'heart' => ['negativepenalty' => 0.25, 'watermark' => ['code' => 1, 'username' => 1]],
        'nephron' => ['obfuscateimage' => 0],
        'tiredness_and_pallor' => ['interactionlog' => 1],
        'elisa' => ['interactionlog' => 1],
    ];

    /**
     * Form data of the questions: one for every template of the library, and one with random genes.
     *
     * @return stdClass[]
     */
    public function forms(): array {
        $forms = [$this->form('random gene', 'short_gene', ['rules' => '{"random_codons": 12}', 'cascadegrading' => 1])];
        foreach (array_keys(template_library::all()) as $name) {
            $forms[] = $this->form(str_replace('_', ' ', $name), $name, self::SETTINGS[$name] ?? []);
        }
        return $forms;
    }

    /**
     * Form data of a question.
     *
     * @param string $title Start of the name.
     * @param string $template Name of the template.
     * @param array $settings Settings that differ from the usual ones.
     * @return stdClass
     */
    private function form(string $title, string $template, array $settings): stdClass {
        $draftid = file_get_unused_draft_itemid();
        return (object)($settings + [
            'name' => ucfirst($title) . ' "A & B" p < 0.05',
            'questiontext' => [
                'text' => "<p>Task for A &amp; B, p&lt;0.05: $title. Größe, 細胞, 🧬</p>",
                'format' => FORMAT_HTML,
            ],
            'generalfeedback' => ['text' => '<p>See chapter 3 &amp; 4.</p>', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'definition' => json::encode(template_library::take($template, $draftid), true),
            'images' => $draftid,
            'rules' => '',
            'canvaswidth' => 800,
            'canvasheight' => 600,
            'cascadegrading' => 0,
            'negativepenalty' => 0,
            'obfuscateimage' => 1,
            'watermark' => '',
            'interactionlog' => 0,
            'hint' => [
                ['text' => 'Look at the labels &amp; units.', 'format' => FORMAT_HTML],
                ['text' => 'Start again with the first field.', 'format' => FORMAT_HTML],
            ],
        ]);
    }

    /**
     * Answer of one kind to a question.
     *
     * @param qtype_unibio_question $question Question of an attempt.
     * @param string $kind One of right, partly, wrong and empty.
     * @return string[]
     */
    public function answer(qtype_unibio_question $question, string $kind): array {
        if ($kind === 'empty') {
            return ['answer' => ''];
        }
        $response = $question->get_correct_response();
        if ($kind === 'right') {
            return $response;
        }
        $answer = json::decode($response['answer']);
        $part = array_key_first($answer);
        $index = 0;
        foreach ($answer[$part] as $field => $value) {
            // Every second field stays right in answers that are partly right.
            if ($kind === 'wrong' || $index % 2 || count($answer[$part]) === 1) {
                $answer[$part][$field] = $this->spoil($part, $field, is_array($value) ? implode('-', $value) : $value, $kind);
            }
            $index++;
        }
        return ['answer' => json::encode($answer)];
    }

    /**
     * Change the right value of a field into a wrong one that can be entered.
     *
     * @param string $part Part of the answer, which tells the kind of task.
     * @param string $field Field.
     * @param string $value Right value.
     * @param string $kind "partly" or "wrong".
     * @return string
     */
    private function spoil(string $part, string $field, string $value, string $kind): string {
        $partly = $kind === 'partly';
        return match ($part) {
            'steps' => str_contains($value, '-') ? 'Trp-Trp-STOP' : ($partly ? strtr($value, 'U', 'T') : strrev($value)),
            'pins' => preg_replace('/\d+, \d+$/', '1, 1', $value),
            'edges' => $partly ? implode("\n", array_slice(explode("\n", $value), 1)) . "\n1 -| 2" : '1 -| 2',
            'tree' => $field === 'newick' ? ($partly ? '((1,2),3)' : '(1,2)') : '1',
            'lanes' => $partly ? preg_replace('/^\d+/', '1', $value) : '1',
            'values' => (string)(3 * (float)$value),
            'case' => $value === 'd1' ? 'd2' : 'd1',
            // Labels of regions: the plugin only knows its own ones.
            default => 'another label',
        };
    }
}
