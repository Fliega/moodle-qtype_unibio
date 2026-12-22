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

namespace qtype_unibio\local\mode;

use qtype_unibio\local\definition_check;
use qtype_unibio\local\json;
use qtype_unibio\local\part;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\pathway_mode::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\pathway\edge::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\pathway\pathway_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\pathway\pathway_task::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\part::class)]
/**
 * Tests of the pathways.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\mode\pathway_mode
 * @covers     \qtype_unibio\local\pathway\edge
 * @covers     \qtype_unibio\local\pathway\pathway_check
 * @covers     \qtype_unibio\local\pathway\pathway_task
 * @covers     \qtype_unibio\local\part
 */
final class pathway_mode_test extends \advanced_testcase {
    /**
     * An answer.
     *
     * @param string $list Connections.
     * @return array
     */
    private static function answer(string $list): array {
        return ['edges' => ['list' => $list]];
    }

    public function test_right_answer_gets_full_marks(): void {
        $mode = new pathway_mode();
        $definition = \qtype_unibio_test_helper::pathway();
        // The nodes in alphabetical order: aldosterone, angiotensin II, insulin, renin.
        $right = $mode->correct_answer($definition);
        $this->assertSame(self::answer("1 -| 4\n2 -> 1\n4 -> 2"), $right);
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false, 1.0)));
        $this->assertTrue($mode->is_complete($definition, $right));
        $this->assertFalse($mode->is_complete($definition, []));
        $this->assertSame(
            'Aldosterone inhibits Renin; Angiotensin II activates Aldosterone; Renin activates Angiotensin II',
            $mode->summarise($definition, $right)
        );
        $this->assertSame('Aldosterone, Angiotensin II, Insulin, Renin', $mode->summarise_task($definition));
    }

    public function test_grading_of_wrong_edges(): void {
        $mode = new pathway_mode();
        $definition = \qtype_unibio_test_helper::pathway();
        // Right, wrong kind, and two connections that do not exist. The third right one is missing.
        $answer = self::answer("1 -> 4\n3 -> 4\n4 -> 1\n4 -> 2");
        $parts = $mode->grade($definition, $answer, false, 0.25);
        $this->assertSame([
            'Aldosterone activates Renin',
            'Insulin activates Renin',
            'Renin activates Aldosterone',
            'Renin activates Angiotensin II',
            'Missing connections (1)',
        ], array_column($parts, 'label'));
        $this->assertSame([0.0, 0.0, 0.0, 1.0, 0.0], array_column($parts, 'score'));
        $this->assertSame([1.0, 0.0, 0.0, 1.0, 1.0], array_column($parts, 'weight'));
        $this->assertSame([0.0, 0.25, 0.25, 0.0, 0.0], array_column($parts, 'deduction'));
        $this->assertSame(
            ['It is negative feedback.', '', 'Renin does not act on it directly.', '', ''],
            array_column($parts, 'feedback')
        );
        $this->assertSame(0.1666667, part::fraction($parts));
        $this->assertSame(0.3333333, part::fraction($mode->grade($definition, $answer, false)));
    }

    public function test_connecting_everything_does_not_pay(): void {
        $mode = new pathway_mode();
        $definition = \qtype_unibio_test_helper::pathway();
        $lines = [];
        foreach (range(1, 4) as $from) {
            foreach (array_diff(range(1, 4), [$from]) as $to) {
                $lines[] = "$from -> $to";
            }
        }
        $all = $mode->clean_answer($definition, self::answer(implode("\n", $lines)));
        $this->assertSame(0.0, part::fraction($mode->grade($definition, $all, false, 0.5)));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new pathway_mode();
        $definition = \qtype_unibio_test_helper::pathway();
        $clean = static fn(string $list): array => $mode->clean_answer($definition, self::answer($list));
        foreach (['', '1', '1 -> 1', '0 -> 1', '1 -> 5', '1 => 2', '1 -> 2 -> 3', "1 -> <b>\n"] as $list) {
            $this->assertSame([], $clean($list), $list);
        }
        $this->assertSame(self::answer("1 -| 2\n4 -> 3"), $clean("4→3, 1->2;1 -|2\r\nx"));
        $this->assertSame([], $mode->clean_answer($definition, ['edges' => '1 -> 2']));
        $this->assertSame([], $mode->clean_answer($definition, ['edges' => ['list' => ['1 -> 2']]]));
    }

    public function test_student_view_has_no_edges_and_ids(): void {
        $view = (new pathway_mode())->student_view(\qtype_unibio_test_helper::pathway() + ['note' => 'secret']);
        $this->assertSame(['Aldosterone', 'Angiotensin II', 'Insulin', 'Renin'], array_column($view['nodes'], 'label'));
        $text = json_encode($view);
        foreach (['node_', 'activates', 'inhibits', 'feedback', 'secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    /**
     * Changes that make the example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $nodes = '"from" and "to" must';
        return [
            'two images' => [['z_stack_layers' => [[], []]], '"z_stack_layers" must'],
            'one node' => [['entities' => null], '"entities" must'],
            'label' => [['entities' => [['label' => 5]]], '"label" must'],
            'no id' => [['entities' => [['id' => '']]], '"id" must'],
            'same id' => [['entities' => [1 => ['id' => 'node_renin']]], 'the same "id"'],
            'same label' => [['entities' => [1 => ['label' => 'Renin ']]], 'the same "id"'],
            'outside' => [['entities' => [['x' => 801]]], '"x" and "y" must'],
            'position is text' => [['entities' => [['x' => '80']]], '"x" and "y" must'],
            'no relations' => [['relations' => null], '"relations" must'],
            'unknown node' => [['relations' => [['to' => 'x']]], $nodes],
            'to itself' => [['relations' => [['to' => 'node_renin']]], $nodes],
            'kind' => [['relations' => [['interaction' => 'eats']]], '"interaction" must'],
            'weight' => [['relations' => [['weight' => -1]]], '"weight" must'],
            'twice' => [['relations' => [1 => ['from' => 'node_renin', 'to' => 'node_angiotensin']]], 'already connected'],
            'misconception nodes' => [['misconceptions' => [['from' => null]]], $nodes],
            'misconception kind' => [['misconceptions' => [['interaction' => 1]]], '"interaction" must'],
            'misconception is right' => [['misconceptions' => [1 => ['interaction' => 'inhibits']]], 'one of the right ones'],
            'no feedback' => [['misconceptions' => [['feedback' => ' ']]], '"feedback" must'],
        ];
    }

    /**
     * Each mistake is reported with its own message.
     *
     * @dataProvider broken_provider
     * @param array $change Entries of the example to replace.
     * @param string $message Part of the expected message.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_mistakes_are_named(array $change, string $message): void {
        $definition = \qtype_unibio_test_helper::pathway();
        $this->assertSame([], definition_check::definition(json::encode($definition)));
        $problems = definition_check::definition(json::encode(array_replace_recursive($definition, $change)));
        $this->assertCount(1, $problems);
        $this->assertStringContainsString($message, $problems[0]);
    }
}
