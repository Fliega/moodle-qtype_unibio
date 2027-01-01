# UniBio: reference

## Features

### Kinds of tasks

- **Transcription and translation:** students see a template DNA strand and write the mRNA and the amino acids, by
  typing, with tiles or with the keyboard. The strands are drawn base below base.
- **Plasmid maps:** labels for genes, origins and restriction sites on a ring, with distractors
- **Anatomy and microscopy:** labels on images, which can show several magnifications
- **Pathways:** nodes connected with activating and inhibiting edges, with feedback on known mistakes
- **Trees:** cladograms with traits on their branches. Turned branches make no difference.
- **Gels:** bands of a digest in lanes next to a ladder, on a logarithmic scale
- **Kinetics:** Vmax and Km from measured points, or concentrations from the standard curve of an ELISA
- **Clinical cases:** students order tests for a patient, read the results and choose a diagnosis. Tests that are not
  needed can cost marks.

### Grading and analysis

- Partial credit by edit distance for sequences, and for each label, connection, group, band and number
- Errors carried forward, if set: a correct translation of the student's own wrong mRNA earns full marks, unless the
  mistake makes the chain shorter
- Response analysis in the quiz statistics, with the frequency of known mistakes

### Authoring

- Visual editor with fields, areas to drag on the image, and a preview of the student view
- 51 templates, 31 of them with a drawing, free for any use (CC0)
- 100 random variants of a sequence task from one rule; a variant is always the same gene
- Expected sequences are checked against the template strand before a question is saved

### Exams

- The page contains the task and the choices, but not which of them is right
- Students get a copy of each image without hidden data, slightly tilted if wanted, with an optional watermark
- Answers that did not reach the server come back when the page is opened again in the same browser
- Optional interaction log of each step of a student

## Compatibility

| | |
| --- | --- |
| Component | `qtype_unibio` |
| Install path | `question/type/unibio` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.5 (stable) |
| Dependencies | None |

Images are drawn with the GD extension of PHP. Watermarks need GD with FreeType, and photos that phones store on their
side need the `exif` extension.

## Configuration

*Site administration > Plugins > Question types > Biology*

| Setting | Default | Purpose |
| --- | --- | --- |
| Allow interaction logs | On | Teachers can choose in each question to record the steps of students. If off, nothing is recorded. |
| Keep interaction logs for | 180 days | Older logs are deleted once a day. With 0, a log is kept as long as the attempt. |

Settings of each question:

| Setting | Default | Purpose |
| --- | --- | --- |
| Carry errors forward | No | Grades a chain also against the student's own mRNA |
| Deduction for wrong additions | 0.5 | Cost of a distractor or a wrong addition, as a share of an average right one |
| Interaction log | No | Records each change with its time; students see a note |
| Tilt images slightly | Yes | Turns images by 0.5 to 1.5 degrees in each attempt |
| Watermark | None | Code of the attempt, full name, username, ID number or email address of the person looking at the image |

## Web services

The question itself and its editing form use these functions. They are available to AJAX requests of the site.

| Function | Purpose |
| --- | --- |
| `qtype_unibio_preview_task` | Check a definition and show the task, for authors |
| `qtype_unibio_use_template` | Copy a template into a question, for authors |
| `qtype_unibio_order_result` | Order a test in a clinical case and return its result |
| `qtype_unibio_log_actions` | Store the steps of a student if the question has an interaction log |

## Security and privacy

- The plugin defines no capabilities. Authors need the right to add or edit questions. Interaction logs and the search
  for the attempt of a watermark need `moodle/grade:viewall` in the activity and respect groups.
- Answers are stored by the question engine of Moodle, which also exports and deletes them. The plugin itself remembers
  the settings a teacher used last.
- Tests ordered in a clinical case are stored with the attempt in the question engine, and each order is an entry in the
  Moodle log.
- An interaction log stores what the student did and when, with the user, the attempt and the time of receipt. These
  data are part of the privacy export, are deleted with the data of the user, and are deleted by a daily task when they
  are too old or the attempt is gone.
- The browser keeps a copy of each answer, in the session storage of the tab and in IndexedDB, in case it cannot be
  sent. A copy is deleted as soon as the quiz has saved the answer automatically, after the quiz was submitted in the
  same login, and whenever a biology question is opened: copies of answers that have arrived there, copies of finished
  attempts, copies older than one day (up to two days if the clock of the computer was set back), and copies of other users. If no such question is opened again in this browser, a
  copy stays until its data is cleared. On shared computers, let students use guest or exam accounts that are cleaned
  after use.
- A watermark can show the name, username, ID number or email address of the person who looks at an image, if the
  teacher chooses this. The image is drawn for each request and not stored.
- Neither tilting nor a watermark can prevent photos of the screen, and an interaction log proves nothing: it is what
  the browser reported.

## Backup and restore

Questions with their images are part of course backups and of Moodle XML. Interaction logs are not. The code of an
attempt in a watermark changes when a course is restored.

## Accessibility

Everything in a drawing can be done with the keyboard or in ordinary form fields, and is announced to screen readers.
Placing labels on images needs sight, because the keyboard and the fields work with positions in pixels.

## Known limitations

- The Moodle App is not supported.
- The visual editor needs JavaScript; without it, the form shows the JSON fields. The editor has no undo: leaving the
  form without saving goes back to the saved question.
- For random variants, the preview shows only the first one.
- On narrow screens the drawings scroll sideways.
- Without the `exif` extension of PHP, photos stored on their side have to be turned and saved in an image editor before
  positions are measured.
- In watermarks, names in scripts such as Arabic, Hebrew or Chinese are replaced by the code of the attempt.
- Large photos cost the server time and memory in each attempt. Images of up to 2000 pixels per side are enough for most
  tasks.
- Gels show positions only, not the brightness of bands. Points of kinetics tasks follow the curve exactly, without
  scatter.
- Clinical cases need JavaScript and a connection to order tests. *Fill in correct responses* in the preview sets the
  diagnosis but orders nothing. With several tries, regrading applies all orders to every try, so a grade can change.
- One attempt at a question can have up to 1000 batches in the interaction log, normally one for each minute with
  changes, and up to 5 million characters. After that, nothing more is recorded.
- Answers changed in a page that is outdated, because the attempt was continued elsewhere, are not saved by Moodle and may be
  lost.
- If the server takes more than 30 seconds to answer an automatic save, an answer changed in the meantime may not come back
  after a lost connection. The same can happen if the clock of the computer is put forward before the page is opened again.
- After the clock of the computer was set back, an older answer that never arrived can replace something newer that was saved
  on another device. The question says that it has restored an answer.
- Introns, reverse strands and other genetic codes are not supported.
- The templates are public, with their answers, and their texts are in English.
