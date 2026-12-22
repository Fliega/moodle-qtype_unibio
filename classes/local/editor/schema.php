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

use qtype_unibio\local\mode\image_mode;
use qtype_unibio\local\mode\registry;

/**
 * Fields of the visual editor for each mode.
 *
 * The script builds the form from this list, so an entry of a definition needs a line here and a language string, but no code in
 * the browser. A field has a key, a type and a label. Options: "advanced" hides it behind a button, "when" shows it only if another
 * entry has a value, "help" explains it, and "source" names the list a choice comes from.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class schema {
    /**
     * The fields of all modes.
     *
     * @return array[] By name of the mode: name, whether it uses images, fields of the definition and fields of the rules.
     */
    public static function all(): array {
        $modes = [];
        foreach (registry::names() as $mode) {
            $modes[$mode] = [
                'name' => get_string('mode:' . $mode, 'qtype_unibio'),
                'images' => registry::get($mode) instanceof image_mode,
                'fields' => self::fields($mode),
                'rules' => $mode === 'sequence' ? [self::field('random_codons', 'integer', ['help' => true])] : [],
            ];
        }
        return $modes;
    }

    /**
     * The fields of a definition.
     *
     * @param string $mode Name of the mode.
     * @return array[]
     */
    private static function fields(string $mode): array {
        return match ($mode) {
            'sequence' => self::sequence(),
            'plasmid' => self::plasmid(),
            'anatomy' => self::anatomy(),
            'pathway' => self::pathway(),
            'tree' => self::tree(),
            'gel' => self::gel(),
            'kinetics' => self::kinetics(),
            'clinical' => self::clinical(),
        };
    }

    /**
     * Fields of a sequence task.
     *
     * @return array[]
     */
    private static function sequence(): array {
        $steps = ['steps', 'step_id', 'step_id'];
        return [
            self::field('template_dna_3_to_5', 'textarea', ['help' => true]),
            self::entries('steps', 10, [
                self::choice('kind', ['mrna', 'polypeptide']),
                self::field('label', 'text', [], 'name'),
                self::field('expected_sequence', 'sequence', ['help' => true]),
                self::field('cascade_from', 'ref', ['source' => $steps]),
                self::field('step_id', 'text', ['advanced' => true, 'auto' => 'step']),
                self::field('cascade_target', 'ref', ['source' => $steps, 'advanced' => true]),
                self::field('minimum_similarity', 'number', ['advanced' => true]),
                self::weight(),
            ]),
            self::field('distractor_codons', 'names', ['advanced' => true, 'help' => true]),
        ];
    }

    /**
     * Fields of a plasmid map.
     *
     * @return array[]
     */
    private static function plasmid(): array {
        return [
            self::field('name', 'text'),
            self::field('length_bp', 'integer'),
            self::entries('features', 20, [
                self::field('label', 'text'),
                self::field('start_bp', 'integer'),
                self::field('end_bp', 'integer', ['help' => true]),
                self::choice('direction', ['', 'clockwise', 'counterclockwise']),
                self::field('given', 'checkbox'),
                self::weight(),
            ]),
            self::field('distractor_labels', 'names'),
        ];
    }

    /**
     * Fields of an anatomy task.
     *
     * @return array[]
     */
    private static function anatomy(): array {
        return [
            self::images(6),
            self::entries('entities', 40, [
                self::field('label', 'text'),
                self::field('z_layer', 'ref', ['source' => ['z_stack_layers', 'layer_id', 'label']]),
                self::field('coords', 'corners', ['advanced' => true, 'help' => true]),
                self::field('x', 'number', ['advanced' => true]),
                self::field('y', 'number', ['advanced' => true]),
                self::field('tolerance', 'number', ['advanced' => true], 'radius'),
                self::weight(),
            ], 'areas'),
            self::field('distractor_labels', 'names'),
        ];
    }

    /**
     * Fields of a pathway.
     *
     * @return array[]
     */
    private static function pathway(): array {
        $nodes = ['entities', 'id', 'label'];
        return [
            self::entries('entities', 30, [
                self::field('label', 'text'),
                self::field('x', 'number', ['advanced' => true]),
                self::field('y', 'number', ['advanced' => true]),
                self::field('id', 'text', ['advanced' => true, 'auto' => 'node']),
            ], 'nodes'),
            self::entries('relations', 60, [
                self::field('from', 'ref', ['source' => $nodes]),
                self::choice('interaction', ['activates', 'inhibits']),
                self::field('to', 'ref', ['source' => $nodes]),
                self::weight(),
            ]),
            self::entries('misconceptions', 60, [
                self::field('from', 'ref', ['source' => $nodes]),
                self::choice('interaction', ['', 'activates', 'inhibits']),
                self::field('to', 'ref', ['source' => $nodes]),
                self::field('feedback', 'textarea'),
            ]),
            ['advanced' => true] + self::images(1),
        ];
    }

    /**
     * Fields of a tree.
     *
     * @return array[]
     */
    private static function tree(): array {
        return [
            self::field('newick_source', 'tree', ['replaces' => 'expected_tree']),
            self::field('taxa_pool', 'names', ['help' => true]),
            self::entries('synapomorphies', 20, [
                self::field('trait', 'text'),
                self::field('branch_clade', 'taxa', ['help' => true]),
                self::weight(),
            ]),
            self::field('distractor_labels', 'names', [], 'distractor_traits'),
        ];
    }

    /**
     * Fields of a gel.
     *
     * @return array[]
     */
    private static function gel(): array {
        return [
            self::group('gel_calibration', [
                self::field('bp_max', 'integer'),
                self::field('bp_min', 'integer'),
                self::field('well_y', 'integer', ['advanced' => true]),
                self::field('dye_front_y', 'integer', ['advanced' => true]),
            ]),
            self::entries('lanes', 12, [
                self::field('lane_id', 'text'),
                self::field('readonly', 'checkbox'),
                self::field('bands_bp', 'numbers', ['when' => ['readonly', true], 'help' => true]),
                self::field('expected_bands_bp', 'numbers', ['when' => ['readonly', false], 'help' => true]),
                self::field('label', 'text', ['advanced' => true], 'lane_label'),
                self::field('tolerance_px', 'number', ['advanced' => true]),
                self::weight(),
            ]),
        ];
    }

    /**
     * Fields of enzyme kinetics and of an ELISA.
     *
     * @return array[]
     */
    private static function kinetics(): array {
        $enzyme = ['when' => ['subtype', 'michaelis_menten']];
        $elisa = ['when' => ['subtype', 'elisa']];
        return [
            self::choice('subtype', ['michaelis_menten', 'elisa']),
            self::field('x_label', 'text'),
            self::field('y_label', 'text'),
            self::field('concentrations', 'numbers', ['help' => true]),
            $enzyme + self::entries('curves', 3, [
                self::field('label', 'text'),
                self::field('vmax', 'number'),
                self::field('km', 'number'),
                self::field('tolerance', 'number', ['advanced' => true]),
                self::weight(),
            ]),
            $elisa + self::group('standard_curve', [
                self::field('bottom', 'number'),
                self::field('top', 'number'),
                self::field('ec50', 'number'),
                self::field('slope', 'number'),
            ]),
            self::field('show_curve', 'checkbox', ['default' => true] + $elisa),
            $elisa + self::entries('samples', 10, [
                self::field('label', 'text'),
                self::field('concentration', 'number'),
                self::field('tolerance', 'number', ['advanced' => true]),
                self::weight(),
            ]),
        ];
    }

    /**
     * Fields of a clinical case.
     *
     * @return array[]
     */
    private static function clinical(): array {
        return [
            self::field('patient_vignette', 'textarea'),
            self::entries('available_assays', 20, [
                self::field('label', 'text', [], 'name'),
                self::field('reveal_text', 'textarea'),
                self::field('cost_points', 'number', ['help' => true]),
                self::field('reveal_image', 'file'),
                self::field('image_alt', 'text', [], 'alt'),
                self::field('assay_id', 'text', ['advanced' => true, 'auto' => 'test']),
                self::weight(),
            ]),
            self::field('required_assays', 'refs', ['source' => ['available_assays', 'assay_id', 'label']]),
            self::field('diagnosis_options', 'names'),
            self::field('expected_diagnosis', 'ref', ['source' => ['diagnosis_options']]),
            self::field('diagnosis_weight', 'number', ['advanced' => true]),
        ];
    }

    /**
     * The list of images.
     *
     * @param int $max Most images.
     * @return array
     */
    private static function images(int $max): array {
        return self::entries('z_stack_layers', $max, [
            self::field('filename', 'file', ['help' => true]),
            self::field('label', 'text', [], 'name'),
            self::field('alt', 'text'),
            self::field('layer_id', 'text', ['advanced' => true, 'auto' => 'image']),
        ]);
    }

    /**
     * The weight that most entries have.
     *
     * @return array
     */
    private static function weight(): array {
        return self::field('weight', 'number', ['advanced' => true]);
    }

    /**
     * A field.
     *
     * @param string $key Entry of the definition.
     * @param string $type Type, a method of the script.
     * @param array $options Options.
     * @param string $name Name of the language string if it is not that of the entry.
     * @return array
     */
    private static function field(string $key, string $type, array $options = [], string $name = ''): array {
        $name = $name ?: $key;
        if (isset($options['help'])) {
            $options['help'] = get_string('fieldhelp:' . $name, 'qtype_unibio');
        }
        return ['key' => $key, 'type' => $type, 'label' => get_string('field:' . $name, 'qtype_unibio')] + $options;
    }

    /**
     * A field with a fixed list of values.
     *
     * @param string $key Entry of the definition.
     * @param string[] $values Values; an empty one leaves the entry out.
     * @return array
     */
    private static function choice(string $key, array $values): array {
        $choices = [];
        foreach ($values as $value) {
            $choices[] = [$value, get_string("choice:$key" . ($value === '' ? '' : ":$value"), 'qtype_unibio')];
        }
        return self::field($key, 'select', ['choices' => $choices]);
    }

    /**
     * Fields that belong together.
     *
     * @param string $key Entry of the definition.
     * @param array[] $fields Fields.
     * @return array
     */
    private static function group(string $key, array $fields): array {
        return self::field($key, 'group', ['fields' => $fields]);
    }

    /**
     * A list of entries with the same fields.
     *
     * @param string $key Entry of the definition.
     * @param int $max Most entries.
     * @param array[] $fields Fields of an entry.
     * @param string $name Name of the language string if it is not that of the entry.
     * @return array
     */
    private static function entries(string $key, int $max, array $fields, string $name = ''): array {
        return self::field($key, 'list', ['max' => $max, 'fields' => $fields], $name);
    }
}
