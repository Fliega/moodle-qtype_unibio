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

namespace qtype_unibio\local;

use core_question\statistics\responses\analyser;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(analysed_part::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\pathway\pathway_analysis::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\tree\tree_analysis::class)]
/**
 * Tests of the response analysis.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\analysed_part
 * @covers     \qtype_unibio\local\pathway\pathway_analysis
 * @covers     \qtype_unibio\local\tree\tree_analysis
 */
final class analysed_part_test extends \advanced_testcase {
    /**
     * Create a question.
     *
     * @param string $which Name of the test question.
     * @param array $data Form data to replace.
     * @return \stdClass
     */
    private function create(string $which, array $data = []): \stdClass {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        return $generator->create_question('unibio', $which, ['category' => $category->id] + $data);
    }

    /**
     * Outcomes of an answer.
     *
     * @param string $which Name of the test question.
     * @param array $answer Answer.
     * @return array<string, string|null> Ids of the outcomes by part.
     */
    private function outcomes(string $which, array $answer): array {
        $question = \question_bank::load_question($this->create($which)->id);
        return array_map(
            static fn(\question_classified_response $part): ?string => $part->responseclassid,
            $question->classify_response(['answer' => json_encode($answer)])
        );
    }

    /**
     * All kinds of tasks.
     *
     * @return array[]
     */
    public static function questions(): array {
        $names = ['gene', 'plasmid', 'anatomy', 'pathway', 'tree', 'gel', 'kinetics', 'elisa', 'clinical'];
        return array_combine($names, array_map(static fn(string $name): array => [$name], $names));
    }

    /**
     * The report knows every part and outcome, and the shares of the right answer add up.
     *
     * @dataProvider questions
     * @param string $which Name of the test question.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('questions')]
    public function test_right_answer(string $which): void {
        $record = $this->create($which);
        $question = \question_bank::load_question($record->id);
        $possible = \question_bank::get_qtype('unibio')->get_possible_responses(
            \question_bank::load_question_data($record->id)
        );
        $right = $question->classify_response($question->get_correct_response());
        $this->assertSame(array_keys($possible), array_keys($right));
        foreach ($right as $name => $part) {
            $this->assertArrayHasKey($part->responseclassid, $possible[$name]);
            $this->assertArrayHasKey('', $possible[$name]);
            $this->assertEqualsWithDelta($possible[$name][$part->responseclassid]->fraction, $part->fraction, 1e-9);
        }
        // A response alone orders no tests, so a quarter of the clinical case is missing.
        $this->assertEqualsWithDelta($which === 'clinical' ? 0.75 : 1, array_sum(array_column($right, 'fraction')), 1e-6);

        $blank = $question->classify_response([]);
        $this->assertSame(array_keys($possible), array_keys($blank));
        $this->assertSame([null], array_values(array_unique(array_column($blank, 'responseclassid'))));
    }

    public function test_sequence(): void {
        $chain = 'Met-Pro-Tyr-Asn-Ala-STOP';
        foreach (
            [
                ['AUGCCGUACAAUGCUUAA', $chain, 'right', 'right'],
                ['ATGCCGTACAATGCTTAA', '', 'thymine', 'none'],
                ['AAUUCGUAACAUGCCGUA', 'Trp', 'reversed', 'wrong'],
                ['AUGCAGUACAAUGCUUAA', 'Met-Gln-Tyr-Asn-Ala-STOP', 'close', 'carried'],
                ['GGG', 'Met-Pro', 'wrong', 'close'],
            ] as [$mrna, $given, $first, $second]
        ) {
            $answer = ['steps' => ['mrna_strand' => $mrna, 'polypeptide_chain' => $given]];
            $this->assertSame(['mrna_strand' => $first, 'polypeptide_chain' => $second], $this->outcomes('gene', $answer));
        }
    }

    public function test_labels(): void {
        $answer = ['regions' => ['r1' => 'EcoRI', 'r2' => 'TetR']];
        $this->assertSame(['1: EcoRI' => 'right', '2: ori' => 'wrong', '3: AmpR' => 'none'], $this->outcomes('plasmid', $answer));
        $answer = ['pins' => ['l1' => '2: 300, 200', 'l2' => '1: 1, 1', 'l5' => '1: 9, 9']];
        $this->assertSame([
            "Bowman's capsule" => 'elsewhere',
            'Glomerulus' => 'outside',
            'Loop of Henle' => 'unused',
            'Proximal tubule' => 'none',
            'Ureter' => 'used',
        ], $this->outcomes('anatomy', $answer));
    }

    public function test_pathway(): void {
        // Aldosterone 1, angiotensin 2, insulin 3, renin 4.
        $this->assertSame([
            'Renin -> Angiotensin II' => 'reversed',
            'Angiotensin II -> Aldosterone' => 'none',
            'Aldosterone -| Renin' => 'kind',
            'Renin -> / -| Aldosterone' => 'mistake',
            'Aldosterone -> Renin' => 'mistake',
            'extra' => 'used',
        ], $this->outcomes('pathway', ['edges' => ['list' => '2 -> 4, 1 -> 4, 4 -| 1, 3 -> 1']]));
    }

    public function test_tree(): void {
        // Gorilla 1, human 2, macaque 3, chimpanzee 4, orangutan 5.
        $answer = ['tree' => ['newick' => '((1,(2,3)),(4,5))', 't1' => '1, 2, 3', 't2' => '5', 't3' => '2']];
        $this->assertSame([
            '(Gorilla gorilla, Homo sapiens, Pan troglodytes)' => 'none',
            '(Homo sapiens, Pan troglodytes)' => 'none',
            'extra' => 'used',
            'Macaca mulatta' => 'used',
            'African origin' => 'wrong',
            'Prehensile tail' => 'used',
            'Upright walking' => 'right',
        ], $this->outcomes('tree', $answer));
    }

    public function test_numbers_and_bands(): void {
        $this->assertSame(
            ['2: EcoRI, 4200 bp' => 'right', '2: EcoRI, 1800 bp' => 'none', '3: HindIII, 6000 bp' => 'none', 'extra' => 'used'],
            $this->outcomes('gel', ['lanes' => ['n2' => '94, 300']])
        );
        $answer = ['values' => ['c1vmax' => '101', 'c1km' => '1', 'c2vmax' => '500']];
        $this->assertSame(
            ['No inhibitor vmax' => 'right', 'No inhibitor km' => 'low', 'Inhibitor vmax' => 'high', 'Inhibitor km' => 'none'],
            $this->outcomes('kinetics', $answer)
        );
    }

    public function test_names_are_short_and_different(): void {
        $parts = array_map(
            static fn(string $name): analysed_part => new analysed_part($name, 0.5, ['none' => 0]),
            [str_repeat('ä', 200), str_repeat('ä', 199) . 'b', 'a', 'a']
        );
        $names = array_keys(analysed_part::by_name($parts));
        $this->assertSame([str_repeat('ä', 90), str_repeat('ä', 90) . ' (2)', 'a', 'a (2)'], $names);
    }

    /**
     * The analysis of the question bank with several variants, stored and loaded again.
     */
    public function test_statistics(): void {
        $record = $this->create('gene', ['rules' => '{"random_codons": 6}']);
        $question = \question_bank::load_question($record->id);
        $usages = [];
        foreach ([1, 2, 3] as $variant) {
            $quba = \question_engine::make_questions_usage_by_activity('core_question_preview', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question($question);
            $quba->start_question($slot, $variant);
            $correct = $quba->get_question_attempt($slot)->get_question()->get_correct_response();
            $quba->process_action($slot, $variant === 3 ? [] : $correct);
            $quba->finish_all_questions();
            \question_engine::save_questions_usage_by_activity($quba);
            $usages[] = $quba->get_id();
        }
        $qubaids = new \qubaid_list($usages);
        $data = \question_bank::load_question_data($record->id);
        (new analyser($data))->calculate($qubaids);
        $analysis = (new analyser($data))->load_cached($qubaids, \question_attempt::LAST_TRY);
        $this->assertSame([1], $analysis->get_variant_nos());
        $part = $analysis->get_analysis_for_subpart(1, 'mrna_strand');
        $rows = $part->get_response_class('right')->data_for_question_response_table(true, 'mrna_strand');
        $this->assertCount(2, $rows);
        $this->assertEqualsWithDelta(0.5, $rows[0]->fraction, 1e-6);
        $rows = $part->get_response_class('')->data_for_question_response_table(true, 'mrna_strand');
        $this->assertEquals(1, $rows[0]->totalcount);
    }
}
