# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Database: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3 with PHP 8.1 or later, PostgreSQL or MariaDB, on a site that is only for testing
- The plugin in `question/type/unibio` (from Moodle 5.1 on `public/question/type/unibio`), installed under *Site
  administration > Notifications*
- *Site administration > Development > Debugging* on DEVELOPER, and `composer install` in the folder of Moodle. The
  script below needs both.
- Chrome or Firefox, and a phone or the phone view of the browser with 390 pixels width

From the folder of Moodle (below `public` from Moodle 5.1 on):

```bash
php question/type/unibio/tests/real/seed.php --students=300 --password=choose-one
```

The script takes about four and a half minutes and prints the addresses of the quizzes and the names of the people. Delete the course
afterwards to remove everything except the people.

## Test data

| Data | Content |
|---|---|
| Course | "Trial A & B: p<0.05 (biology)", six separate groups, among them `Lab "B" & <i>co</i>` |
| Students | 300, names such as `<b>Ann</b>`, D'Arcy, 李 and Мария; every fiftieth is in no group |
| `...teacher` | teacher, sees all groups |
| `...tutor` | non-editing teacher, only in `Lab "B" & <i>co</i>` |
| `...nogroup` | non-editing teacher without a group |
| Quiz "Biology: all templates" | 52 questions: one with random genes and one for each template, deferred feedback, one finished attempt per student |
| Quiz "Biology: several tries" | the same questions, "Interactive with multiple tries", two hints, penalty 1/3 |
| Answers | for each question about 40 % right, 30 % partly right, 20 % wrong, 10 % empty |

| Question | Kind and setting |
|---|---|
| 1 to 4 | sequences; 1 has a random gene for each student, 1 and 4 carry errors forward |
| 5, 6 | plasmid maps |
| 7 to 37 | labels on images; 22 "Heart" has a watermark and a deduction, 27 "Nephron" is not tilted |
| 38 to 42 | pathways; 41 has a deduction of 0.5 |
| 43 to 45 | trees; 43 has a deduction of 0.25 |
| 46, 47 | gels; 47 has a deduction of 0.5 |
| 48 to 50 | enzyme kinetics, and an ELISA with interaction log |
| 51, 52 | clinical cases; 52 has an interaction log |

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite qtype_unibio_testsuite` | no failures, no deprecations |
| One test | `vendor/bin/phpunit --filter test_a_band_exactly_at_the_edge_of_the_tolerance_counts` | no failures |
| JavaScript tests, in the folder of the plugin, Node.js 22.15 or later | `node --test 'tests/js/*.test.mjs'` | `fail 0` |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@qtype_unibio` | all scenarios pass |
| Style | `moodle-plugin-ci phpcs --max-warnings 0 question/type/unibio` | no output |
| JavaScript and styles | `npx grunt amd stylelint` in the plugin | no changes in `amd/build` |

Cases marked (automatic) are also covered by a unit, JavaScript or browser test. Try them by hand after changes to the page.

## Short round

- [ ] TP-01 Preview question 4 "Short gene". Enter `AUGCCGUACAAUGCUUAA` and `Met-Pro-Tyr-Asn-Ala-STOP`: right.
- [ ] TP-02 The same with small letters and blanks, `aug ccg uac aau gcu uaa`: right, and written in capitals after
  saving. (automatic)
- [ ] TP-03 Build the first codon with the tiles, then with the keyboard. (automatic)
- [ ] TP-04 Preview question 22 "Heart". Choose a label, click the image, move the pin with the arrow keys. (automatic)
- [ ] TP-05 Preview question 38 "Cortisol axis" and connect two nodes with the mouse. The list below follows. (automatic)
- [ ] TP-06 Preview question 43 "Great apes" and build the tree from the taxa. (automatic)
- [ ] TP-07 Preview question 46 and click into lane 3. A band appears, its place is in the field. (automatic)
- [ ] TP-08 Preview question 51 "Fever after travel", order a test, choose a diagnosis. The result of the test appears.
  (automatic)
- [ ] TP-09 Open question 43 for editing and add a taxon. The preview follows, "The task is complete." (automatic)
- [ ] TP-10 Export a question with an image as Moodle XML, import it, and preview the copy. The image is there.
- [ ] TP-11 Open an attempt with a width of 390 pixels. Only the drawings scroll sideways, not the page.
- [ ] TP-12 Look at the browser console on an attempt, a review and the form. No errors of the plugin.

## Sequences and maps, as a student

- [ ] TP-20 Question 4: `AUGCAGUACAAUGCUUAA` and the chain that belongs to it, `Met-Gln-Tyr-Asn-Ala-STOP`: 0.97, because the
  chain is graded with the own mRNA. (automatic)
- [ ] TP-21 Question 4: write T instead of U in the mRNA, `ATGCCGTACAATGCTTAA`, with the right chain: 0.86. The statistics
  name this mistake.
- [ ] TP-22 Question 4: write the mRNA from the other end, with the right chain: 0.5. The statistics report calls it "Wrong
  direction".
- [ ] TP-23 Question 1: two students have different genes. Each review shows the right answer for the own gene.
- [ ] TP-24 Question 5: choose a region and a label. Swap two labels: only these two regions are wrong.
- [ ] TP-25 Enter letters that are no bases, 5,000 letters, and only blanks. The page stays usable, the answer is wrong or
  missing.
- [ ] TP-26 Open the review of question 4 at a width of 390 pixels with the right answer shown. The mRNA and the chain wrap,
  the page does not scroll sideways.
- [ ] TP-27 Save an answer, empty it, save again, and show the response history in the preview. The emptied answer has an
  entry of its own, without `{$a}`. (automatic)
- [ ] TP-28 Put questions 4 and 43 twice each on one page and answer one of each. The others stay empty. (automatic)

## Images, pathways and trees, as a student

- [ ] TP-30 Question 22: put a pin just inside and just outside of the left atrium. Only the first one is right.
- [ ] TP-31 Question 22: the image shows a code and the username. Another student has another tilt and another code.
- [ ] TP-32 Question 38: draw one right arrow the wrong way round. It is marked as wrong direction.
- [ ] TP-33 Question 41: connect everything with everything. The deduction leaves no marks.
- [ ] TP-34 Question 43: `(((3,1),2),5)` is right, the order inside a group does not matter. `((1,3),2)` without the
  orangutan gives 0.33.
- [ ] TP-35 Question 43: add the distractor as `((((1,3),2),5),4)`: 0.88.
- [ ] TP-36 Question 44: put a trait on the right branch of a wrong tree. It is graded with the own tree.

## Gels, kinetics and cases, as a student

- [ ] TP-40 Question 46: `175` in lane 3, `175, 269` in lane 4: right. Without the second band in lane 4: 0.75.
- [ ] TP-41 Put a band exactly at the edge of the tolerance. It counts. (automatic)
- [ ] TP-42 Question 48: Vmax 100, Km 2, Vmax 100, Km 6. The curves run through the points.
- [ ] TP-43 Question 49 with a browser in German: enter `25` and `119,5`. Both are right.
- [ ] TP-44 Question 51: the right diagnosis without the required test gives 0.67, with it 1. A test that costs marks
  asks before it is ordered. (automatic)
- [ ] TP-45 Press *Order* twice quickly. The test is ordered and charged once.
- [ ] TP-46 Order tests, then reload without saving. The results are still there. (automatic)
- [ ] TP-47 Question 46: type `175.5` into lane 3. One band appears at 176, other bands of the lane stay. (automatic)
- [ ] TP-48 Question 51: close the question about the costs with *Cancel*, with Escape and with the cross. Nothing is ordered, and
  the button works again each time. (automatic)
- [ ] TP-49 Question 51: switch the network off and order a test. A plain message appears, and the order works once the network is
  back. (automatic)

## Several tries, drafts and failures

- [ ] TP-50 Quiz "several tries": answer wrongly, *Check*, read the hint, *Try again*. Right at the second try gives 0.67.
- [ ] TP-51 Enter something and reload without saving. The answer is back, with a message. (automatic)
- [ ] TP-52 Enter something, end the session (delete the cookie of the site), press *Next page*, log in again and open the
  attempt. The answer is back.
- [ ] TP-53 The same, but another student logs in at this browser and opens a biology question. Nothing of the first one
  can be seen, also not under *Application > Storage* of the developer tools.
- [ ] TP-54 End the session and order a test in question 51. The page stays with a message, the diagnosis is still chosen.
  (automatic)
- [ ] TP-55 Stop the web server and order a test. A message appears, the button can be used again.
  With a server that accepts the request but never answers, the message comes after one minute.
- [ ] TP-56 Open the attempt in two tabs, save another answer in the second one and reload the first. The saved answer is
  shown.
- [ ] TP-57 Write an mRNA on a computer and press *Next page*. Open the attempt on a phone, empty the field and press
  *Next page*. Open the page on the computer again: the field is still empty, no message. The same if nobody presses
  *Next page*, but waits until the quiz has saved the answers by itself. (automatic)
- [ ] TP-58 Submit a quiz whose review is switched off. Under *Application > Storage* of the developer tools, no copy of the
  answers is left. If the session ends before the submission, the copies go when such a question is opened again. (partly
  automatic)
- [ ] TP-59 Write an mRNA, close the browser at once, without sending, and log in again in the same browser: the text is back. It
  is the same with a clock of the computer that is three hours fast or slow all the time, and if it is set back by three
  hours before the browser is opened again. If it is put forward by more than a day, nothing comes back and no copy is left.
  (partly automatic)
- [ ] TP-67 Quiz with a time limit of 45 seconds. Let the database refuse the grade, for example with a trigger on
  `quiz_grades` that raises an error. Write an mRNA and wait until the time is up: the submission ends with an error, the
  attempt is still open, and the server has no answer. Remove the trigger, give the student more time with an override and
  open the attempt again: the answer is back, with a message. Submit it: it is on the server, no copy is left. (partly
  automatic)
- [ ] TP-68 Question with an interaction log: log out in a second tab, put the first one into the background for a few minutes,
  and log in again in the second one. The new login stays. The first tab sends its log when it is opened again. (automatic)
- [ ] TP-69 The same question while the server accepts requests but does not reply for some minutes. The log is complete
  afterwards. (automatic)

## Authoring, as a teacher

- [ ] TP-60 Open and save each of the 52 questions without a change. The XML export is the same as before, except for
  the way line ends and special characters are written.
- [ ] TP-61 Delete the cookie of the site while the form is open and change something. The form stays and says that the
  preview could not be loaded. All texts are still there. (automatic)
- [ ] TP-62 Move an area on an image with the mouse and with the arrow keys. (automatic)
- [ ] TP-63 Upload a photo taken with a phone. It is upright, and the file that students get has no camera data.
- [ ] TP-64 Name an image in the definition that is not uploaded. The form names the file.
- [ ] TP-65 Import a question with `<negativepenalty>-3</negativepenalty>`. It is refused with a message. (automatic)
- [ ] TP-66 Open the form as `...tutor`. Refused.

- [ ] TP-84 Question 48: write the concentrations as `0,5 1 2,5 4 8 16`, `0.5, 1, 2.5` and `1, 2, 5, 10`. The preview shows
  exactly these numbers. (automatic)
- [ ] TP-85 Choose another kind of task after a change, and close the question with *Cancel*, Escape and the cross. The list shows
  the old kind again. (automatic)
- [ ] TP-86 Import a file in which `canvaswidth` is `1e30` and `interactionlog` is `yes`, and restore a course with such a file.
  Both work, with usual settings. (automatic)
- [ ] TP-87 Export and import labels such as `p<0.05`, `A & B` and `<b>Ann</b>`. They are the same afterwards. (automatic)

## Reports, regrading and copies, as a teacher

- [ ] TP-70 Open Grades, Responses and Statistics. Names such as `<b>Ann</b>` appear as text.
- [ ] TP-71 Type the code of a watermark into *Find the attempt of a watermark*. As `...teacher` it names the student. As
  `...tutor` it does so only for the own group, as a student never.
- [ ] TP-72 Open the interaction log of question 49 in a review. It lists the changes with their times.
- [ ] TP-73 Regrade both quizzes without a change. No mark differs.
- [ ] TP-74 Change a tolerance of question 46 and regrade. Only marks of this question change.
- [ ] TP-75 Remove a node of question 38 and regrade. The regrade is refused with an explanation. (automatic)
- [ ] TP-76 Duplicate the quiz, back up the course with users and restore it twice. Attempts, marks and answers are the
  same. (partly automatic)
- [ ] TP-77 Reset the course with "Remove all quiz attempts". No attempts are left, the questions work.
- [ ] TP-78 Export and delete the data of one student under *Data requests*. Answers and logs are in the export.
  Afterwards the attempts of this student are gone.
- [ ] TP-79 Rename the quiz to `Cells & genes` and open the interaction log and *Find the attempt of a watermark* as
  `...teacher`. Both show the name as it was typed. (partly automatic) On Moodle 4.5, look at the gap between the field for the code and
  the button too.

## Refused access

- [ ] TP-80 Open the address of an interaction log as a student, as a tutor of another group, outside the course and
  without a login. Nobody sees it. (partly automatic)
- [ ] TP-88 Open `/question/type/unibio/trace.php` as a student, as somebody without any course and as a teacher whose only
  enrolment is suspended: no permission. Guests are asked to log in. Somebody who may see the grades of a single quiz gets the
  page. Open the question form with a role that may write questions but see no grades: the link to the page is missing.
  (partly automatic)
- [ ] TP-81 Order a test or send a log for the attempt of somebody else. Both are refused. (automatic)
- [ ] TP-82 Order a test after the quiz has closed. Refused. (automatic)
- [ ] TP-83 Send `[`, `null`, 70,000 brackets or a list instead of a text as the answer of each kind of task. The page can still be
  shown and the attempt be finished, without marks. (automatic)

## Real test

300 students, 52 questions of all eight kinds, 298 or more finished attempts per quiz.

1. Run the script. Open every report of both quizzes as teacher, tutor and the teacher without a group.
2. Answer the first quiz completely with the right answers and order the required tests. All questions are right.
3. Use each kind of task with the mouse, with the keyboard and on a phone.
4. Install the previous release, make attempts, then update. Marks, texts and summaries of the attempts are the same.
5. Regrade everything. No mark may differ.
6. Calculate some answers yourself: transcription and translation of a gene, the distance of bands from their length,
   concentrations from the standard curve.

| Measured with version 1.0.3 | Result | Limit |
|---|---|---|
| Review with 52 questions | 0.6 s, 113 database reads | 2 s |
| Editing form | 0.4 s, 185 database reads | 2 s |
| Responses report, 298 attempts on one page | 1.9 s | 5 s |
| 298 attempts with 52 answers each, submitted and graded | 122 s | 300 s |
| Regrade of 15,340 answers | 62 s, no mark changed | 240 s |
| Comparison of 7,700 marks with an own calculation | only a band exactly at the edge differed, corrected in 1.0.3 | no difference |

Moodle 5.3, PHP 8.3, PostgreSQL 18, December 2026, one computer for server, database and browser.

## Tracing a problem

- Answers are JSON in the table `question_attempt_step_data`, name `answer`. Orders of tests are kept with the first step
  of the attempt, names start with `:_unibio_`. The task and its key are in `qtype_unibio_options`.
- An image is missing: open its address. The message says whether the file, the right to see it or memory is missing.
- A mark looks wrong: compare it with the rules in [Grading](grading.md).
- The console message "not a valid selector" on attempts comes from `theme/boost/aria.js` of Moodle and has no effect.
- An order is refused: look at the time limit, the state of the attempt and the page of a quiz with sequential navigation.
- A report needs the version of the plugin, Moodle and the browser, the question as Moodle XML, the answer as text
  (*Response history* in the review), and the messages of the browser console.
