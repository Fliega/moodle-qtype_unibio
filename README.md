# UniBio (qtype_unibio)

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)

A Moodle question type for biology tasks, graded on the server with partial credit. It needs no other services and makes
no calls to other sites, so it also works in Safe Exam Browser.

It offers molecular genetics, plasmid maps, labels on images, pathways, trees, gels, enzyme kinetics and clinical cases. Before
an exam, try your questions in a practice quiz on the devices your students use.

| | |
| --- | --- |
| ![Drawing of a nephron with labels](docs/screenshots/anatomy.png) | ![Pathway with activating and inhibiting arrows](docs/screenshots/pathway.png) |
| ![Strands of DNA, mRNA and amino acids in columns](docs/screenshots/sequence.png) | ![Gel with a ladder and bands](docs/screenshots/gel.png) |
| ![Tree of vertebrates with traits on its branches](docs/screenshots/tree.png) | ![Points and curves of an enzyme with and without inhibitor](docs/screenshots/kinetics.png) |

## What it does

- **Transcription and translation:** students see a template DNA strand and write the mRNA and the amino acids.
- **Drawing and tiles:** the strands are drawn base below base. Students type, use tiles or use the keyboard.
- **Plasmid maps:** students label genes, origins and restriction sites on a ring, with distractors among the labels.
- **Anatomy and microscopy:** students put labels on images, which can show several magnifications.
- **Pathways:** students connect nodes with activating and inhibiting edges, with your feedback on known mistakes.
- **Trees:** students build a cladogram and put traits on its branches. Turned branches make no difference.
- **Gels:** students put the bands of a digest into lanes next to a ladder, on a logarithmic scale.
- **Kinetics:** students find Vmax and Km from measured points, or read concentrations off the standard curve of an ELISA.
- **Clinical cases:** students order tests for a patient, read the results and choose a diagnosis. Needless tests can cost marks.
- **Partial credit:** each step is compared by edit distance, so one wrong or missing base costs little.
- **Errors carried forward:** if set, a student who makes a mistake in the mRNA but translates that mRNA correctly gets
  full marks for the translation, unless the mistake makes the chain shorter.
- **Random variants:** one rule gives 100 different genes of the length you choose. A variant is always the same gene.
- **Checked answer keys:** a question cannot be saved with an expected sequence that does not follow from the template.
- **No answers in the page:** the browser gets the task and the tiles to choose from, but not which one is right.
- **Protected images:** students get a copy without hidden data, slightly tilted if wanted, with an optional watermark.
- **Safe against lost connections:** answers that did not reach the server come back when the page is opened again.
- **Interaction log:** if you choose it, each step of a student is recorded for questions about a grade.
- **Response analysis:** the statistics of a quiz show what students did with each part, and how often known mistakes were made.
- **Visual editor:** teachers fill in fields, drag areas on the image and see the student view while they work.
- **Templates:** 51 tasks to start from, 31 of them with a drawing, from the animal cell to the nephron.
- **Accessible:** everything in a drawing can be done with the keyboard or in ordinary form fields, and is announced to
  screen readers.

## Visual editor and templates

The question form opens with the visual editor. Choose a template or a kind of task, then change the fields.

- **Areas and nodes:** drag points on the image, or move them with the arrow keys, with Shift in small steps. Click the image to
  add a corner; Delete removes one.
- **Trees:** select branches and group them, or edit the Newick format.
- **Preview:** it shows what students will see, with or without the right answer, and lists what is still missing.
- **More options:** entries that most tasks do not need, such as weights and tolerances.
- **Edit as JSON:** shows the definition itself, for copying a task or for entries the editor does not know. Those are kept.

A template is copied into the question, with its drawing in *Images*. Later changes to the template do not reach the question.
Drawings and tasks are made for this plugin and are free for any use (CC0). The texts of the templates are in English. The
templates are public, with their answers, so change them before you use them in an exam.

## Definition of a sequence task

A question is stored as JSON, which *Edit as JSON* shows. New questions start with this example:

```json
{
    "mode": "sequence",
    "subtype": "transcription_translation",
    "template_dna_3_to_5": "TACGGCATGTTACGAATT",
    "steps": [
        {
            "step_id": "mrna_strand",
            "polarity": "5_to_3",
            "expected_sequence": "AUGCCGUACAAUGCUUAA",
            "weight": 0.5,
            "cascade_target": "polypeptide_chain"
        },
        {
            "step_id": "polypeptide_chain",
            "expected_sequence": ["Met", "Pro", "Tyr", "Asn", "Ala", "STOP"],
            "weight": 0.5,
            "cascade_from": "mrna_strand"
        }
    ]
}
```

| Entry | Meaning |
| --- | --- |
| `template_dna_3_to_5` | Template strand, up to 600 bases |
| `step_id` | Name of the step: small letters, digits and underscores |
| `kind` | `mrna` or `polypeptide`; without it, a list as expected sequence means `polypeptide` |
| `label` | Label of the field; optional |
| `expected_sequence` | Optional; worked out from the template if missing |
| `weight` | Share of the grade relative to the other steps; 1 if missing |
| `minimum_similarity` | Similarity from 0 to 1 below which the step scores 0; 0.6 for mRNA and 0 for amino acids if missing |
| `distractor_codons` | Entry of the definition, not of a step: names of wrong amino acids, for example `["Val", "Trp"]` |
| `cascade_target`, `cascade_from` | Links an mRNA step to the chain its errors are carried forward to; one of the two is enough |

Without `distractor_codons`, students can choose from all amino acids. With it, the tiles are the amino acids of the right
chain, the distractors and STOP. That is easier, because it tells which amino acids can occur. A student who made a mistake
in the mRNA may not find a tile for it, but can still type every amino acid into the text field.

Entries the plugin does not know are ignored. For random variants, enter for example `{"random_codons": 6}`. The template
and the expected sequences of the definition are then replaced.

## Definition of a plasmid map

```json
{
    "mode": "plasmid",
    "name": "pDemo",
    "length_bp": 3000,
    "features": [
        {"label": "EcoRI", "start_bp": 396},
        {"label": "ori", "start_bp": 800, "end_bp": 1400},
        {"label": "AmpR", "start_bp": 1600, "end_bp": 2460, "direction": "counterclockwise", "weight": 2},
        {"label": "lacZ", "start_bp": 2800, "end_bp": 200, "direction": "clockwise", "given": true}
    ],
    "distractor_labels": ["TetR", "BamHI"]
}
```

| Entry | Meaning |
| --- | --- |
| `name` | Name in the middle of the map; optional |
| `length_bp` | Length of the plasmid, from 100 to 1000000 |
| `features` | Up to 20 features, in any order |
| `label` | Right label, up to 60 characters; several features may have the same one |
| `start_bp`, `end_bp` | First and last base pair; an end before the start crosses the origin; without an end it is a site |
| `direction` | `clockwise` or `counterclockwise`, shown as an arrowhead; optional |
| `given` | `true` if the map shows the label instead of asking for it |
| `weight` | Share of the grade relative to the other features; 1 if missing |
| `distractor_labels` | Up to 20 wrong labels; optional |

Students see where each region is, but not what it is, so the question text has to say what they need to know. Plasmid
maps have no random variants.

## Definition of an anatomy task

Upload the images in the field *Images* (PNG, JPEG or GIF, up to 6 files with up to 8000 pixels per side and
16 megapixels). The definition
refers to them by file name.

```json
{
    "mode": "anatomy",
    "z_stack_layers": [
        {"layer_id": "4x", "filename": "nephron_4x.png"},
        {"layer_id": "40x", "filename": "glomerulus_40x.png", "label": "Detail", "alt": "Section of the renal cortex"}
    ],
    "entities": [
        {"label": "Glomerulus", "z_layer": "40x", "coords": [[200, 120], [400, 120], [400, 280], [200, 280]], "weight": 2},
        {"label": "Glomerulus", "z_layer": "4x", "x": 200, "y": 150, "tolerance": 20},
        {"label": "Bowman's capsule", "z_layer": "40x", "coords": [[150, 80], [450, 80], [450, 320], [150, 320]]}
    ],
    "distractor_labels": ["Loop of Henle", "Ureter"]
}
```

| Entry | Meaning |
| --- | --- |
| `z_stack_layers` | 1 to 6 images |
| `layer_id` | Name of the image in this definition; shown to students if there is no `label` |
| `filename` | Exact name of an uploaded file |
| `label`, `alt` | Name of the image for students, and its text alternative; optional. Do not give away answers here |
| `entities` | Up to 40 areas that count |
| `z_layer` | Image the area is on; not needed if there is only one |
| `coords` | Corners of a polygon, in pixels from the left and the top of the image |
| `x`, `y`, `tolerance` | Instead of `coords`: a point and the distance from it that still counts |
| `weight` | Share of the grade relative to the other labels; 1 if missing |
| `distractor_labels` | Up to 20 labels that belong nowhere; optional |

Where areas overlap, the smallest one counts, so a glomerulus can lie inside its capsule. Areas with the same label are
alternatives: any of them is right, and the largest of their weights counts. Students are told how many labels belong on
the images.

## Definition of a pathway

```json
{
    "mode": "pathway",
    "entities": [
        {"id": "renin", "label": "Renin", "x": 120, "y": 120},
        {"id": "angiotensin", "label": "Angiotensin II", "x": 420, "y": 120},
        {"id": "aldosterone", "label": "Aldosterone", "x": 420, "y": 400}
    ],
    "relations": [
        {"from": "renin", "to": "angiotensin", "interaction": "activates"},
        {"from": "angiotensin", "to": "aldosterone", "interaction": "activates"},
        {"from": "aldosterone", "to": "renin", "interaction": "inhibits"}
    ],
    "misconceptions": [
        {"from": "renin", "to": "aldosterone", "feedback": "Renin does not act on aldosterone directly."}
    ]
}
```

| Entry | Meaning |
| --- | --- |
| `entities` | 2 to 30 nodes with an `id`, a unique `label` and the position of their centre |
| `x`, `y` | Up to 800 and 600, or a position in pixels if there is an image |
| `relations` | Up to 60 right connections; `interaction` is `activates` or `inhibits`, and `weight` is optional |
| `misconceptions` | Known mistakes with `feedback`; without `interaction`, every wrong kind counts. Optional |
| `z_stack_layers` | One image behind the pathway, as in anatomy tasks; optional |

Nodes without any connection serve as distractors. Students see all nodes, numbered in alphabetical order.

## Definition of a tree

```json
{
    "mode": "tree",
    "newick_source": "(((Pan_troglodytes,Homo_sapiens),Gorilla_gorilla),Pongo_pygmaeus);",
    "taxa_pool": ["Macaca_mulatta"],
    "synapomorphies": [
        {"branch_clade": ["Homo_sapiens"], "trait": "Upright walking", "weight": 2},
        {"branch_clade": ["Pan_troglodytes", "Homo_sapiens", "Gorilla_gorilla"], "trait": "African origin"}
    ],
    "distractor_labels": ["Prehensile tail"]
}
```

| Entry | Meaning |
| --- | --- |
| `newick_source` | Right tree in Newick format with 3 to 30 taxa; branch lengths, comments and names of groups are ignored |
| `expected_tree` | The same as nested lists, `{"children": [{"label": "Pan"}, ...]}`; one of the two is enough |
| `taxa_pool` | Up to 50 names to choose from; those that are not in the tree are distractors. Optional |
| `synapomorphies` | Up to 20 traits to put on branches; optional |
| `trait` | Text of the trait; each one can be used once |
| `branch_clade` | All taxa behind the right branch: one taxon, a group of the tree, or all of them |
| `weight` | Share of the grade relative to the other traits and to the groups, which have 1 each; 1 if missing |
| `distractor_labels` | Up to 20 traits that belong nowhere; optional |

Underscores are shown as spaces. Where the relationships are not known, give a group more than two branches. Students are told
how many taxa and traits belong on the tree.

## Definition of a gel

```json
{
    "mode": "gel",
    "gel_calibration": {"well_y": 50, "dye_front_y": 550, "bp_min": 100, "bp_max": 10000},
    "lanes": [
        {"lane_id": "Ladder", "readonly": true, "bands_bp": [10000, 5000, 3000, 1000, 500, 100]},
        {"lane_id": "EcoRI", "expected_bands_bp": [4200, 1800], "tolerance_px": 10, "weight": 2},
        {"lane_id": "HindIII", "expected_bands_bp": [6000]}
    ]
}
```

| Entry | Meaning |
| --- | --- |
| `well_y`, `dye_front_y` | Only the difference counts: the length of the gel, from 100 to 1000 |
| `bp_max`, `bp_min` | Fragments that stay at the wells and that move as far as the dye front, up to 1000000 |
| `lanes` | 1 to 12 lanes from left to right |
| `lane_id`, `label` | Name of the lane; students see the `label`, or the `lane_id` if there is none. Do not give away answers here |
| `readonly` | `true` for a lane that is shown, such as the ladder |
| `bands_bp` | Fragments of a lane that is shown; `[]` for an empty control |
| `expected_bands_bp` | 1 to 20 right fragments of a lane that students fill in |
| `tolerance_px` | Distance from the right position that still counts, from 1 to 50; 12 if missing |
| `weight` | Share of the grade relative to the other lanes, divided among the bands of the lane; 1 if missing |

Positions are distances from the wells, which fall evenly with the logarithm of the size. Two right bands of a lane must be more
than twice the tolerance apart; enter fragments that run together as one band. Students are not told how many bands a lane has.

## Definition of enzyme kinetics

```json
{
    "mode": "kinetics",
    "subtype": "michaelis_menten",
    "x_label": "[S] (mM)",
    "y_label": "v (µM/s)",
    "concentrations": [0.5, 1, 2, 4, 8, 16],
    "curves": [
        {"label": "No inhibitor", "vmax": 100, "km": 2},
        {"label": "Inhibitor", "vmax": 100, "km": 6, "tolerance": 0.2}
    ]
}
```

| Entry | Meaning |
| --- | --- |
| `x_label`, `y_label` | Names of the axes with their units; optional |
| `concentrations` | 4 to 12 substrate concentrations; the rates are worked out from `vmax` and `km` |
| `curves` | 1 to 3 curves, each with a `label` of its own |
| `vmax`, `km` | Right numbers; `km` must lie between the smallest and the largest concentration |
| `tolerance` | Largest error that still counts, as a share of the right number, from 0.01 to 0.5; 0.1 if missing |
| `weight` | Share of the grade relative to the other curves, half for each number; 1 if missing |

## Definition of an ELISA

```json
{
    "mode": "kinetics",
    "subtype": "elisa",
    "x_label": "Antibody (ng/ml)",
    "y_label": "OD 450 nm",
    "concentrations": [1, 5, 10, 50, 100, 500],
    "standard_curve": {"bottom": 0.05, "top": 2.5, "ec50": 40, "slope": 1.2},
    "samples": [
        {"label": "Patient 1", "concentration": 25},
        {"label": "Patient 2", "concentration": 120, "tolerance": 0.15}
    ]
}
```

| Entry | Meaning |
| --- | --- |
| `concentrations` | 4 to 12 concentrations of the standards, shown on a logarithmic axis |
| `standard_curve` | Lowest and highest absorbance, concentration in the middle, and steepness. A negative `slope` gives a falling curve |
| `show_curve` | `false` to show only the points of the standards; `true` if missing |
| `samples` | 1 to 10 samples; students see the absorbance that follows from the `concentration` |
| `tolerance`, `weight` | As for enzyme kinetics, for each sample |

A sample is refused where the standard curve is too flat to read it.

## Definition of a clinical case

```json
{
    "mode": "clinical",
    "patient_vignette": "34-year-old with fever every 48 hours after a journey.",
    "available_assays": [
        {
            "assay_id": "thick_blood_smear",
            "cost_points": 0.05,
            "reveal_text": "Enlarged infected erythrocytes with fine dots.",
            "reveal_image": "smear.png",
            "image_alt": "Erythrocytes, some with a ring inside"
        },
        {"assay_id": "elisa_hiv", "label": "HIV ELISA", "cost_points": 0.1, "reveal_text": "Negative, optical density below 0.08."}
    ],
    "required_assays": ["thick_blood_smear"],
    "diagnosis_options": ["Plasmodium vivax", "Plasmodium falciparum", "Trypanosoma brucei"],
    "expected_diagnosis": "Plasmodium vivax",
    "diagnosis_weight": 3
}
```

| Entry | Meaning |
| --- | --- |
| `patient_vignette` | Description of the patient as plain text, up to 5000 characters |
| `available_assays` | 1 to 20 tests students can order |
| `assay_id`, `label` | Name of the test; students see the `label`, or the `assay_id` with spaces if there is none |
| `cost_points` | Share of the marks the test costs if it is not needed, from 0 to 1; 0 if missing. Students see it before they order |
| `reveal_text` | Result as plain text, up to 2000 characters |
| `reveal_image`, `image_alt` | Name of an uploaded image for the result, and its text alternative; optional. Up to 6 images per question |
| `required_assays` | The `assay_id` of each test the diagnosis needs; these cost nothing. Optional |
| `weight` | Share of the grade for ordering a required test; 1 if missing |
| `diagnosis_options` | 2 to 20 diagnoses to choose from |
| `expected_diagnosis` | The right one |
| `diagnosis_weight` | Share of the grade for the diagnosis; 1 if missing |

Tests and diagnoses are shown in alphabetical order. The server records an order before it sends the result, so an order counts even
if the student closes the page, and it cannot be undone. Give tests that are not needed a cost: free ones can all be ordered
without a loss. Give the required ones a cost too, or their price tells students which they are.

## Grading

The score of a step is 1 minus the edit distance between the right sequence and the student's, divided by the longer of
the two. Translation starts at the first AUG of the right mRNA and ends with the first stop codon, which students write as
STOP. The grade is the weighted mean of the steps.

On a plasmid map, each region is either right or wrong. Wrong labels cost nothing extra.

On images and in pathways, each label or connection is right or wrong too. In addition, *Deduction for wrong additions* sets
what a distractor on an image or a connection that does not exist costs, as a share of an average right one. New questions
start with 0.5. With 0, students get full marks for connecting everything with everything. A connection in the right
direction but of the wrong kind earns nothing and is not deducted.

In a tree, each group inside the right tree and each trait is a part of the grade. A distractor costs the deduction but does not
make the groups around it wrong. A group that the right tree leaves open costs the deduction too; one that contradicts a
right group costs nothing extra, because the right one is already missing. A missing taxon counts like a missing group. A
trait is right if its branch leads to exactly the right taxa in the student's own tree.

On a gel, each band is right if it is close enough to a band that belongs there. Every other band costs the deduction, and so does a
second one at the same place. In kinetics tasks, each number is right or wrong, and wrong ones cost nothing extra.

In a clinical case, the diagnosis and each required test are parts of the grade. A test that is not needed costs its `cost_points`,
whatever *Deduction for wrong additions* says. Orders without a diagnosis are graded too.

The feedback counts missing labels, connections, groups, taxa, traits, bands and tests but does not name them. The review draws the
right areas on the images if the right answer may be shown.

The minimum of 0.6 for mRNA is there because two unrelated strands of four bases still agree in about half of their
positions. A step below its minimum scores 0 and carries nothing forward.

With errors carried forward, a mistake that puts a stop codon early in the mRNA also makes the right chain for it shorter. The
score is then multiplied by the share of amino acids that are left: a chain cut from ten to two amino acids earns at most 20% of the
step, unless it scores more when compared with the right chain. A chain that gets longer costs nothing.

## Response analysis

The statistics report of a quiz (*Results > Statistics*, then the name of the question) lists each part of the task, what can happen
to it, and how many students did that.

| Task | Parts and outcomes |
| --- | --- |
| Sequence | Each step: right, partly right, wrong, missing. For mRNA also T instead of U and wrong direction; for a chain also graded with the student's own mRNA |
| Plasmid map | Each region: right, wrong with the label chosen, missing |
| Anatomy | Each label: right, in the area of another label (which one), outside of all areas, missing. Distractors: used or not |
| Pathway | Each connection: right, wrong kind, wrong direction, missing. Each entry of `misconceptions`: made or not |
| Tree | Each group and trait: right, wrong or missing. Distractors: used or not |
| Gel | Each band: right or missing |
| Kinetics | Each number: right, too low, too high, missing |
| Clinical case | The diagnosis, and for each test whether it was ordered |

The part `extra` has everything else a student added, such as wrong connections, groups and bands. Parts are named after the entries of
the definition, *Partial credit* is the share of the marks before deductions. Random variants are counted together.

## Protection of images

Students never get the uploaded file. The server draws each image anew, so the file name and everything stored in the file
(title, author, place of a photo) are gone. Animated GIF files become still images. In addition, each question has two settings:

- **Tilt images slightly** (on for new questions): each attempt shows the images turned by 0.5 to 1.5 degrees with slightly
  different margins, so that searching the web for an image is harder. Nothing is cut off, and grading does not change.
- **Watermark** (off for new questions): faint text all over the image. Choose any of the code of the attempt, full name,
  username, ID number and email address.

Names and numbers in a watermark are those of the person who looks at the image. A student sees their own, a teacher who
reviews an attempt sees the teacher's. The code stands for the attempt: under *Find the attempt of a watermark*
(`/question/type/unibio/trace.php`, linked in the question form), people who may see the grades of the activity get the user,
the question and the time. Codes change when a course is restored from a backup.

Neither setting can prevent photos of the screen, and a watermark can be removed with some effort.

## Lost connections and the interaction log

Each change is kept in the browser tab at once. If the page is opened again in the same tab before the quiz has saved the answer,
the question restores it and says so. If the answer was changed in another tab or on another device in the meantime, the saved
one counts. The kept answer is gone when the tab or the browser is closed, and other users of the same tab do not see it. After the
end of an attempt nothing is restored.

With **Interaction log** (off for new questions), the question also records each change with its time, when the page was opened,
when an answer was restored, and when the browser lost its connection. Students see a note about it. When reviewing an attempt,
people who may see the grades of the activity find the link *Interaction log* below the question. The page shows the answer after
each step and when the server received the entry.

The log is what the browser reported. It can help with questions about a grade, but it proves nothing. Under *Site administration >
Plugins > Question types > Biology*, logs can be switched off for the whole site, and you choose how long they are kept (180 days
unless changed).

## Installation

1. Copy the plugin to `question/type/unibio` (Moodle 5.1 and later: `public/question/type/unibio`), or upload the ZIP file
   under *Site administration > Plugins > Install plugins*.
2. Visit *Site administration > Notifications*.

Requires Moodle 4.5 LTS or later and PHP 8.1 or later.

## Privacy

Answers are stored by the question engine of Moodle, which also exports and deletes them. The plugin itself only
remembers the settings a teacher used last. Tests ordered in a clinical case are stored with the attempt in the question
engine, and each order is an entry in the Moodle log.

If a question has an interaction log, the plugin stores what the student did in it and when, with the user, the attempt and the time
of receipt. These data are part of the privacy export, are deleted with the data of the user, and are deleted by a daily task when
they are too old or the attempt is gone. Answers that are not saved yet are kept in the session storage of the browser tab.

A watermark can show the name, username, ID number or email address of the person who looks at an image, if the teacher chooses
this. The image is drawn for each request and not stored.

## Limitations

- The visual editor needs JavaScript; without it, the form shows the JSON fields.
- The editor has no undo. Leave the form without saving to go back to the saved question.
- For random variants, the preview shows only the first one.
- On narrow screens the drawings scroll sideways.
- Phones store some photos turned on their side with a note how to turn them. The server needs the `exif` extension of PHP to
  read it; without it, turn and save such photos in an image editor before you measure positions.
- Watermarks need GD with FreeType. Names in scripts such as Arabic, Hebrew or Chinese are replaced by the code of the attempt.
- Large photos cost the server time and memory in each attempt. Images of up to 2000 pixels per side are enough for most tasks.
- Placing labels on images needs sight. The keyboard and the fields work with positions in pixels.
- Gels show positions only, not the brightness of bands. Points of kinetics tasks follow the curve exactly, without scatter.
- Clinical cases need JavaScript and a connection to order tests. *Fill in correct responses* in the preview sets the diagnosis but
  orders nothing.
- With several tries, regrading a clinical case applies all orders to every try, so a grade can change.
- Interaction logs are not part of course backups. One attempt at a question can have up to 1000 batches, normally one for each
  minute with changes, and up to 5 million characters. After that, nothing more is recorded.
- No introns, reverse strands or other genetic codes.
- The Moodle app is not supported.

## License

GNU GPL v3 or later. Copyright 2026 [Fliega](https://github.com/Fliega). Use at your own risk.
