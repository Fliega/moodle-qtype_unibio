# Upgrading

Notes for developers and site administrators moving between versions of UniBio.

## 0.2.0

No database changes.

- A question whose `distractor_codons` has names that are no amino acids has to be corrected.
- Responses to plasmid maps are JSON such as `{"regions": {"r1": "EcoRI"}}`. Regions are numbered by position.
- `export_for_template()` of a mode also returns `view`, `stagelabel` and `stagehelp`. The script gets `view`.
- In templates, `data-qtubio-step` is now `data-qtubio-field`.
- Drawings are built on `amd/src/stage.js`. The form fields hold the answer; a drawing reads and writes them.

## 0.1.0

First release. No upgrade steps.

- A response is one variable, `answer`: a JSON object such as
  `{"steps": {"mrna_strand": "AUGCCG", "polypeptide_chain": "Met-Pro"}}`. It is cleaned whenever it is read.
- The first step of an attempt stores `_variant`: the entries of the definition that a random variant replaced.
- `student_view()` of a mode lists what a student may see. Never send a definition to the browser.
- The columns `canvaswidth`, `canvasheight`, `negativepenalty` and `obfuscateimage` exist but have no effect yet.
