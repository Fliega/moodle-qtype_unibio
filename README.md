<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="UniBio. A DNA strand of 18 bases is transcribed with one wrong base: U instead of A. The third amino acid becomes Phe instead of Tyr. Marks: 94% for the mRNA, 100% for the amino acids, because they are right for this mRNA."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-qtype_unibio/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/definitions.md"><img src="docs/images/button-tasks.svg" width="192" alt="Eight kinds of tasks"></a>
<a href="docs/grading.md"><img src="docs/images/button-marking.svg" width="184" alt="How marking works"></a>
</p>

One base is wrong, and so is the amino acid that follows from it. How many marks is that worth? A text field in a quiz would
say none. UniBio, a question type for Moodle 4.5 to 5.3, compares the answer step by step. If you carry errors forward, the
student loses 1 base of 18, and nothing for the chain, because Phe is the right translation of UUC.

<details>
<summary><b>If you do not carry errors forward</b>: 83% for the chain</summary>

<br>

Then the chain is compared with the gene, and five of six are right. New questions start this way; you switch *Carry errors
forward* on in the question.

A mistake that puts a stop codon early does not pay off: the marks fall with the length of the chain.

</details>

<table>
<tr>
<td width="50%" valign="top">
<img src="docs/screenshots/pathway.png" alt="The renin-angiotensin system, connected with activating and inhibiting arrows">
<br>An arrow in the wrong direction is not the same mistake as a missing one. The quiz statistics count both.
</td>
<td width="50%" valign="top">
<img src="docs/screenshots/gel.png" alt="A gel with a ladder and three digests drawn by a student">
<br>Bands are drawn beside the ladder, on a logarithmic scale. Each one is right if it is close enough.
</td>
</tr>
</table>

The other five: labels on microscopy and anatomy images, plasmid maps, phylogenetic trees, enzyme kinetics, and clinical cases
in which each unnecessary test can cost marks. You start from one of 51 templates, 31 of them with a drawing. Their answers are
public, so change them before an exam.

<details>
<summary><b>What it cannot do</b>: introns, reverse strands, the Moodle App</summary>

<br>

- Other genetic codes than the standard one are not supported.
- Gels show positions, not brightness. Points in kinetics tasks lie exactly on the curve, without scatter.
- Labels on images need sight. Everything else in a drawing also works with the keyboard or in form fields.
- Clinical cases need JavaScript and a connection to order tests.

The [complete list](docs/reference.md#known-limitations) has the rarer cases.

</details>

<details>
<summary><b>In an exam</b>: no other server, tilted images, answers that survive a lost connection</summary>

<br>

The page does not say which choice is right. Students get a redrawn copy of each image, slightly tilted, on request with a
watermark. Neither prevents a photo of the screen. An answer that did not reach the server comes back when the page is opened
again in the same browser. [More on images and connections](docs/attempts.md).

</details>

**Install:** upload the ZIP under *Site administration > Plugins > Install plugins*, or copy it to `question/type/unibio` (from
Moodle 5.1 `public/question/type/unibio`). Then create a question of the type *Biology*. Images need the GD extension of PHP.

## Quality

<details>
<summary>402 unit tests, and 7,724 marks compared with a separate calculation. Not tried on Safari, real phones or with a screen reader.</summary>

<br>

| What | How much (version 1.0.5; rows marked * are from 1.0.3) |
|---|---|
| Unit tests | 402 tests with 125,041 checks, on Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 33 scenarios with 719 steps in Chrome on Moodle 4.5 and 5.3, with keyboard and accessibility checks |
| JavaScript tests | 54 tests in Node.js 22, among them lost answers, a silent server and an ended login |
| Marks compared * | 7,724 marks; one difference, a gel band exactly at the edge of the tolerance, was corrected |
| Realistic trial * | 300 students, 52 questions of all eight kinds, two quizzes with 298 attempts each: marks, reports, backup and two restores, copy, course reset, deletion of personal data |
| Update * | from 1.0.2 with these attempts; 30,680 answers regraded, no mark changed |
| Outages * | slow, hanging and refusing server and an ended session, on attempts, orders of tests and the editing form |
| Security * | pages, logs, images and web services called as teacher, tutor of one group, teacher without a group, student and visitor |

Also not tested: tablets, Windows servers, and 300 students at the same moment. The
[test plan](docs/TEST_PLAN.md) lets you repeat it on your own site.

</details>

---

[Write a question](docs/authoring.md) | [Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | [GPL v3 or later](LICENSE), by [Fliega](http://fliega.com), no warranty
