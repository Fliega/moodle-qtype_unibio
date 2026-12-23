# Grading and response analysis

Reference for the scoring rules of each kind of task and the statistics of a quiz.

## Grading

The score of a step is 1 minus the edit distance between the right sequence and the student's, divided by the longer of
the two. Translation starts at the first AUG of the right mRNA and ends with the first stop codon, which students write
as STOP. The grade is the weighted mean of the steps.

On a plasmid map, each region is either right or wrong. Wrong labels cost nothing extra.

On images and in pathways, each label or connection is right or wrong too. In addition, *Deduction for wrong additions*
sets what a distractor on an image or a connection that does not exist costs, as a share of an average right one. New
questions start with 0.5. With 0, students get full marks for connecting everything with everything. A connection in the
right direction but of the wrong kind earns nothing and is not deducted.

In a tree, each group inside the right tree and each trait is a part of the grade. A distractor costs the deduction but
does not make the groups around it wrong. A group that the right tree leaves open costs the deduction too; one that
contradicts a right group costs nothing extra, because the right one is already missing. A missing taxon counts like a
missing group. A trait is right if its branch leads to exactly the right taxa in the student's own tree.

On a gel, each band is right if it is close enough to a band that belongs there. Every other band costs the deduction,
and so does a second one at the same place. In kinetics tasks, each number is right or wrong, and wrong ones cost
nothing extra.

In a clinical case, the diagnosis and each required test are parts of the grade. A test that is not needed costs its
`cost_points`, whatever *Deduction for wrong additions* says. Orders without a diagnosis are graded too.

The feedback counts missing labels, connections, groups, taxa, traits, bands and tests but does not name them. The
review draws the right areas on the images if the right answer may be shown.

The minimum of 0.6 for mRNA is there because two unrelated strands of four bases still agree in about half of their
positions. A step below its minimum scores 0 and carries nothing forward.

With errors carried forward, a mistake that puts a stop codon early in the mRNA also makes the right chain for it
shorter. The score is then multiplied by the share of amino acids that are left: a chain cut from ten to two amino acids
earns at most 20% of the step, unless it scores more when compared with the right chain. A chain that gets longer costs
nothing.

## Response analysis

The statistics report of a quiz (*Results > Statistics*, then the name of the question) lists each part of the task,
what can happen to it, and how many students did that.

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

The part `extra` has everything else a student added, such as wrong connections, groups and bands. Parts are named after
the entries of the definition, and *Partial credit* is the share of the marks before deductions. Random variants are
counted together.
