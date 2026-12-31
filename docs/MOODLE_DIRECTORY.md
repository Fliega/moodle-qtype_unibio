# Listing for the Moodle Marketplace

## Name

UniBio: biology question type

## Short summary

Biology question type for Moodle quizzes: DNA transcription and translation, anatomy labelling, plasmid maps, pathways, cladograms, gels, enzyme kinetics and clinical cases. Automatic marks with partial credit. For Moodle 4.5 to 5.3.

## Description

Eighteen bases, one of them wrong. A student has written U where an A belongs, and because of that the third amino acid is Phe instead of Tyr. In a text question of a Moodle quiz, both answers are simply wrong: no marks.

UniBio is a question type that looks closer. It marks sequences, labelled images and several kinds of drawings in biology and medicine step by step, so that a small slip costs a small part.

**What the wrong base costs**

17 of 18 bases are right, which gives 94 percent for the mRNA. For the protein you have a choice. Compared with the gene, five of six amino acids are right: 83 percent. But the student has translated their own mRNA without a mistake. Switch on Carry errors forward, and the protein earns full marks. If both steps count the same, that is 97 percent instead of 89.

New questions start without this option, so remember to switch it on if you want it. A slip that creates an early stop codon does not make life easier: the marks go down with the length of the chain.

**Eight kinds of tasks**

- transcription and translation
- labels on microscopy and anatomy images
- plasmid maps
- pathways with activating and inhibiting arrows
- phylogenetic trees
- gels, with bands beside a ladder
- enzyme kinetics and ELISA curves
- clinical cases

In the clinical cases, students order tests, read the results and choose a diagnosis. You can give each unnecessary test a price in marks, so ordering everything is not a good idea. In a pathway, an arrow in the wrong direction and a missing arrow are counted as different mistakes, and the quiz statistics show you which one your class makes.

**Where do the pictures come from?**

You can upload your own and draw the areas on them. Or start from one of the 51 templates; 31 have a drawing, for example a cell or a nephron, and you may use them for anything. Their texts are in English. Everybody can look up the templates and their answers, so change them before an exam. For sequences, one rule makes 100 variants, so students get different genes.

**Using it in an exam**

The page does not reveal which label is right. Images are drawn again for each student, slightly turned, and can carry a watermark. That makes copying less convenient, but nobody can stop a phone camera. If the connection breaks, the unsent answer comes back when the page is opened again in the same browser. On shared computers this copy is a reason to use exam accounts that are cleaned afterwards.

**What biologists will miss**

There are no introns, no reverse strands and only the standard genetic code. Gels show where a band is, not how strong it is. Students who cannot see the image cannot place labels on it; the other drawings also work with the keyboard. The Moodle app is not supported.

I compared 7,724 marks with a separate calculation and ran two quizzes with 300 test students. I have not used a real phone, Safari or a screen reader.

**Installation**

Upload the ZIP file and run the upgrade. In the question bank, the type is called Biology. It does not depend on other plugins. The server needs the GD extension of PHP for images, with FreeType if you want watermarks.

**The log of steps, and other data**

A question can record each step a student takes. This is off for new questions, and students are told when it is on. It shows what the browser reported and is no evidence of cheating. Under Site administration > Plugins > Question types > Biology you can forbid it for the whole site, or change how long logs are kept, which is 180 days at first.

Answers are kept with the quiz attempt, logs in a table of the plugin. The privacy tools of Moodle export and delete both. Nothing goes to a server outside.

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. UniBio. A DNA strand of 18 bases is transcribed with one wrong base: U instead of A. The third amino acid becomes Phe instead of Tyr. Marks: 94% for the mRNA, 100% for the amino acids, because they are right for this mRNA.
2. A tree of life built by a learner in a quiz: six animals on the branches, and traits such as feathers or four limbs where they appeared.
3. A gel in a quiz question: the learner draws the bands that each enzyme digest would give, next to a ladder with sizes.
4. Enzyme kinetics: the learner reads Vmax and Km from two curves, with and without inhibitor.
5. A regulation pathway of blood pressure that the learner connects with arrows for activates and inhibits.
6. A drawing of the nephron with six labels that the learner has placed.

## Tags

biology, question type, anatomy, image labelling, genetics, DNA, medicine, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_unibio
- Documentation: https://github.com/Fliega/moodle-qtype_unibio#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_unibio/issues
