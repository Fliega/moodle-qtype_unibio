# Listing for the Moodle plugins directory

## Name

UniBio: biology question type

## Short summary

Biology question type for the Moodle quiz, 4.5 to 5.3: DNA transcription and translation, anatomy labelling, plasmid maps, pathways, cladograms, gels, enzyme kinetics and clinical cases, with automatic marking and partial credit.

## Description

### One wrong base should not cost everything

A student transcribes a DNA strand of thirty bases and makes one slip. In a short answer question, the text does not match and the mark is zero. If the protein sequence is built on that mRNA, the second mark is gone as well.

UniBio compares sequences base by base. A slip costs its share. If you allow errors to be carried forward, a correct translation of the student's own mRNA still earns full marks, unless the mistake shortens the chain.

### Eight kinds of tasks

1. Transcription and translation: write the mRNA and the amino acids below a template strand
2. Labels on images: anatomy, histology or microscopy, also at several magnifications
3. Plasmid map: genes, origins and restriction sites on a ring
4. Pathway: connect nodes with activating and inhibiting arrows
5. Tree: build a cladogram and place traits on its branches
6. Gel: put the bands of a digest into lanes beside a ladder
7. Enzyme kinetics and ELISA: find Vmax and Km, or read a concentration from a standard curve
8. Clinical case: order tests for a patient, read the results and choose a diagnosis

### What earns marks

Marking is automatic for all eight. Credit is given for each correct label, connection, group, band or number, and by similarity for sequences. Wrong additions can cost marks, and so can tests in a clinical case that the patient did not need. After the quiz, the statistics show how often each known mistake was made.

### Start from a template

The plugin includes 51 templates, 31 of them with a drawing such as a cell, a nephron or a heart. They are released under CC0, so you can change and reuse them freely. The texts are in English.

1. Install the plugin under Site administration > Plugins > Install plugins. No other plugin is needed.
2. Create a question of the type Biology in a question bank.
3. Choose a template, or upload your own image and draw the areas on it.
4. Look at the preview of the student view and save.

One sequence task can produce 100 random variants from a single rule.

### For exams

The page does not contain the right answers. Students receive a copy of each image without the hidden data of the original file, slightly tilted if you wish. A watermark can show a code of the attempt or the name of the person looking at it. This discourages photos of the screen but cannot prevent them. If a connection drops, unsent answers come back when the page is opened again in the same browser tab. Try the questions on the devices of your students in a practice quiz first.

### Interaction log: check before you use it

A question can record each step of a student with its time. It is off unless the teacher turns it on, and students see a note when it is on. Administrators can forbid it for the whole site and set how long logs are kept, 180 days by default. A log shows what the browser reported and is no evidence of cheating.

### Roles and data protection

There are no new capabilities. Question authors need the usual question bank rights. Interaction logs can be read by people who may see all grades in the activity, by default teachers and managers, and separate groups are respected.

Answers and ordered tests are stored with the quiz attempt in Moodle. Interaction logs, if used, are stored by the plugin; the Privacy API exports and deletes them. All data stay on your server.

### Limits

- The Moodle app is not supported, and drawings scroll sideways on narrow screens.
- Placing labels on an image needs sight. The other drawings can be used with a keyboard and a screen reader.
- Introns, reverse strands and other genetic codes are not covered.
- Images need the GD extension of PHP, and watermarks need its FreeType support.
- Clinical cases need JavaScript and a working connection.

## Tags

biology, question type, anatomy, image labelling, genetics, DNA, medicine, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_unibio
- Documentation: https://github.com/Fliega/moodle-qtype_unibio#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_unibio/issues
