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
use qtype_unibio\local\tree\newick;
use qtype_unibio\local\tree\tree_task;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\mode\tree_mode::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\newick::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\node::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\tree_answer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\tree_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\tree_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\tree_task::class)]
/**
 * Tests of the trees.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\mode\tree_mode
 * @covers     \qtype_unibio\local\tree\newick
 * @covers     \qtype_unibio\local\tree\node
 * @covers     \qtype_unibio\local\tree\tree_answer
 * @covers     \qtype_unibio\local\tree\tree_check
 * @covers     \qtype_unibio\local\tree\tree_grader
 * @covers     \qtype_unibio\local\tree\tree_task
 */
final class tree_mode_test extends \advanced_testcase {
    /**
     * Grade an answer to the great apes, or to a changed definition.
     *
     * @param string $newick Tree.
     * @param array $traits Traits by id.
     * @param float $penalty Deduction.
     * @param array|null $definition Definition.
     * @return part[]
     */
    private static function grade(string $newick, array $traits = [], float $penalty = 0.0, ?array $definition = null): array {
        $mode = new tree_mode();
        $definition ??= \qtype_unibio_test_helper::tree();
        $answer = $mode->clean_answer($definition, ['tree' => ['newick' => $newick] + $traits]);
        return $mode->grade($definition, $answer, false, $penalty);
    }

    /**
     * A tree without traits and distractors.
     *
     * @param string $newick Tree.
     * @return array Definition.
     */
    private static function plain(string $newick): array {
        return ['mode' => 'tree', 'newick_source' => $newick];
    }

    public function test_right_answer_gets_full_marks(): void {
        $mode = new tree_mode();
        $definition = \qtype_unibio_test_helper::tree();
        $right = $mode->correct_answer($definition);
        $this->assertSame(['tree' => ['newick' => '((1,(2,4)),5)', 't1' => '1, 2, 4', 't3' => '2']], $right);
        $this->assertSame(1.0, part::fraction($mode->grade($definition, $right, false, 1.0)));
        $this->assertTrue($mode->is_complete($definition, $right));
        $this->assertSame(
            '((Gorilla gorilla,(Homo sapiens,Pan troglodytes)),Pongo pygmaeus); '
                . 'African origin: Group of Gorilla gorilla, Homo sapiens, Pan troglodytes; Upright walking: Homo sapiens',
            $mode->summarise($definition, $right)
        );
        $this->assertSame(
            'Gorilla gorilla, Homo sapiens, Macaca mulatta, Pan troglodytes, Pongo pygmaeus; '
                . 'African origin, Prehensile tail, Upright walking',
            $mode->summarise_task($definition)
        );
    }

    public function test_completeness(): void {
        $mode = new tree_mode();
        $definition = \qtype_unibio_test_helper::tree();
        $traits = ['t1' => '1', 't2' => '2'];
        $complete = static fn(string $newick, array $traits): bool => $mode->is_complete(
            $definition,
            $mode->clean_answer($definition, ['tree' => ['newick' => $newick] + $traits])
        );
        $this->assertTrue($complete('((1,2),3,4)', $traits));
        $this->assertFalse($complete('(1,2,3,4)', $traits));
        $this->assertFalse($complete('((1,2),3)', $traits));
        $this->assertFalse($complete('((1,2),3,4)', ['t1' => '1']));
        $this->assertFalse($complete('', $traits));
        $this->assertFalse($mode->is_complete($definition, []));
    }

    public function test_turned_branches_are_the_same_tree(): void {
        foreach (['(5,(1,(4,2)))', '(((2,4),1),5)', '((1,(4,2)),5)'] as $newick) {
            $parts = self::grade($newick, ['t1' => '4, 1, 2', 't3' => '2'], 1.0);
            $this->assertSame(1.0, part::fraction($parts), $newick);
        }
    }

    public function test_partial_credit(): void {
        // The group 2, 4 is right, 2, 4, 5 contradicts the group 1, 2, 4, one trait is on a wrong branch and one is missing.
        $parts = self::grade('(((2,4),5),1)', ['t3' => '2, 4'], 0.5);
        $this->assertSame([
            'Group of Homo sapiens, Pan troglodytes, Pongo pygmaeus',
            'Group of Homo sapiens, Pan troglodytes',
            'Missing groups (1)',
            'Upright walking',
            'Missing traits (1)',
        ], array_column($parts, 'label'));
        $this->assertSame([0.0, 1.0, 0.0, 0.0, 0.0], array_column($parts, 'score'));
        $this->assertSame([0.0, 1.0, 1.0, 2.0, 1.0], array_column($parts, 'weight'));
        $this->assertSame(0.0, array_sum(array_column($parts, 'deduction')));
        $this->assertSame(0.2, part::fraction($parts));
    }

    public function test_distractors_are_deducted_but_do_not_spoil_groups(): void {
        $parts = self::grade('((1,((2,3),4)),5)', ['t1' => '1, 2, 3, 4', 't3' => '2', 't2' => '5'], 0.5);
        $this->assertSame(['Macaca mulatta', 'Prehensile tail'], array_column(
            array_filter($parts, static fn(part $part): bool => $part->deduction > 0),
            'label'
        ));
        // Five points in four parts; half of an average part is deducted twice.
        $this->assertSame(round((5 - 1.25) / 5, 7), part::fraction($parts));
    }

    public function test_traits_need_a_branch(): void {
        $parts = self::grade('((1,2,4),5)', ['t1' => '1, 2', 't3' => '2']);
        $feedback = array_column($parts, 'feedback', 'label');
        $this->assertStringContainsString('no branch', $feedback['African origin']);
        $this->assertSame('', $feedback['Upright walking']);
        $this->assertSame(0.6, part::fraction($parts));
    }

    public function test_groups_that_are_not_known_cost_something(): void {
        // The right tree leaves open which of a, b and c are closest. The answer decides it.
        $definition = self::plain('((a,b,c),d);');
        $this->assertSame(1.0, part::fraction(self::grade('((1,2,3),4)', [], 0.5, $definition)));
        $this->assertSame(0.5, part::fraction(self::grade('(((1,2),3),4)', [], 0.5, $definition)));
        $this->assertSame(1.0, part::fraction(self::grade('(((1,2),3),4)', [], 0.0, $definition)));
    }

    public function test_leaving_out_taxa_does_not_pay(): void {
        $definition = self::plain('((a,b),c,d);');
        $this->assertSame(1.0, part::fraction(self::grade('((1,2),3,4)', [], 0.0, $definition)));
        $parts = self::grade('((1,2),3)', [], 0.0, $definition);
        $this->assertSame(['Group of a, b', 'Missing taxa (1)'], array_column($parts, 'label'));
        $this->assertSame(0.5, part::fraction($parts));
        $this->assertSame(0.0, part::fraction(self::grade('(1,2)', [], 0.0, $definition)));
        $this->assertSame(0.0, part::fraction(self::grade('', ['t1' => '1'])));
    }

    public function test_answers_from_the_browser_are_cleaned(): void {
        $mode = new tree_mode();
        $definition = \qtype_unibio_test_helper::tree();
        $clean = static fn(mixed $fields): array => $mode->clean_answer($definition, ['tree' => $fields])['tree'] ?? [];
        $trees = [
            '((2,1' => '(1,2)',
            '1,2)),3' => '(1,2,3)',
            '(((4)))' => '4',
            '(1,1,2,9,0,99999999999999999999)' => '(1,2)',
            '(5,(),(<b>3</b>;4))' => '((3,4),5)',
        ];
        foreach ($trees as $text => $expected) {
            $this->assertSame(['newick' => $expected], $clean(['newick' => $text]), $text);
            $this->assertSame(['newick' => $expected], $clean(['newick' => $expected]), $expected);
        }
        $this->assertSame(['t1' => '1, 4'], $clean(['newick' => 'x', 't1' => '4 1,4;9', 't2' => '0', 't4' => '1']));
        $this->assertSame([], $clean(['newick' => ['1'], 't1' => ['1']]));
        $this->assertSame([], $clean('(1,2)'));
        // Deep nesting must not be a problem.
        $this->assertSame(['newick' => '1'], $clean(['newick' => str_repeat('(', 60000) . '1']));
    }

    public function test_student_view_has_no_tree(): void {
        $view = (new tree_mode())->student_view(\qtype_unibio_test_helper::tree() + ['note' => 'secret']);
        $this->assertSame(['mode', 'taxa', 'traits', 'taxoncount', 'traitcount'], array_keys($view));
        $this->assertSame([4, 2], [$view['taxoncount'], $view['traitcount']]);
        $this->assertSame(['African origin', 'Prehensile tail', 'Upright walking'], $view['traits']);
    }

    /**
     * Texts in Newick format, and the tree or null.
     *
     * @return array[]
     */
    public static function newick_provider(): array {
        return [
            'lengths, names of groups and comments' => ['[&R] ((b:0.1,a:2e-3)Group:1[x],c)Root:0 ;', '((a,b),c)'],
            'quotes' => ["('it''s, (one)','a:b');", "('a:b','it''s, (one)')"],
            'a name that looks like a group' => ["('a,b',c)", "('a,b',c)"],
            'spaces' => ["( Homo sapiens ,\n(b , a) )", '(Homo sapiens,(a,b))'],
            'group of one' => ['((a),b)', '(a,b)'],
            'one taxon' => ['a', 'a'],
            'empty' => ['', null],
            'open' => ['((a,b),c', null],
            'closed twice' => ['(a,b))', null],
            'two trees' => ['(a,b),(c,d)', null],
            'missing comma' => ['(a,b)(c,d)', null],
            'missing comma before a group' => ['(a(b,c))', null],
            'two names' => ["(a'b',c)", null],
            'missing name' => ['(a,,b)', null],
            'missing last name' => ['(a,)', null],
            'open quote' => ["('a,b)", null],
            'too long' => ['(' . str_repeat('a', 20000) . ',b)', null],
        ];
    }

    /**
     * Newick texts are read like other programs write them.
     *
     * @dataProvider newick_provider
     * @param string $text Text.
     * @param string|null $expected Tree in its standard form.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('newick_provider')]
    public function test_newick(string $text, ?string $expected): void {
        $this->assertSame($expected, newick::read($text)?->text());
    }

    public function test_nested_tree(): void {
        $definition = \qtype_unibio_test_helper::tree();
        $newick = $definition['newick_source'];
        $pair = ['children' => [['label' => 'Homo sapiens'], ['label' => 'Pan_troglodytes']]];
        $nested = ['children' => [
            ['label' => 'Pongo_pygmaeus'],
            ['children' => [$pair, ['label' => 'Gorilla_gorilla']]],
        ]];
        $this->assertSame([], definition_check::definition(json::encode(['expected_tree' => $nested] + $definition)));
        $definition = ['newick_source' => null, 'expected_tree' => $nested] + $definition;
        $this->assertSame([], definition_check::definition(json::encode($definition)));
        $this->assertSame(
            (new tree_task(['newick_source' => $newick] + $definition))->tree->text(),
            (new tree_task($definition))->tree->text()
        );
    }

    /**
     * Changes that make the example invalid.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        $twenty = array_map(static fn(int $number): array => ['trait' => "x$number"], range(1, 21));
        return [
            'no tree' => [['newick_source' => null], 'needs a tree'],
            'nested tree without names' => [['newick_source' => null, 'expected_tree' => ['children' => [[], []]]], 'needs a tree'],
            'nested tree is text' => [['newick_source' => null, 'expected_tree' => 'x'], 'needs a tree'],
            'broken tree' => [['newick_source' => '((a,b)'], '"newick_source" must'],
            'tree is a number' => [['newick_source' => 5], '"newick_source" must'],
            'two taxa' => [['newick_source' => '(a,b)'], '3 to 30 different taxa'],
            'taxon twice' => [['newick_source' => '((a_1,b),a 1)'], '3 to 30 different taxa'],
            'too many taxa' => [['newick_source' => '((a,b),' . implode(',', range(1, 29)) . ')'], '3 to 30 different taxa'],
            'empty name' => [['newick_source' => '((a,_),b)'], '3 to 30 different taxa'],
            'no group' => [['newick_source' => '(a,b,c)'], 'at least one group'],
            'other tree' => [['expected_tree' => ['label' => 'Pan']], 'a different tree'],
            'rotation' => [['allow_clade_rotation' => false], 'can only be true'],
            'pool' => [['taxa_pool' => 'Pan'], '"taxa_pool" must'],
            'empty name in pool' => [['taxa_pool' => ['_']], '"taxa_pool" must'],
            'distractors' => [['distractor_labels' => [5]], '"distractor_labels" must'],
            'traits' => [['synapomorphies' => 'x'], '"synapomorphies" must'],
            'too many traits' => [['synapomorphies' => $twenty], '"synapomorphies" must'],
            'trait' => [['synapomorphies' => [['trait' => ' ']]], '"trait" must'],
            'trait is a distractor' => [['synapomorphies' => [['trait' => 'Prehensile tail ']]], 'already in'],
            'trait twice' => [['synapomorphies' => [1 => ['trait' => 'Upright walking']]], 'already in'],
            'no branch' => [['synapomorphies' => [1 => ['branch_clade' => ['Pongo_pygmaeus']]]], '"branch_clade" must'],
            'unknown taxon' => [['synapomorphies' => [['branch_clade' => ['Pan']]]], '"branch_clade" must'],
            'branch is text' => [['synapomorphies' => [['branch_clade' => 'Homo_sapiens']]], '"branch_clade" must'],
            'weight' => [['synapomorphies' => [['weight' => 0]]], '"weight" must'],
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
        $definition = \qtype_unibio_test_helper::tree();
        $this->assertSame([], definition_check::definition(json::encode($definition)));
        $problems = definition_check::definition(json::encode(array_replace_recursive($definition, $change)));
        $this->assertCount(1, $problems);
        $this->assertStringContainsString($message, $problems[0]);
    }
}
