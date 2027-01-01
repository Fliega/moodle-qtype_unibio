# Changelog

## 1.0.5

- *Find the attempt of a watermark* opened for every user, who then found nothing. People who may not see the grades of any
  course or activity now get the message that they have no permission, and the question form does not show them the link.
- Templates and styles name the copyright and the licence.

## 1.0.4

- Gels: a position with decimals, such as `175.5`, made all bands of the lane count as missing. It is rounded now.
- Editing form: concentrations with a decimal comma, such as `0,5 1 2,5`, were read as other numbers. They stay what was typed.
- Clinical cases: an order that the server did not answer showed a technical message such as "Failed to fetch". It is a plain
  text now. The same applies to the examples of the editing form.
- Moodle 4.5: after the question about the costs of a test was closed with Escape or the cross, the test could not be ordered any
  more. In the editing form, the list showed another kind of task than the one below it.
- Response history: an emptied answer was shown as "Saved: {$a}".
- Interaction log: a server that did not reply stopped the log until the page was left. After the end of the session, a page in the
  background no longer sends anything until somebody looks at it, because this could end a new login in another tab.
- Import and restore: settings that the database cannot hold, in a file that somebody has edited, ended with an error of the
  database. The usual settings are taken instead.

## 1.0.3

- Clinical cases: a student who ordered a test after the session had ended was sent to the login page, and answers on the page that
  were not saved yet were lost. The page now stays open with a message.
- Editing form: the same happened to authors with the next change on the form. The form now stays open too. It also stops waiting for
  a server that does not reply within a minute.
- Answers that had not reached the server were lost when a student logged in again after the end of the session, because Moodle 5.3
  empties the storage of the tab at that moment. They come back now if nothing newer has been saved. After the clock of the computer was set
  back, the time of a copy says nothing: then an answer that never arrived comes back even if something newer was saved on
  another device. The copies in the browser are deleted after submission in the same login, and with the next biology question
  that somebody opens there: those that have arrived, that are older than a day (up to two days if the clock was set back) or
  that belong to somebody else.
- An answer that a student had saved in one browser and then removed on another device came back when the first browser was used
  again. This no longer happens.
- Two Moodle sites on the same host no longer share the copies of answers and the waiting entries of the interaction log.
- Gels: a band exactly at the edge of the tolerance could count as wrong because of rounding. It counts as right now. A regrade can
  only raise marks through this.
- Review on phones: a long sequence in the line with the right answer made the page wider than the screen. It wraps now.
- Interaction log and *Find the attempt of a watermark*: an activity or course named `A & B` was shown as `A &amp; B`.
- Moodle 4.5: there is a gap again between the field for the code of a watermark and its button. The heading of the
  table with measurements is no longer larger than the question and is easier to read.

## 1.0.2

- Drawings such as plasmid maps fit into the question on wide screens. The labels at the right edge were cut off until one
  scrolled sideways.

## 1.0.1

- Security: tests of a clinical case can only be ordered while the quiz would also accept an answer. Orders are refused when the time is
  up, on earlier pages of a quiz with sequential navigation, and without the right to attempt the quiz.
- Security: the feedback on the parts of an answer follows the review options. Verdicts are shown only with *Whether correct*, and
  percentages only with *Marks*.
- Security: settings are checked when a question is restored from a backup. A definition that cannot be used is replaced by the
  example task, and the log of the restore says so.
- The interaction log has a size limit for each batch and each attempt, and refuses impossible times, which could make the report fail.
- Images above 32 megapixels, which could only come from a backup, are not drawn, and each user gets one image drawn at a time.

## 1.0.0

- Response analysis: the statistics of a quiz show for each part of a task what students did, with known mistakes in pathways and typical
  mistakes in sequences.
- Changed grading: with errors carried forward, an early stop codon in the mRNA no longer gives full marks for a very short chain. The
  score falls with the length of the chain.
- Drawings keep their contrast in the high contrast modes of the operating system.
- Fixed: tilted images were empty on servers where PHP uses the GD library of the Linux distribution, such as Ubuntu. Labels now fit
  tilted images to half a pixel, and large images are tilted faster.
- First stable version.

## 0.9.0

- Answers that did not reach the server, for example after a lost connection, are restored when the question is opened again in
  the same tab. The student gets a message.
- *Interaction log*: if a question has one, each change to the answer is recorded with its time, and students are told so. People
  who may see the grades find the log when they review the attempt. It shows the answer after each step.
- Site settings to switch logs off and to choose how long they are kept (180 days unless changed).
- Logs are part of the privacy export and are deleted with the data of a user.

## 0.8.0

- Students get a new copy of each image, without the data stored in the uploaded file.
- *Tilt images slightly*: each attempt shows the images turned by up to 1.5 degrees. Positions are converted, grading stays the same.
- *Watermark*: code of the attempt, full name, username, ID number or email address of the person looking at the image.
- New page to find the attempt that belongs to the code in a watermark.
- Photos from phones that lie on their side are turned, and positions refer to the upright photo.
- Images can have up to 16 megapixels.

## 0.7.0

- Visual editor for all kinds of tasks: fields instead of JSON, areas and nodes to drag or move with the keyboard, trees to group.
- Preview of the student view while editing, with the right answer if wanted, and a list of what is still missing.
- 51 templates to start from, 31 of them with a drawing. They are free for any use (CC0).
- The JSON fields are still there under *Edit as JSON*. Entries the editor does not know are kept.
- Drawings that scroll can be scrolled with the keyboard, also before anything is placed on them.

## 0.6.0

- New mode `clinical`: students order tests for a patient, read the results and choose a diagnosis.
- The server sends a result only after it has recorded the order. Results and their images are not in the page before.
- Tests that are not needed can cost a share of the marks. Tests the diagnosis needs earn marks.
- Each order is an entry in the Moodle log.

## 0.5.0

- New mode `gel`: students put bands into lanes next to a ladder. Fragments move by the logarithm of their size.
- New mode `kinetics`: students find Vmax and Km of up to three curves, or read samples off the standard curve of an ELISA.
- *Deduction for wrong additions* applies to bands on gels too.

## 0.4.0

- New mode `tree`: students build a cladogram from a set of taxa, with distractors, and put traits on its branches.
- Right trees are given in Newick format or as nested lists. Turned branches are the same tree.
- Credit for each right group and each trait. *Deduction for wrong additions* applies to trees too.

## 0.3.0

- New mode `anatomy`: students put labels on uploaded images. Areas are polygons or circles, on up to 6 images.
- New mode `pathway`: students connect nodes with activating and inhibiting edges, with feedback on known mistakes.
- New setting *Deduction for wrong additions* for both modes.
- Images are delivered under neutral names and are part of backups and Moodle XML.
- Files in hints are now moved and deleted together with the question.

## 0.2.0

- Drawing of the template with the student's strands base by base below it, and tiles for bases and amino acids.
- Amino acid tiles: all of them, or the right ones mixed with the distractors in `distractor_codons`.
- New mode `plasmid`: students label genes, origins and restriction sites on a plasmid map, with distractors.
- Drawings can be used with the keyboard alone, zoomed to 300%, and read with a screen reader.
- `distractor_codons` is checked before saving. Before, it was accepted and ignored.

## 0.1.0

First version, for testing only.

- New question type for biology tasks, defined in JSON and graded on the server.
- Molecular genetics: students transcribe a template strand and translate the mRNA.
- Partial credit by edit distance, with a weight and a minimum similarity for each step.
- Errors carried forward: a chain translated correctly from the student's own mRNA gets full marks.
- 100 random variants per question from one rule.
- Expected sequences are checked against the template before a question is saved.
- Backup, restore, Moodle XML import and export, hints and all standard question behaviours.
