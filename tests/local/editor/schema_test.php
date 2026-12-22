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

use qtype_unibio\local\mode\registry;
use qtype_unibio\local\starter;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\editor\schema::class)]
/**
 * Tests of the fields of the editor.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\editor\schema
 */
final class schema_test extends \basic_testcase {
    /** @var string[] Entries that are not in the form: chosen elsewhere, or with only one possible value. */
    private const NOT_IN_FORM = ['mode', 'polarity', 'subtype'];

    public function test_every_mode_has_fields(): void {
        $schema = schema::all();
        $this->assertSame(registry::names(), array_keys($schema));
        foreach ($schema as $mode => $data) {
            $this->assertNotEmpty($data['fields'], $mode);
        }
        $withimages = array_filter($schema, static fn(array $data): bool => $data['images']);
        $this->assertSame(['anatomy', 'pathway', 'clinical'], array_keys($withimages));
    }

    public function test_every_known_entry_has_a_field(): void {
        $definitions = [starter::definition()];
        foreach (['plasmid', 'anatomy', 'pathway', 'tree', 'gel', 'kinetics', 'elisa', 'clinical'] as $name) {
            $definitions[] = \qtype_unibio_test_helper::$name();
        }
        foreach (array_keys(template_library::all()) as $name) {
            $definitions[] = template_library::definition($name);
        }
        $schema = schema::all();
        foreach ($definitions as $definition) {
            $this->check_entries($definition, $schema[$definition['mode']]['fields'], $definition['mode']);
        }
    }

    /**
     * Check that each entry has a field.
     *
     * @param array $data Object of a definition.
     * @param array[] $fields Its fields.
     * @param string $path Where the object is.
     */
    private function check_entries(array $data, array $fields, string $path): void {
        $fields = array_column($fields, null, 'key');
        foreach ($data as $key => $value) {
            if (in_array($key, self::NOT_IN_FORM, true)) {
                continue;
            }
            $this->assertArrayHasKey($key, $fields, "$path: $key");
            $children = $fields[$key]['fields'] ?? null;
            if ($children !== null) {
                foreach (array_is_list($value) ? $value : [$value] as $child) {
                    $this->check_entries($child, $children, "$path: $key");
                }
            }
        }
    }
}
