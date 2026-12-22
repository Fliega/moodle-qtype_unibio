# UniBio (qtype_unibio)

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)

A Moodle question type for biology tasks, graded on the server with partial credit. It needs no other services and makes
no calls to other sites, so it also works in Safe Exam Browser.

**Early version (alpha):** it offers molecular genetics only. Do not use it in real exams yet.

## What it does

- **Transcription and translation:** students see a template DNA strand and write the mRNA and the amino acids.
- **Partial credit:** each step is compared by edit distance, so one wrong or missing base costs little.
- **Errors carried forward:** if set, a student who makes a mistake in the mRNA but translates that mRNA correctly gets
  full marks for the translation.
- **Random variants:** one rule gives 100 different genes of the length you choose. A variant is always the same gene.
- **Checked answer keys:** a question cannot be saved with an expected sequence that does not follow from the template.
- **No answers in the page:** the browser gets the template strand and the labels of the steps, nothing else.

## Definition

A question is defined in JSON. New questions start with this example:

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
| `cascade_target`, `cascade_from` | Links an mRNA step to the chain its errors are carried forward to; one of the two is enough |

Entries the plugin does not know are ignored. For random variants, enter for example `{"random_codons": 6}`. The template
and the expected sequences of the definition are then replaced.

## Grading

The score of a step is 1 minus the edit distance between the right sequence and the student's, divided by the longer of
the two. Translation starts at the first AUG of the right mRNA and ends with the first stop codon, which students write as
STOP. The grade is the weighted mean of the steps.

The minimum of 0.6 for mRNA is there because two unrelated strands of four bases still agree in about half of their
positions. A step below its minimum scores 0 and carries nothing forward.

With errors carried forward, a mistake that puts a stop codon early in the mRNA also makes the right chain for it shorter.
Full marks for a short chain are then possible.

## Installation

1. Copy the plugin to `question/type/unibio` (Moodle 5.1 and later: `public/question/type/unibio`), or upload the ZIP file
   under *Site administration > Plugins > Install plugins*.
2. Visit *Site administration > Notifications*.

Requires Moodle 4.5 LTS or later and PHP 8.1 or later.

## Privacy

Answers are stored by the question engine of Moodle, which also exports and deletes them. The plugin itself only
remembers the settings a teacher used last.

## Limitations

- Definitions are written in JSON; there is no visual editor yet.
- No introns, reverse strands or other genetic codes.
- The Moodle app is not supported.

## License

GNU GPL v3 or later. Copyright 2026 [Fliega](https://github.com/Fliega). Use at your own risk.
