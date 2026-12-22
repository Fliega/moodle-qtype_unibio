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

$string['basepairs'] = '{$a} bp';
$string['caption:mrna'] = 'RNA 5′';
$string['caption:polypeptide'] = 'Chain';
$string['caption:template'] = 'DNA 3′';
$string['cascadegrading'] = 'Carry errors forward';
$string['cascadegrading_help'] = 'If yes, a step that builds on an earlier one is also graded against the student\'s own earlier step, and the better score counts. A student who makes a mistake in the mRNA but translates that mRNA correctly gets full marks for the translation. Nothing is carried forward from a step that scores 0.';
$string['cell'] = '{$a->track}, position {$a->position} of {$a->count}: {$a->value}';
$string['cellempty'] = 'empty';
$string['cellplaced'] = '{$a->value} at position {$a->position}';
$string['cellremoved'] = '{$a->value} removed from position {$a->position}';
$string['chooseregion'] = 'The label of this region is given. Select another region.';
$string['definition'] = 'Definition (JSON)';
$string['definition_help'] = 'The task as JSON. The template strand is written from 3\' to 5\'. Each step asks for the mRNA or the chain of amino acids. Expected sequences may be left out; if they are given, they must follow from the template. With "mode": "plasmid", students label a plasmid map instead. The README describes all entries.';
$string['error:allgiven'] = 'At least one feature must be left for students to label.';
$string['error:cascade'] = 'Errors can only be carried forward from an mRNA step to a later step that asks for amino acids.';
$string['error:direction'] = '"direction" must be "clockwise" or "counterclockwise", and only features with "end_bp" can have one.';
$string['error:distractorcodons'] = '"distractor_codons" must be a list of three-letter names of amino acids.';
$string['error:distractorlabels'] = '"distractor_labels" must be a list of up to {$a->count} labels with up to {$a->length} characters.';
$string['error:expected'] = 'The expected sequence of the step "{$a->step}" does not follow from the template. It should be {$a->expected}.';
$string['error:feature'] = 'Feature {$a->number}: {$a->problem}';
$string['error:featurelabel'] = '"label" must be a text of 1 to {$a} characters.';
$string['error:featureposition'] = '"start_bp" and "end_bp" must be whole numbers from 1 to {$a}. Leave out "end_bp" for a single site.';
$string['error:features'] = '"features" must be a list of 1 to {$a} features.';
$string['error:featuretwice'] = 'Another feature has the same position.';
$string['error:given'] = '"given" must be true or false.';
$string['error:json'] = 'This is not a JSON object, or it is too large.';
$string['error:length'] = '"length_bp" must be a whole number from {$a->min} to {$a->max}.';
$string['error:minimumsimilarity'] = '"minimum_similarity" must be a number from 0 to 1.';
$string['error:mode'] = '"mode" must be one of: {$a}.';
$string['error:name'] = '"name" must be a text of 1 to {$a} characters.';
$string['error:norules'] = 'Tasks of this kind have no random variants. Leave the field empty.';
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
$string['labelsforregion'] = 'Labels for the selected region';
$string['partscore'] = '{$a}% match';
$string['plasmidmap'] = 'Plasmid map';
$string['plasmidmapof'] = 'Map of the plasmid {$a}';
$string['pleaseanswerallparts'] = 'Please answer all parts of the question.';
$string['pluginname'] = 'Biology';
$string['pluginname_help'] = 'Tasks from biology that are graded on the server. This version offers molecular genetics: transcribe a DNA strand, translate the mRNA and label plasmid maps.';
$string['pluginnameadding'] = 'Adding a biology question';
$string['pluginnameediting'] = 'Editing a biology question';
$string['pluginnamesummary'] = 'Transcribe a DNA strand, translate the mRNA or label a plasmid map, with partial credit, errors carried forward and random variants.';
$string['position:clockwise'] = '{$a}, clockwise';
$string['position:counterclockwise'] = '{$a}, counterclockwise';
$string['position:site'] = '{$a} bp';
$string['position:span'] = '{$a->start} to {$a->end} bp';
$string['privacy:preference:cascadegrading'] = 'Whether errors were carried forward in the last biology question you created.';
$string['privacy:preference:defaultmark'] = 'The default mark of the last biology question you created.';
$string['privacy:preference:penalty'] = 'The penalty for each incorrect try in the last biology question you created.';
$string['region'] = 'Region {$a->number} ({$a->position})';
$string['regionempty'] = '{$a}: no label';
$string['regionlabelled'] = '{$a->region}: {$a->label}';
$string['regradetaskchanged'] = 'The task shown to students is different in this version of the question.';
$string['removetile'] = 'Remove';
$string['rightansweris'] = 'The right answer is: {$a}';
$string['rules'] = 'Random variants (JSON)';
$string['rules_help'] = 'Leave empty to give everyone the same task. {"random_codons": 6} replaces the template with a random gene of 6 codons, including the start and the stop codon. There are 100 variants, and each one is always the same. Plasmid maps have no random variants.';
$string['sequencestage'] = 'Template strand and your sequences';
$string['stagehelp'] = 'Keyboard: Tab goes to the next row or group, arrow keys move inside it, plus and minus zoom, 0 resets the zoom.';
$string['stagehelp:plasmid'] = 'Select a region, then choose a label below. On a region, Enter goes through the labels, a letter picks the labels that start with it, and Delete removes the label.';
$string['stagehelp:sequence'] = 'Select a cell, then type a letter or use the tiles below. This replaces what is in the cell. Enter goes through the choices, and Delete removes a cell. To insert something in the middle, use the text field.';
$string['step:mrna'] = 'mRNA (5′ to 3′)';
$string['step:polypeptide'] = 'Amino acids';
$string['taskheader'] = 'Biology task';
$string['templatestrand'] = 'Template DNA strand (3′ to 5′)';
$string['tilesfor'] = 'Tiles for {$a}';
$string['zoom'] = 'Zoom';
$string['zoomed'] = 'Zoom {$a}%';
$string['zoomin'] = 'Zoom in';
$string['zoomout'] = 'Zoom out';
$string['zoomreset'] = 'Reset zoom';
