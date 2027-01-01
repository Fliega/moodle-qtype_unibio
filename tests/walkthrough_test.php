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

namespace qtype_unibio;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unibio/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio_renderer::class)]
/**
 * Tests of whole attempts.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio_question
 * @covers     \qtype_unibio_renderer
 */
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    /** @var string Right mRNA of the gene question. */
    private const MRNA = 'AUGCCGUACAAUGCUUAA';

    /** @var string Right chain of the gene question. */
    private const CHAIN = 'Met-Pro-Tyr-Asn-Ala-STOP';

    /**
     * Start an attempt.
     *
     * @param string $behaviour Behaviour.
     * @param array $data Form data to replace.
     * @param int $variant Variant.
     * @param string $which Name of the test question.
     * @return \qtype_unibio_question
     */
    private function start(
        string $behaviour,
        array $data = [],
        int $variant = 1,
        string $which = 'gene'
    ): \qtype_unibio_question {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $record = $generator->create_question('unibio', $which, ['category' => $category->id] + $data);
        $question = \question_bank::load_question($record->id);
        $this->start_attempt_at_question($question, $behaviour, 10, $variant);
        return $question;
    }

    /**
     * A response.
     *
     * @param string $mrna mRNA.
     * @param string $chain Amino acids.
     * @return string[]
     */
    private function response(string $mrna, string $chain): array {
        return ['answer' => json_encode(['steps' => ['mrna_strand' => $mrna, 'polypeptide_chain' => $chain]])];
    }

    public function test_deferred_feedback(): void {
        $this->start('deferredfeedback');
        $this->check_current_state(\question_state::$todo);
        $this->render();
        $this->assertStringContainsString('TACGGCATGTTACGAATT', $this->currentoutput);
        foreach ([self::MRNA, self::CHAIN, 'expected_sequence'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->currentoutput);
        }

        $this->process_submission($this->response(self::MRNA, ''));
        $this->check_current_state(\question_state::$invalid);
        $steps = $this->get_step_count();
        // The same answer in another spelling is not saved again.
        $this->process_submission($this->response(strtolower(self::MRNA), ' '));
        $this->assertSame($steps, $this->get_step_count());

        $this->process_submission($this->response(self::MRNA, self::CHAIN));
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_state(\question_state::$gradedright);
        $this->check_current_mark(10);
        $this->assertStringContainsString(self::CHAIN, $this->get_attempt()->get_response_summary());
        $this->assertStringContainsString(self::CHAIN, $this->get_attempt()->get_right_answer_summary());
        $this->assertStringContainsString('TACGGCATGTTACGAATT', $this->get_attempt()->get_question_summary());
    }

    public function test_review_shows_carried_error(): void {
        $this->start('deferredfeedback');
        $this->process_submission($this->response('AUGCAGUACAAUGCUUAA', 'Met-Gln-Tyr-Asn-Ala-STOP'));
        $this->finish();
        $this->check_current_state(\question_state::$gradedpartial);
        $this->check_current_mark(10 * (17 / 18 + 1) / 2);
        $this->render();
        $this->assertStringContainsString(get_string('errorcarried', 'qtype_unibio'), $this->currentoutput);
        $this->assertStringContainsString('Met-Pro-Tyr-Asn-Ala-STOP', $this->currentoutput);
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    public function test_feedback_follows_the_review_options(): void {
        $this->start('deferredfeedback', [], 1, 'pathway');
        $this->process_submission(['answer' => '{"edges": {"list": "4 -> 1\n4 -> 2"}}']);
        $this->finish();
        $this->displayoptions->rightanswer = \question_display_options::HIDDEN;
        $verdict = '~<span class="(in|partially)?correct">~';
        $this->render();
        $this->assertStringContainsString('Renin does not act on it directly.', $this->currentoutput);
        $this->assertMatchesRegularExpression($verdict, $this->currentoutput);
        $this->assertStringContainsString('% match', $this->currentoutput);
        $this->assertStringContainsString('% deducted', $this->currentoutput);

        $this->displayoptions->marks = \question_display_options::MAX_ONLY;
        $this->render();
        $this->assertMatchesRegularExpression($verdict, $this->currentoutput);
        $this->assertStringNotContainsString('% match', $this->currentoutput);
        $this->assertStringNotContainsString('% deducted', $this->currentoutput);

        $this->displayoptions->correctness = \question_display_options::HIDDEN;
        $this->render();
        $this->assertStringContainsString('Renin does not act on it directly.', $this->currentoutput);
        $this->assertDoesNotMatchRegularExpression($verdict, $this->currentoutput);
        $this->assertStringNotContainsString('% match', $this->currentoutput);
        $this->assertStringNotContainsString('% deducted', $this->currentoutput);
        $this->assertStringNotContainsString('Missing connections', $this->currentoutput);
    }

    public function test_plasmid_map(): void {
        $this->start('deferredfeedback', [], 1, 'plasmid');
        $this->render();
        $this->assertStringContainsString('Region 4 (2800 to 200 bp, clockwise): <strong>lacZ</strong>', $this->currentoutput);
        $this->assertSame(3, substr_count($this->currentoutput, '<select'));
        $this->process_submission(['answer' => '{"regions": {"r1": "EcoRI", "r2": "TetR"}}']);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['answer' => '{"regions": {"r1": "EcoRI", "r2": "TetR", "r3": "AmpR"}}']);
        $this->check_current_state(\question_state::$complete);
        $this->render();
        $this->assertMatchesRegularExpression('/<option value="TetR" selected>/', $this->currentoutput);
        $this->finish();
        $this->check_current_mark(7.5);
        $this->render();
        $this->assertStringContainsString('Region 2 (800 to 1400 bp): ori', $this->currentoutput);
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    public function test_images_and_their_areas(): void {
        $question = $this->start('deferredfeedback', [], 1, 'anatomy');
        $this->render();
        $this->assertMatchesRegularExpression('~qtype_unibio/image/[^"]*/' . $question->id . '/layer2\.png~', $this->currentoutput);
        foreach (['glomerulus_40x', 'nephron_4x', '[200,120]', 'corners'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->currentoutput);
        }
        $this->process_submission(['answer' => '{"pins": {"l2": "2: 300, 200"}}']);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['answer' => '{"pins": {"l1": "2: 300, 200", "l2": "2: 300, 200", "l5": "1: 9, 9"}}']);
        $this->finish();
        // The glomerulus has half of the weight; half of an average label is deducted for the ureter.
        $this->check_current_mark(10 * (0.5 - 0.5 / 3));
        $this->displayoptions->rightanswer = \question_display_options::HIDDEN;
        $this->render();
        $this->assertStringContainsString('16.7% deducted', $this->currentoutput);
        $this->assertStringContainsString('Missing labels (1)', $this->currentoutput);
        $this->assertStringNotContainsString('corners', $this->currentoutput);
        $this->displayoptions->rightanswer = \question_display_options::VISIBLE;
        $this->render();
        $this->assertStringContainsString('corners', $this->currentoutput);
        $this->assertStringContainsString('The right answer is: Bowman', $this->currentoutput);
    }

    public function test_pathway_with_misconception(): void {
        $this->start('interactive', ['hint' => [['text' => 'Think again.', 'format' => FORMAT_HTML]]], 1, 'pathway');
        $this->render();
        $this->assertStringNotContainsString('Renin does not act on it directly.', $this->currentoutput);
        $this->process_submission(['answer' => '{"edges": {"list": "4 -> 1\n4 -> 2"}}', '-submit' => 1]);
        $this->render();
        $this->assertStringContainsString('Renin does not act on it directly.', $this->currentoutput);
        // The missing connections are counted but not named while the student can try again.
        $this->assertStringContainsString('Missing connections (2)', $this->currentoutput);
        $this->assertStringNotContainsString('Aldosterone inhibits Renin', $this->currentoutput);
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['answer' => '{"edges": {"list": "4 -> 2, 2 -> 1, 1 -| 4"}}', '-submit' => 1]);
        $this->check_current_state(\question_state::$gradedright);
    }

    public function test_tree_with_traits(): void {
        $this->start('deferredfeedback', [], 1, 'tree');
        $this->render();
        $this->assertStringContainsString('Taxa to place: 4 of 5', $this->currentoutput);
        foreach (['((1,(2,4)),5)', 'Pan_troglodytes', 'branch_clade', 'Group of'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->currentoutput);
        }
        $this->process_submission(['answer' => '{"tree": {"newick": "(1,2,4,5)", "t1": "1, 2, 4", "t3": "2"}}']);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['answer' => '{"tree": {"newick": "(5,((4,2),1))", "t1": "4, 2, 1", "t3": "2"}}']);
        $this->check_current_state(\question_state::$complete);
        $steps = $this->get_step_count();
        // Turned branches are the same tree.
        $this->process_submission(['answer' => '{"tree": {"newick": "((1,(2,4)),5)", "t1": "1,2,4", "t3": "2"}}']);
        $this->assertSame($steps, $this->get_step_count());
        $this->finish();
        $this->check_current_mark(10);
        $this->render();
        $this->assertStringContainsString(
            'The right answer is: ((Gorilla gorilla,(Homo sapiens,Pan troglodytes)),Pongo pygmaeus); African origin: Group of',
            $this->currentoutput
        );
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    public function test_gel(): void {
        $this->start('deferredfeedback', [], 1, 'gel');
        $this->render();
        $this->assertStringContainsString('Lane 1: Ladder: 10000 bp (at 0), 5000 bp (at 75)', $this->currentoutput);
        foreach (['4200', '1800', 'expected_bands_bp', 'digest_ecori'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->currentoutput);
        }
        $this->process_submission(['answer' => '{"lanes": {"n2": "94"}}']);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['answer' => '{"lanes": {"n2": "300, 94", "n3": "50"}}']);
        $this->check_current_state(\question_state::$complete);
        $steps = $this->get_step_count();
        // The order of the bands makes no difference.
        $this->process_submission(['answer' => '{"lanes": {"n2": "94 300", "n3": "50"}}']);
        $this->assertSame($steps, $this->get_step_count());
        $this->finish();
        $this->check_current_mark(5);
        $this->render();
        $this->assertStringContainsString('Missing bands (1)', $this->currentoutput);
        $this->assertStringContainsString('16.7% deducted', $this->currentoutput);
        $this->assertStringContainsString('The right answer is: Lane 2: EcoRI: 94 (about 4210 bp)', $this->currentoutput);
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    public function test_kinetics(): void {
        $this->start('deferredfeedback', [], 1, 'kinetics');
        $this->render();
        $this->assertMatchesRegularExpression('~<th scope="row">4</th>\s*<td>66\.7</td>\s*<td>40</td>~', $this->currentoutput);
        foreach (['vmax&quot;:', 'tolerance', '>100<'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->currentoutput);
        }
        $this->process_submission(['answer' => '{"values": {"c1vmax": "95", "c1km": "2"}}']);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['answer' => '{"values": {"c1vmax": "95", "c1km": "2", "c2vmax": "50", "c2km": "6"}}']);
        $this->finish();
        $this->check_current_mark(6.25);
        $this->render();
        $this->assertStringContainsString('Inhibitor: Vmax = 100', $this->currentoutput);
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    public function test_elisa(): void {
        $this->start('deferredfeedback', [], 1, 'elisa');
        $this->render();
        $this->assertStringContainsString('Patient 2 (Absorbance: 1.983)', $this->currentoutput);
        foreach (['ec50', 'slope', '>120<', 'value="25"'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->currentoutput);
        }
        $this->process_submission(['answer' => '{"values": {"s1": "24", "s2": "100"}}']);
        $this->finish();
        $this->check_current_mark(2.5);
    }

    public function test_clinical_case(): void {
        $this->start('deferredfeedback', [], 1, 'clinical');
        $this->render();
        $this->assertStringContainsString('34-year-old with fever', $this->currentoutput);
        $this->assertStringContainsString('costs 10% of the marks if it is not needed', $this->currentoutput);
        $this->process_submission(['answer' => '{"case": {"diagnosis": "d9"}}']);
        $this->check_current_state(\question_state::$todo);
        $this->process_submission(['answer' => '{"case": {"diagnosis": "d2"}}']);
        $this->check_current_state(\question_state::$complete);
        $this->render();
        $this->assertMatchesRegularExpression('/<option value="d2" selected>/', $this->currentoutput);
        $this->finish();
        $this->check_current_mark(7.5);
        $this->render();
        $this->assertStringContainsString('Missing tests (1)', $this->currentoutput);
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    public function test_labels_are_escaped(): void {
        $definition = \qtype_unibio_test_helper::plasmid();
        $definition['features'][0]['label'] = '"><i>x</i>';
        $definition['features'][1]['label'] = "'><b>y</b>";
        $this->start('deferredfeedback', ['definition' => json_encode($definition)], 1, 'plasmid');
        $this->render();
        $this->assertStringNotContainsString('<i>x', $this->currentoutput);
        $this->assertStringNotContainsString('<b>y', $this->currentoutput);
    }

    public function test_blank_and_broken_responses(): void {
        $this->start('deferredfeedback');
        $this->process_submission(['answer' => '{"steps": <script>']);
        $this->finish();
        $this->check_current_state(\question_state::$gaveup);
        $this->render();
        $this->assertStringNotContainsString('<script>', $this->currentoutput);
    }

    public function test_answers_are_escaped(): void {
        $this->start('deferredfeedback');
        $this->process_submission($this->response('"><b>x</b>', '"><i>y</i>'));
        $this->finish();
        $this->render();
        $this->assertStringNotContainsString('<b>x', $this->currentoutput);
        $this->assertStringNotContainsString('<i>y', $this->currentoutput);
    }

    public function test_interactive_with_hint(): void {
        $this->start('interactive');
        $this->process_submission($this->response('AUG', self::CHAIN) + ['-submit' => 1]);
        $this->check_current_state(\question_state::$todo);
        $this->render();
        $this->assertStringContainsString('RNA has U instead of T.', $this->currentoutput);
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission($this->response(self::MRNA, self::CHAIN) + ['-submit' => 1]);
        $this->check_current_state(\question_state::$gradedright);
        $this->check_current_mark(6.666667);
    }

    public function test_variant_survives_reload_and_changed_rules(): void {
        global $DB;
        $question = $this->start('deferredfeedback', ['rules' => '{"random_codons": 6}'], 7);
        $correct = $this->get_attempt()->get_question()->get_correct_response();
        $this->assertStringNotContainsString(self::MRNA, $correct['answer']);
        $this->process_submission($correct);
        $DB->set_field('qtype_unibio_options', 'rules', '{"random_codons": 9}', ['questionid' => $question->id]);
        \question_bank::notify_question_edited($question->id);
        \question_engine::save_questions_usage_by_activity($this->quba);
        $this->quba = \question_engine::load_questions_usage_by_activity($this->quba->get_id());
        $this->assertSame($correct, $this->get_attempt()->get_question()->get_correct_response());
        $this->finish();
        $this->check_current_mark(10);
        $this->quba->regrade_question($this->slot, true);
        $this->check_current_mark(10);
    }

    public function test_regrade_with_another_version(): void {
        $question = $this->start('deferredfeedback');
        $weights = clone $question;
        $weights->definition = str_replace('0.5', '0.7', $question->definition);
        $this->assertNull($weights->validate_can_regrade_with_other_version($question));
        $task = clone $question;
        $task->definition = str_replace('TACGGC', 'TACGGG', $question->definition);
        $this->assertNotNull($task->validate_can_regrade_with_other_version($question));
        $rules = clone $question;
        $rules->rules = '{"random_codons": 6}';
        $this->assertNotNull($rules->validate_can_regrade_with_other_version($question));
    }

    public function test_external_rendering_has_no_answers(): void {
        $question = $this->start('deferredfeedback');
        $data = $question->get_question_definition_for_external_rendering(
            $this->get_attempt(),
            new \question_display_options()
        );
        $this->assertStringNotContainsString(self::MRNA, json_encode($data));
    }

    /**
     * The attempt at the question.
     *
     * @return \question_attempt
     */
    public function test_history_of_an_emptied_answer(): void {
        $this->start('deferredfeedback');
        $this->process_submission($this->response(self::MRNA, self::CHAIN));
        $this->process_submission(['answer' => '']);
        $this->finish();
        $this->check_current_state(\question_state::$gaveup);
        $this->displayoptions->history = \question_display_options::VISIBLE;
        $this->render();
        $this->assertStringContainsString('Saved: mRNA', $this->currentoutput);
        $this->assertStringNotContainsString('{$a}', $this->currentoutput);
        $this->assertStringNotContainsString('data-qtubio-answer', $this->currentoutput);
    }

    /**
     * Kinds of tasks with the name of their answer.
     *
     * @return array
     */
    public static function kinds_provider(): array {
        return [
            'Strand' => ['gene', 'steps', 'mrna_strand'],
            'Map' => ['plasmid', 'regions', 'r1'],
            'Images' => ['anatomy', 'pins', 'l1'],
            'Pathway' => ['pathway', 'edges', 'list'],
            'Tree' => ['tree', 'tree', 'newick'],
            'Gel' => ['gel', 'lanes', 'n2'],
            'Diagram' => ['kinetics', 'values', 'c1vmax'],
            'Samples' => ['elisa', 'values', 's1'],
            'Case' => ['clinical', 'case', 'diagnosis'],
        ];
    }

    /**
     * Whatever a browser sends, the page can be shown and the attempt be finished.
     *
     * @dataProvider kinds_provider
     * @param string $which Example of the test helper.
     * @param string $name Name of the answer.
     * @param string $field Name of a field in it.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('kinds_provider')]
    public function test_manipulated_answers(string $which, string $name, string $field): void {
        $this->start('deferredfeedback', [], 1, $which);
        $values = [
            null, true, -1, 1.5, [], [[['x']]], '1e308', '-1e999', 'NAN', str_repeat('(', 3000), str_repeat('1,', 30000),
            '<script>alert(1)</script>', "\u{0}\u{202e}", '９９', '1 -> 999999999999999999999',
        ];
        $answers = ['[', '[]', '"x"', '1', 'null', '{"' . $name . '": 1}', "\xff\xfe", str_repeat('[', 70000)];
        foreach ($values as $value) {
            $answers[] = json_encode([$name => [$field => $value, 'other' => $value]]);
        }
        foreach ($answers as $answer) {
            $this->process_submission(['answer' => $answer]);
            $this->render();
            $this->assertStringNotContainsString('<script>alert', $this->currentoutput);
        }
        $this->finish();
        $this->render();
        $this->assertEqualsWithDelta(0, (float)$this->quba->get_question_mark($this->slot), 0.0001);
    }

    /**
     * The attempt at the question.
     *
     * @return \question_attempt
     */
    private function get_attempt(): \question_attempt {
        return $this->quba->get_question_attempt($this->slot);
    }
}
