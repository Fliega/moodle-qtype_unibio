# Upgrading

Notes for developers and site administrators moving between versions of UniBio.

## 0.7.0

No database changes. Two web services, `qtype_unibio_preview_task` and `qtype_unibio_use_template`, for use by the question form.
Both need the right to add or edit questions in the context.

- The JSON fields of the form still hold the question. The editor reads and writes them, so tests and scripts can go on filling them.
- `editor\schema` lists the fields of each mode. A new entry of a definition needs a line there and a string `field:<name>`. A new
  mode also needs a string `mode:<name>` and an icon `pix/modes/<name>.svg`.
- A template is a file `library/<mode>/<name>.json` with a string `template:<name>`. If it has a drawing, that is
  `pix/templates/<name>.png` for the question and `.svg` for the list.
- `renderer::preview()` shows a definition without a question attempt. `Stage.clear()` empties a drawing.

## 0.6.0

No database changes. There is a web service, `qtype_unibio_order_result`, for use by the question itself.

- Responses to clinical cases are JSON such as `{"case": {"diagnosis": "d2", "ordered": "a1 a3"}}`. `ordered` only shows that
  something changed. What counts are the orders in the metadata of the question attempt, `unibio_a1` with the time as its value.
- `get_answer()` of a question adds the recorded orders as `orders`. Modes with orders implement `order_mode`.
- `image_mode` has a new method `layers()`, which returns the images of a task, or those a student may see with an answer.
- `check_file_access()` allows only the images that `layers()` returns for the attempt.

## 0.5.0

No database changes.

- Responses to gels are JSON such as `{"lanes": {"n2": "94, 186"}}`: distances from the wells, by the number of the lane. Responses to
  kinetics tasks are such as `{"values": {"c1vmax": "100", "s1": "25"}}`, always with a decimal point.
- `stage.js` has `niceStep()` for the numbers on a scale and `Stage.pointOf()` for the position of a click.

## 0.4.0

No database changes.

- Responses to trees are JSON such as `{"tree": {"newick": "((1,(2,4)),5)", "t1": "1, 2, 4"}}`. Taxa and traits are numbered in
  alphabetical order. A trait refers to its branch by the taxa behind it.
- `tree_answer` brings a tree into its standard form, so answers that differ only in turned branches are the same response.

## 0.3.0

No database changes.

- `mode::grade()` has a fourth parameter, the deduction for wrong additions. The column `negativepenalty` now has an effect.
- Parts of a grade can have `feedback` and a `deduction`. Wrong additions have the weight 0; create them with `part::extra()`.
- Modes with images implement `image_mode`. Files are in the area `image`, with the question id as item id. Use
  `image_files::url()` for their addresses and never send the stored file names to the browser.
- Responses: `{"pins": {"l1": "2: 450, 300"}}` (image, x, y) and `{"edges": {"list": "1 -> 2\n1 -| 3"}}`. Labels and nodes
  are numbered in alphabetical order.
- A workspace may return a promise. `Stage.addGroup()` can give the arrow keys to a group.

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
- The columns `canvaswidth`, `canvasheight` and `obfuscateimage` exist but have no effect yet.
