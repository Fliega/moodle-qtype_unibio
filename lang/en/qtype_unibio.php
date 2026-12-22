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

/**
 * English strings of the biology question type.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cascadegrading'] = 'Carry errors forward';
$string['cascadegrading_help'] = 'If yes, a step that builds on an earlier one is also graded against the student\'s own earlier step, and the better score counts. A student who makes a mistake in the mRNA but translates that mRNA correctly gets full marks for the translation. Nothing is carried forward from a step that scores 0.';
$string['definition'] = 'Definition (JSON)';
$string['definition_help'] = 'The task as JSON. The template strand is written from 3\' to 5\'. Each step asks for the mRNA or the chain of amino acids. Expected sequences may be left out; if they are given, they must follow from the template. The README describes all entries.';
$string['error:cascade'] = 'Errors can only be carried forward from an mRNA step to a later step that asks for amino acids.';
$string['error:expected'] = 'The expected sequence of the step "{$a->step}" does not follow from the template. It should be {$a->expected}.';
$string['error:json'] = 'This is not a JSON object, or it is too large.';
$string['error:minimumsimilarity'] = '"minimum_similarity" must be a number from 0 to 1.';
$string['error:mode'] = '"mode" must be one of: {$a}.';
$string['error:polarity'] = '"polarity" must be "5_to_3".';
$string['error:randomcodons'] = 'The rules must have the single entry "random_codons" with a whole number from {$a->min} to {$a->max}.';
$string['error:step'] = 'Step {$a->number}: {$a->problem}';
$string['error:stepid'] = '"step_id" must be unique, start with a small letter and have only small letters, digits and underscores (50 at most).';
$string['error:stepkind'] = '"kind" must be "mrna" or "polypeptide".';
$string['error:steps'] = '"steps" must be a list of 1 to {$a} steps.';
$string['error:subtype'] = '"subtype" must be "transcription_translation".';
$string['error:template'] = '"template_dna_3_to_5" must have 3 to {$a} of the bases A, C, G and T.';
$string['error:weight'] = '"weight" must be a number above 0, up to 1000.';
$string['errorcarried'] = 'graded on the basis of your own earlier step';
$string['hint:mrna'] = 'Bases only, for example AUGGCU';
$string['hint:polypeptide'] = 'Three-letter codes with STOP for the stop codon, for example Met-Ala-STOP';
$string['partscore'] = '{$a}% match';
$string['pleaseanswerallparts'] = 'Please answer all parts of the question.';
$string['pluginname'] = 'Biology';
$string['pluginname_help'] = 'Tasks from biology that are graded on the server. This version offers molecular genetics: transcribe a DNA strand and translate the mRNA.';
$string['pluginnameadding'] = 'Adding a biology question';
$string['pluginnameediting'] = 'Editing a biology question';
$string['pluginnamesummary'] = 'Transcribe a DNA strand and translate the mRNA, with partial credit, errors carried forward and random variants.';
$string['privacy:preference:cascadegrading'] = 'Whether errors were carried forward in the last biology question you created.';
$string['privacy:preference:defaultmark'] = 'The default mark of the last biology question you created.';
$string['privacy:preference:penalty'] = 'The penalty for each incorrect try in the last biology question you created.';
$string['regradetaskchanged'] = 'The task shown to students is different in this version of the question.';
$string['rightansweris'] = 'The right answer is: {$a}';
$string['rules'] = 'Random variants (JSON)';
$string['rules_help'] = 'Leave empty to give everyone the same task. {"random_codons": 6} replaces the template with a random gene of 6 codons, including the start and the stop codon. There are 100 variants, and each one is always the same.';
$string['step:mrna'] = 'mRNA (5′ to 3′)';
$string['step:polypeptide'] = 'Amino acids';
$string['taskheader'] = 'Biology task';
$string['templatestrand'] = 'Template DNA strand (3′ to 5′)';
