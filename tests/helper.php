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

use qtype_unibio\local\json;
use qtype_unibio\local\starter;

/**
 * Test questions of the biology question type.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['gene', 'plasmid', 'anatomy', 'pathway', 'tree', 'gel', 'kinetics', 'elisa', 'clinical', 'protected', 'logged'];
    }

    /**
     * Form data of the gene question, which is the example new questions start with.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_gene(): stdClass {
        return (object)[
            'name' => 'Short gene',
            'questiontext' => ['text' => 'Transcribe and translate this gene.', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => 'Read the codons from AUG.', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'definition' => json::encode(starter::definition(), true),
            'rules' => '',
            'cascadegrading' => 1,
            'hint' => [['text' => 'RNA has U instead of T.', 'format' => FORMAT_HTML]],
        ];
    }

    /**
     * Form data of the gene question with an interaction log.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_logged(): stdClass {
        $data = $this->get_unibio_question_form_data_gene();
        $data->interactionlog = 1;
        return $data;
    }

    /**
     * Form data of a question with a plasmid map.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_plasmid(): stdClass {
        $data = $this->get_unibio_question_form_data_gene();
        $data->name = 'Plasmid map';
        $data->questiontext['text'] = 'Label the map.';
        $data->definition = json::encode(self::plasmid(), true);
        $data->cascadegrading = 0;
        $data->hint = [];
        return $data;
    }

    /**
     * Definition of a plasmid map. It is made up; region 4 crosses the origin and its label is given.
     *
     * @return array
     */
    public static function plasmid(): array {
        return [
            'mode' => 'plasmid',
            'name' => 'pDemo',
            'length_bp' => 3000,
            'features' => [
                ['label' => 'AmpR', 'start_bp' => 1600, 'end_bp' => 2460, 'direction' => 'counterclockwise', 'weight' => 2],
                ['label' => 'lacZ', 'start_bp' => 2800, 'end_bp' => 200, 'direction' => 'clockwise', 'given' => true],
                ['label' => 'ori', 'start_bp' => 800, 'end_bp' => 1400],
                ['label' => 'EcoRI', 'start_bp' => 396],
            ],
            'distractor_labels' => ['TetR', 'BamHI'],
        ];
    }

    /**
     * Form data of a question with two images.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_anatomy(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Kidney';
        $data->questiontext['text'] = 'Label the images.';
        $data->definition = json::encode(self::anatomy(), true);
        $data->negativepenalty = 0.5;
        $data->images = self::image_draft(['nephron_4x.png' => [400, 300], 'glomerulus_40x.png' => [600, 400]]);
        // Tests of the browser click positions given in pixels.
        $data->obfuscateimage = 0;
        return $data;
    }

    /**
     * Form data of a question with two images that are tilted and have a watermark.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_protected(): stdClass {
        $data = $this->get_unibio_question_form_data_anatomy();
        $data->obfuscateimage = 1;
        $data->watermark = ['code' => 1, 'username' => 1];
        return $data;
    }

    /**
     * Form data of a question with a pathway.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_pathway(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Renin pathway';
        $data->questiontext['text'] = 'Connect the hormones.';
        $data->definition = json::encode(self::pathway(), true);
        $data->negativepenalty = 0.5;
        return $data;
    }

    /**
     * Form data of a question with a tree.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_tree(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Great apes';
        $data->questiontext['text'] = 'Build the tree.';
        $data->definition = json::encode(self::tree(), true);
        $data->negativepenalty = 0.5;
        return $data;
    }

    /**
     * Form data of a question with a gel.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_gel(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Plasmid digest';
        $data->questiontext['text'] = 'Draw the bands.';
        $data->definition = json::encode(self::gel(), true);
        $data->negativepenalty = 0.5;
        return $data;
    }

    /**
     * Form data of a question with the kinetics of an enzyme.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_kinetics(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Enzyme';
        $data->questiontext['text'] = 'Find Vmax and Km.';
        $data->definition = json::encode(self::kinetics(), true);
        return $data;
    }

    /**
     * Form data of a question with the standard curve of an ELISA.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_elisa(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Antibody test';
        $data->questiontext['text'] = 'Find the concentrations.';
        $data->definition = json::encode(self::elisa(), true);
        return $data;
    }

    /**
     * Form data of a question with a patient.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_clinical(): stdClass {
        $data = $this->get_unibio_question_form_data_plasmid();
        $data->name = 'Fever';
        $data->questiontext['text'] = 'Find the cause of the fever.';
        $data->definition = json::encode(self::clinical(), true);
        $data->images = self::image_draft(['vivax_ring.png' => [300, 200], 'elisa_negative.png' => [200, 100]]);
        return $data;
    }

    /**
     * Definition of a clinical case. In alphabetical order: chest X-ray a1, HIV ELISA a2, blood smear a3; falciparum d1, vivax d2.
     *
     * @return array
     */
    public static function clinical(): array {
        return [
            'mode' => 'clinical',
            'patient_vignette' => "34-year-old with fever every 48 hours.\nReturned from a journey last week.",
            'available_assays' => [
                [
                    'assay_id' => 'thick_blood_smear',
                    'cost_points' => 0.05,
                    'reveal_text' => 'Enlarged erythrocytes with fine dots.',
                    'reveal_image' => 'vivax_ring.png',
                    'image_alt' => 'Rings in large cells',
                ],
                [
                    'assay_id' => 'elisa_hiv',
                    'label' => 'HIV ELISA',
                    'cost_points' => 0.1,
                    'reveal_text' => 'Negative, optical density < 0.08.',
                    'reveal_image' => 'elisa_negative.png',
                ],
                ['assay_id' => 'xray', 'label' => 'Chest X-ray', 'reveal_text' => 'No findings.'],
            ],
            'diagnosis_options' => ['Plasmodium vivax', 'Plasmodium falciparum', 'Trypanosoma brucei'],
            'expected_diagnosis' => 'Plasmodium vivax',
            'required_assays' => ['thick_blood_smear'],
            'diagnosis_weight' => 3,
        ];
    }

    /**
     * Definition of an anatomy task. The outlines are made up and fit the images of image_draft().
     *
     * @return array
     */
    public static function anatomy(): array {
        return [
            'mode' => 'anatomy',
            'z_stack_layers' => [
                ['layer_id' => '4x', 'filename' => 'nephron_4x.png'],
                ['layer_id' => '40x', 'filename' => 'glomerulus_40x.png', 'label' => 'Glass 2', 'alt' => 'Round tissue'],
            ],
            'entities' => [
                [
                    'label' => 'Glomerulus',
                    'z_layer' => '40x',
                    'coords' => [[200, 120], [400, 120], [400, 280], [200, 280]],
                    'weight' => 2,
                ],
                ['label' => "Bowman's capsule", 'z_layer' => '40x', 'coords' => [[150, 80], [450, 80], [450, 320], [150, 320]]],
                ['label' => 'Glomerulus', 'z_layer' => '4x', 'x' => 200, 'y' => 150, 'tolerance' => 20],
                ['label' => 'Proximal tubule', 'z_layer' => '40x', 'x' => 520, 'y' => 320, 'tolerance' => 30],
            ],
            'distractor_labels' => ['Ureter', 'Loop of Henle'],
        ];
    }

    /**
     * Definition of a strongly shortened renin pathway.
     *
     * @return array
     */
    public static function pathway(): array {
        return [
            'mode' => 'pathway',
            'entities' => [
                ['id' => 'node_renin', 'label' => 'Renin', 'x' => 120, 'y' => 120],
                ['id' => 'node_angiotensin', 'label' => 'Angiotensin II', 'x' => 420, 'y' => 120],
                ['id' => 'node_aldosterone', 'label' => 'Aldosterone', 'x' => 420, 'y' => 400],
                ['id' => 'node_insulin', 'label' => 'Insulin', 'x' => 120, 'y' => 400],
            ],
            'relations' => [
                ['from' => 'node_renin', 'to' => 'node_angiotensin', 'interaction' => 'activates'],
                ['from' => 'node_angiotensin', 'to' => 'node_aldosterone', 'interaction' => 'activates'],
                ['from' => 'node_aldosterone', 'to' => 'node_renin', 'interaction' => 'inhibits'],
            ],
            'misconceptions' => [
                ['from' => 'node_renin', 'to' => 'node_aldosterone', 'feedback' => 'Renin does not act on it directly.'],
                [
                    'from' => 'node_aldosterone',
                    'to' => 'node_renin',
                    'interaction' => 'activates',
                    'feedback' => 'It is negative feedback.',
                ],
            ],
        ];
    }

    /**
     * Definition of a tree of the great apes. In alphabetical order: gorilla 1, human 2, macaque 3, chimpanzee 4, orangutan 5.
     *
     * @return array
     */
    public static function tree(): array {
        return [
            'mode' => 'tree',
            'newick_source' => '(((Pan_troglodytes,Homo_sapiens),Gorilla_gorilla),Pongo_pygmaeus);',
            'taxa_pool' => ['Homo_sapiens', 'Macaca_mulatta'],
            'synapomorphies' => [
                ['branch_clade' => ['Homo_sapiens'], 'trait' => 'Upright walking', 'weight' => 2],
                ['branch_clade' => ['Pan_troglodytes', 'Gorilla_gorilla', 'Homo_sapiens'], 'trait' => 'African origin'],
            ],
            'distractor_labels' => ['Prehensile tail'],
        ];
    }

    /**
     * Definition of a gel. The right bands are at 94.2 and 186.2 in lane 2, and at 55.5 in lane 3.
     *
     * @return array
     */
    public static function gel(): array {
        return [
            'mode' => 'gel',
            'gel_calibration' => ['well_y' => 50, 'dye_front_y' => 550, 'bp_min' => 100, 'bp_max' => 10000],
            'lanes' => [
                ['lane_id' => 'Ladder', 'readonly' => true, 'bands_bp' => [10000, 5000, 3000, 1000, 500, 100]],
                [
                    'lane_id' => 'digest_ecori',
                    'label' => 'EcoRI',
                    'expected_bands_bp' => [1800, 4200],
                    'tolerance_px' => 10,
                    'weight' => 2,
                ],
                ['lane_id' => 'HindIII', 'readonly' => false, 'expected_bands_bp' => [6000]],
            ],
        ];
    }

    /**
     * Definition of a Michaelis-Menten task with a competitive inhibitor.
     *
     * @return array
     */
    public static function kinetics(): array {
        return [
            'mode' => 'kinetics',
            'subtype' => 'michaelis_menten',
            'x_label' => '[S] (mM)',
            'y_label' => 'v (µM/s)',
            'concentrations' => [0.5, 1, 2, 4, 8, 16],
            'curves' => [
                ['label' => 'No inhibitor', 'vmax' => 100, 'km' => 2],
                ['label' => 'Inhibitor', 'vmax' => 100, 'km' => 6, 'tolerance' => 0.2, 'weight' => 3],
            ],
        ];
    }

    /**
     * Definition of an ELISA with two samples.
     *
     * @return array
     */
    public static function elisa(): array {
        return [
            'mode' => 'kinetics',
            'subtype' => 'elisa',
            'concentrations' => [1, 5, 10, 50, 100, 500],
            'standard_curve' => ['bottom' => 0.05, 'top' => 2.5, 'ec50' => 40, 'slope' => 1.2],
            'samples' => [
                ['label' => 'Patient 1', 'concentration' => 25],
                ['label' => 'Patient 2', 'concentration' => 120, 'weight' => 3],
            ],
        ];
    }

    /**
     * Put drawn images into a new draft area of the current user.
     *
     * @param int[][] $images Width and height by file name.
     * @return int Draft area.
     */
    public static function image_draft(array $images): int {
        $draftid = file_get_unused_draft_itemid();
        foreach ($images as $name => [$width, $height]) {
            $image = imagecreatetruecolor($width, $height);
            imagefill($image, 0, 0, imagecolorallocate($image, 250, 225, 235));
            $dark = imagecolorallocate($image, 150, 60, 110);
            imagefilledellipse($image, intdiv($width, 2), intdiv($height, 2), intdiv($width, 3), intdiv($height, 3), $dark);
            ob_start();
            imagepng($image);
            self::add_draft_file($draftid, $name, ob_get_clean());
        }
        return $draftid;
    }

    /**
     * Add a file to a draft area of the current user.
     *
     * @param int $draftid Draft area.
     * @param string $name File name.
     * @param string $content Content.
     */
    public static function add_draft_file(int $draftid, string $name, string $content): void {
        global $USER;
        get_file_storage()->create_file_from_string([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => $name,
        ], $content);
    }
}
