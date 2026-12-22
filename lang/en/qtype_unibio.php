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

$string['anatomystage'] = 'Images to label';
$string['axis:absorbance'] = 'Absorbance';
$string['axis:concentration'] = 'Concentration';
$string['axis:rate'] = 'Reaction rate';
$string['axis:substrate'] = 'Substrate concentration';
$string['band'] = '{$a->lane}, band at {$a->distance}, {$a->place}';
$string['bandat'] = '{$a->lane}, band at {$a->distance}';
$string['bandgiven'] = '{$a->size} bp (at {$a->distance})';
$string['bandremoved'] = '{$a->lane}: band at {$a->distance} removed';
$string['bandsfull'] = 'No more bands fit into this lane.';
$string['bandsize'] = '{$a->distance} (about {$a->size} bp)';
$string['basepairs'] = '{$a} bp';
$string['branchjoined'] = 'New group: {$a}';
$string['branchlist'] = 'Branches';
$string['branchstart'] = '{$a} selected. Select the branch to join it to.';
$string['branchwithtraits'] = '{$a->branch}. Traits: {$a->traits}';
$string['caption:mrna'] = 'RNA 5′';
$string['caption:polypeptide'] = 'Chain';
$string['caption:template'] = 'DNA 3′';
$string['cascadegrading'] = 'Carry errors forward';
$string['cascadegrading_help'] = 'If yes, a step that builds on an earlier one is also graded against the student\'s own earlier step, and the better score counts. A student who makes a mistake in the mRNA but translates that mRNA correctly gets full marks for the translation. Nothing is carried forward from a step that scores 0.';
$string['cell'] = '{$a->track}, position {$a->position} of {$a->count}: {$a->value}';
$string['cellempty'] = 'empty';
$string['cellplaced'] = '{$a->value} at position {$a->position}';
$string['cellremoved'] = '{$a->value} removed from position {$a->position}';
$string['chooselabel'] = 'Choose a label first.';
$string['chooseregion'] = 'The label of this region is given. Select another region.';
$string['definition'] = 'Definition (JSON)';
$string['definition_help'] = 'The task as JSON. The template strand is written from 3\' to 5\'. Each step asks for the mRNA or the chain of amino acids. Expected sequences may be left out; if they are given, they must follow from the template. With "mode": "plasmid", students label a plasmid map instead, with "anatomy" they label images, with "pathway" they connect nodes, with "tree" they build a cladogram, with "gel" they put bands into lanes, and with "kinetics" they read numbers off a diagram. The README describes all entries.';
$string['edge:activates'] = '{$a->from} activates {$a->to}';
$string['edge:inhibits'] = '{$a->from} inhibits {$a->to}';
$string['edgecancelled'] = 'Connection cancelled';
$string['edgekind'] = 'Kind of the next connection';
$string['edgekind:activates'] = 'Activates (→)';
$string['edgekind:inhibits'] = 'Inhibits (⊣)';
$string['edgelist'] = 'Connections';
$string['edgeremoved'] = 'Removed: {$a}';
$string['edgestart'] = 'Start: {$a}. Select the node it acts on.';
$string['error:allgiven'] = 'At least one feature must be left for students to label.';
$string['error:axislabel'] = '"x_label" and "y_label" must be texts of 1 to {$a} characters.';
$string['error:bandsclose'] = '{$a->lane}: the bands of {$a->large} and {$a->small} bp are only {$a->distance} apart, so one mark could count for both. The distance must be more than twice "tolerance_px".';
$string['error:branchclade'] = '"branch_clade" must list exactly the taxa behind one branch of the tree.';
$string['error:cascade'] = 'Errors can only be carried forward from an mRNA step to a later step that asks for amino acids.';
$string['error:concentrations'] = '"concentrations" must be a list of {$a->min} to {$a->max} different numbers from {$a->smallest} to {$a->largest}.';
$string['error:curve'] = 'Curve {$a->number}: {$a->problem}';
$string['error:curverange'] = '"km" must lie between the smallest and the largest concentration. Otherwise the points do not show it.';
$string['error:curves'] = '"curves" must be a list of 1 to {$a} curves.';
$string['error:curvevalues'] = '"vmax" and "km" must be numbers from {$a->min} to {$a->max}.';
$string['error:direction'] = '"direction" must be "clockwise" or "counterclockwise", and only features with "end_bp" can have one.';
$string['error:distractorcodons'] = '"distractor_codons" must be a list of three-letter names of amino acids.';
$string['error:distractorlabels'] = '"distractor_labels" must be a list of up to {$a->count} labels with up to {$a->length} characters.';
$string['error:entities'] = '"entities" must be a list of {$a->min} to {$a->max} entries.';
$string['error:entity'] = 'Entity {$a->number}: {$a->problem}';
$string['error:entityhidden'] = 'No position counts for the label "{$a}". Its area is too small or covered by smaller ones.';
$string['error:entitylayer'] = '"z_layer" must be the "layer_id" of one of the images.';
$string['error:entityshape'] = 'It needs "coords" with 3 to {$a} corners such as [120, 80], or "x", "y" and a "tolerance" of at least 1, in pixels of the image.';
$string['error:expected'] = 'The expected sequence of the step "{$a->step}" does not follow from the template. It should be {$a->expected}.';
$string['error:expectedtree'] = 'The definition needs a tree: "newick_source", or "expected_tree" with nested "children" and a "label" for each taxon.';
$string['error:feature'] = 'Feature {$a->number}: {$a->problem}';
$string['error:featurelabel'] = '"label" must be a text of 1 to {$a} characters.';
$string['error:featureposition'] = '"start_bp" and "end_bp" must be whole numbers from 1 to {$a}. Leave out "end_bp" for a single site.';
$string['error:features'] = '"features" must be a list of 1 to {$a} features.';
$string['error:featuretwice'] = 'Another feature has the same position.';
$string['error:gelcalibration'] = '"gel_calibration" needs whole numbers: "dye_front_y" must be {$a->min} to {$a->max} more than "well_y", and "bp_min" less than "bp_max", which can be up to {$a->size}.';
$string['error:given'] = '"given" must be true or false.';
$string['error:imagemissing'] = 'The image "{$a}" is missing. Upload it under exactly this name.';
$string['error:imagepoint'] = 'The position {$a->x}, {$a->y} is outside the image "{$a->name}", which has {$a->width} × {$a->height} pixels.';
$string['error:imagesize'] = 'The image "{$a->name}" is too large. Width and height can be up to {$a->max} pixels.';
$string['error:imagetype'] = 'The file "{$a->name}" is not an image of these types: {$a->types}.';
$string['error:interaction'] = '"interaction" must be "activates" or "inhibits".';
$string['error:json'] = 'This is not a JSON object, or it is too large.';
$string['error:kineticssubtype'] = '"subtype" must be "michaelis_menten" or "elisa".';
$string['error:lane'] = 'Lane {$a->number}: {$a->problem}';
$string['error:lanebands'] = '"{$a->entry}" must be a list of up to {$a->count} whole numbers from {$a->min} to {$a->max}. Only a lane with "readonly" can be empty.';
$string['error:lanelabel'] = 'It needs a "label" or a "lane_id" of 1 to {$a} characters.';
$string['error:lanes'] = '"lanes" must be a list of 1 to {$a} lanes.';
$string['error:lanesgiven'] = 'At least one lane must be left for students to fill in.';
$string['error:lanetolerance'] = '"tolerance_px" must be a number from {$a->min} to {$a->max}.';
$string['error:layer'] = 'Image {$a->number}: {$a->problem}';
$string['error:layerfilename'] = '"filename" must be the name of an uploaded file.';
$string['error:layerid'] = '"layer_id" must be unique and have 1 to {$a} characters.';
$string['error:layers'] = '"z_stack_layers" must be a list of {$a->min} to {$a->max} images.';
$string['error:layertexts'] = '"label" can have up to {$a->label} characters and "alt" up to {$a->alt}.';
$string['error:length'] = '"length_bp" must be a whole number from {$a->min} to {$a->max}.';
$string['error:minimumsimilarity'] = '"minimum_similarity" must be a number from 0 to 1.';
$string['error:misconception'] = 'Misconception {$a->number}: {$a->problem}';
$string['error:misconceptionfeedback'] = '"feedback" must be a text of 1 to {$a} characters.';
$string['error:misconceptionright'] = 'This connection is one of the right ones.';
$string['error:mode'] = '"mode" must be one of: {$a}.';
$string['error:name'] = '"name" must be a text of 1 to {$a} characters.';
$string['error:negativepenalty'] = 'Enter a number from 0 to 1.';
$string['error:newick'] = '"newick_source" must be a tree in Newick format, for example "((Pan,Homo),Gorilla);".';
$string['error:nodeid'] = '"id" must have 1 to {$a} characters.';
$string['error:nodeposition'] = '"x" and "y" must lie on the image, or within {$a->width} × {$a->height} if there is none.';
$string['error:nodetwice'] = 'Another entity has the same "id" or "label".';
$string['error:norules'] = 'Tasks of this kind have no random variants. Leave the field empty.';
$string['error:polarity'] = '"polarity" must be "5_to_3".';
$string['error:randomcodons'] = 'The rules must have the single entry "random_codons" with a whole number from {$a->min} to {$a->max}.';
$string['error:readonly'] = '"readonly" must be true or false.';
$string['error:relation'] = 'Relation {$a->number}: {$a->problem}';
$string['error:relationnodes'] = '"from" and "to" must be the ids of two different entities.';
$string['error:relations'] = '"relations" must be a list of 1 to {$a} connections, and "misconceptions" can have as many.';
$string['error:relationtwice'] = 'These entities are already connected in this direction.';
$string['error:rotation'] = '"allow_clade_rotation" can only be true. Turning a branch around does not change what a tree says.';
$string['error:sample'] = 'Sample {$a->number}: {$a->problem}';
$string['error:sampleflat'] = 'The standard curve is too flat here to read the concentration. Choose another one or a larger "tolerance".';
$string['error:samplerange'] = '"concentration" must lie between the smallest and the largest of the "concentrations".';
$string['error:samples'] = '"samples" must be a list of 1 to {$a} samples.';
$string['error:showcurve'] = '"show_curve" must be true or false.';
$string['error:standardcurve'] = '"standard_curve" needs the numbers "bottom" (0 or more), "top" (at least 0.1 more, up to {$a}), "ec50" and "slope" (0.1 to 10, or negative for a falling curve).';
$string['error:step'] = 'Step {$a->number}: {$a->problem}';
$string['error:stepid'] = '"step_id" must be unique, start with a small letter and have only small letters, digits and underscores (50 at most).';
$string['error:stepkind'] = '"kind" must be "mrna" or "polypeptide".';
$string['error:steps'] = '"steps" must be a list of 1 to {$a} steps.';
$string['error:subtype'] = '"subtype" must be "transcription_translation".';
$string['error:synapomorphies'] = '"synapomorphies" must be a list of up to {$a} traits.';
$string['error:synapomorphy'] = 'Trait {$a->number}: {$a->problem}';
$string['error:taxa'] = 'The tree must have {$a->min} to {$a->max} different taxa with names of 1 to {$a->length} characters.';
$string['error:taxapool'] = '"taxa_pool" must be a list of up to {$a->count} names with up to {$a->length} characters.';
$string['error:template'] = '"template_dna_3_to_5" must have 3 to {$a} of the bases A, C, G and T.';
$string['error:tolerance'] = '"tolerance" must be a number from {$a->min} to {$a->max}.';
$string['error:trait'] = '"trait" must be a text of 1 to {$a} characters.';
$string['error:traittwice'] = 'This trait is already in "synapomorphies" or "distractor_labels".';
$string['error:treeflat'] = 'The tree must have at least one group inside, for example (Pan,Homo) in ((Pan,Homo),Gorilla).';
$string['error:treesdiffer'] = '"expected_tree" is a different tree from "newick_source", which is {$a}.';
$string['error:uniquelabel'] = '"label" must be a text of 1 to {$a} characters that no other entry has.';
$string['error:weight'] = '"weight" must be a number above 0, up to 1000.';
$string['errorcarried'] = 'graded on the basis of your own earlier step';
$string['gelstage'] = 'Gel with the wells at the top';
$string['hint:bands'] = 'Distances from the wells, from 0 to {$a}, for example 120, 245. The scale is next to the gel.';
$string['hint:curves'] = 'Numbers in the units of the diagram. Vmax is the rate the curve approaches, and Km the concentration at half of Vmax.';
$string['hint:edges'] = 'One connection per line, with the numbers of the nodes: 1 -> 2 means that 1 activates 2, and 1 -| 2 that 1 inhibits 2.';
$string['hint:elisa'] = 'Concentrations in the unit of the diagram.';
$string['hint:mrna'] = 'Bases only, for example AUGGCU';
$string['hint:pin'] = 'Position in pixels from the left and from the top, for example 450, 300';
$string['hint:pins'] = 'Number of the image and position in pixels from the left and from the top, for example 2: 450, 300';
$string['hint:polypeptide'] = 'Three-letter codes with STOP for the stop codon, for example Met-Ala-STOP';
$string['hint:trait'] = 'The numbers of all taxa behind the branch the trait belongs on, for example 1, 3';
$string['hint:tree'] = 'The numbers of the taxa, with each group in parentheses: ((1,3),2) means that 1 and 3 are closer to each other than to 2. The order inside a group does not matter.';
$string['imagename'] = 'Image: {$a}';
$string['images'] = 'Images';
$string['images_help'] = 'Images for tasks with "mode": "anatomy" or "pathway", as PNG, JPEG or GIF files. The definition refers to them by file name. Students do not see the file names, but they can see text in the image and data stored in the file, such as a title.';
$string['joincancelled'] = 'Selection cancelled';
$string['joininside'] = 'A branch cannot be joined to a part of itself.';
$string['kineticsstage'] = 'Diagram';
$string['km'] = 'Km';
$string['labelchosen'] = 'Click the position of {$a} in the image.';
$string['labels'] = 'Labels';
$string['labelsforregion'] = 'Labels for the selected region';
$string['labelstoplace'] = 'Labels to place: {$a->count} of {$a->all}';
$string['lane'] = 'Lane {$a->number}: {$a->label}';
$string['laneempty'] = '{$a}, no bands';
$string['lanefilled'] = '{$a->lane}, bands: {$a->count}';
$string['layershown'] = 'Image {$a}';
$string['measurements'] = 'Measurements';
$string['missingbands'] = 'Missing bands ({$a})';
$string['missingedges'] = 'Missing connections ({$a})';
$string['missinggroups'] = 'Missing groups ({$a})';
$string['missinglabels'] = 'Missing labels ({$a})';
$string['missingtaxa'] = 'Missing taxa ({$a})';
$string['missingtraits'] = 'Missing traits ({$a})';
$string['negativepenalty'] = 'Deduction for wrong additions';
$string['negativepenalty_help'] = 'For anatomy, pathways, trees and gels: what a connection that does not exist, or a label, taxon, trait or band that belongs nowhere, costs. 0 means nothing, and 1 as much as an average right one earns. The grade never goes below 0. With 0, students get full marks for connecting everything with everything.';
$string['nobands'] = 'no bands';
$string['nobranch'] = 'Your tree has no branch that leads to exactly these taxa.';
$string['nodes'] = 'Nodes';
$string['partdeducted'] = '{$a}% deducted';
$string['partscore'] = '{$a}% match';
$string['pathwaystage'] = 'Pathway';
$string['pinat'] = '{$a->label}: image {$a->layer}, {$a->x} from the left, {$a->y} from the top';
$string['pinplaced'] = '{$a->label}: {$a->layer} ({$a->x}, {$a->y})';
$string['pinremoved'] = '{$a} removed';
$string['place:above'] = 'above {$a} bp';
$string['place:below'] = 'below {$a} bp';
$string['place:between'] = 'between {$a->large} and {$a->small} bp';
$string['place:level'] = 'level with {$a} bp';
$string['place:none'] = 'no ladder to compare with';
$string['plasmidmap'] = 'Plasmid map';
$string['plasmidmapof'] = 'Map of the plasmid {$a}';
$string['pleaseanswerallparts'] = 'Please answer all parts of the question.';
$string['pluginname'] = 'Biology';
$string['pluginname_help'] = 'Tasks from biology that are graded on the server. Students transcribe a DNA strand, translate the mRNA, label plasmid maps and images, connect the nodes of a pathway, build a cladogram, put bands on a gel, or read numbers off a diagram.';
$string['pluginnameadding'] = 'Adding a biology question';
$string['pluginnameediting'] = 'Editing a biology question';
$string['pluginnamesummary'] = 'Transcribe a DNA strand, translate the mRNA, label a plasmid map or an image, connect a pathway, build a cladogram, run a gel or evaluate enzyme kinetics and ELISAs, with partial credit, errors carried forward and random variants.';
$string['position:clockwise'] = '{$a}, clockwise';
$string['position:counterclockwise'] = '{$a}, counterclockwise';
$string['position:site'] = '{$a} bp';
$string['position:span'] = '{$a->start} to {$a->end} bp';
$string['privacy:preference:cascadegrading'] = 'Whether errors were carried forward in the last biology question you created.';
$string['privacy:preference:defaultmark'] = 'The default mark of the last biology question you created.';
$string['privacy:preference:penalty'] = 'The penalty for each incorrect try in the last biology question you created.';
$string['quantityempty'] = '{$a}: not set';
$string['quantityset'] = '{$a->name}: {$a->value}';
$string['region'] = 'Region {$a->number} ({$a->position})';
$string['regionempty'] = '{$a}: no label';
$string['regionlabelled'] = '{$a->region}: {$a->label}';
$string['regradetaskchanged'] = 'The task shown to students is different in this version of the question.';
$string['removeedge'] = 'Remove selected connection';
$string['removeselected'] = 'Remove selected';
$string['removetile'] = 'Remove';
$string['rightansweris'] = 'The right answer is: {$a}';
$string['rules'] = 'Random variants (JSON)';
$string['rules_help'] = 'Leave empty to give everyone the same task. {"random_codons": 6} replaces the template with a random gene of 6 codons, including the start and the stop codon. There are 100 variants, and each one is always the same. Only sequence tasks have random variants.';
$string['sample'] = '{$a->label} ({$a->axis}: {$a->level})';
$string['sequencestage'] = 'Template strand and your sequences';
$string['stagehelp'] = 'Keyboard: Tab goes to the next row or group, arrow keys move inside it, plus and minus zoom, 0 resets the zoom.';
$string['stagehelp:anatomy'] = 'Choose a label, then click its position in the image. With the keyboard, Enter on a label puts it in the middle of the image; there, the arrow keys move it, with Shift in small steps, and Delete removes it.';
$string['stagehelp:curves'] = 'Choose Vmax or Km of a curve below the diagram, then click its position in the diagram. With the keyboard, the up and down keys change the chosen number, with Shift in small steps, and Delete removes it. The curve for your numbers is drawn when both are set; it should go through the points.';
$string['stagehelp:elisa'] = 'Choose a sample below the diagram, then click its concentration in the diagram. With the keyboard, the up and down keys change the chosen number, with Shift in small steps, and Delete removes it. The dashed line shows the absorbance of the sample.';
$string['stagehelp:gel'] = 'Click in a lane to add a band there. With the keyboard, Enter on a lane adds one in the middle. On a band, the up and down keys move it, with Shift in small steps, the left and right keys go to the other bands of the lane, and Delete removes it.';
$string['stagehelp:pathway'] = 'Select the node that acts, then the node it acts on. Enter selects a node, P changes the kind of connection, and Escape cancels. On a connection, P changes its kind and Delete removes it.';
$string['stagehelp:plasmid'] = 'Select a region, then choose a label below. On a region, Enter goes through the labels, a letter picks the labels that start with it, and Delete removes the label.';
$string['stagehelp:sequence'] = 'Select a cell, then type a letter or use the tiles below. This replaces what is in the cell. Enter goes through the choices, and Delete removes a cell. To insert something in the middle, use the text field.';
$string['stagehelp:tree'] = 'Choose the taxa for the tree. Then select a branch and the branch it belongs next to; both become a group. Enter selects a branch, Escape cancels, and Delete removes a taxon or dissolves a group.';
$string['stagehelp:treetraits'] = 'Choose the taxa for the tree. Then select a branch and the branch it belongs next to; both become a group. To put a trait on the tree, choose the trait, then its branch. Enter selects a branch, Escape cancels, and Delete removes a taxon or dissolves a group.';
$string['standards'] = 'Standards';
$string['step:mrna'] = 'mRNA (5′ to 3′)';
$string['step:polypeptide'] = 'Amino acids';
$string['taskheader'] = 'Biology task';
$string['taxa'] = 'Taxa';
$string['taxatoplace'] = 'Taxa to place: {$a->count} of {$a->all}';
$string['taxonadded'] = '{$a} is on the tree';
$string['taxongroup'] = 'Group of {$a}';
$string['templatestrand'] = 'Template DNA strand (3′ to 5′)';
$string['tilesfor'] = 'Tiles for {$a}';
$string['traitchosen'] = 'Select the branch for {$a}.';
$string['traitplaced'] = '{$a->trait}: {$a->branch}';
$string['traits'] = 'Traits';
$string['traitstoplace'] = 'Traits to place: {$a->count} of {$a->all}';
$string['tree'] = 'Tree';
$string['treestage'] = 'Your tree';
$string['treeunchanged'] = 'These branches are already next to each other.';
$string['vmax'] = 'Vmax';
$string['wholetree'] = 'Whole tree';
$string['wholetreekept'] = 'The whole tree cannot be removed. Remove single taxa instead.';
$string['zoom'] = 'Zoom';
$string['zoomed'] = 'Zoom {$a}%';
$string['zoomin'] = 'Zoom in';
$string['zoomout'] = 'Zoom out';
$string['zoomreset'] = 'Reset zoom';
