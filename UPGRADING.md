# Upgrading

Notes for developers and site administrators moving between versions of UniBio.

## 0.1.0

First release. No upgrade steps.

- A response is one variable, `answer`: a JSON object such as
  `{"steps": {"mrna_strand": "AUGCCG", "polypeptide_chain": "Met-Pro"}}`. It is cleaned whenever it is read.
- The first step of an attempt stores `_variant`: the entries of the definition that a random variant replaced.
- `student_view()` of a mode lists what a student may see. Never send a definition to the browser.
- The columns `canvaswidth`, `canvasheight`, `negativepenalty` and `obfuscateimage` exist but have no effect yet.
