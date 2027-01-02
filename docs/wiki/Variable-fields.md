Every field of a calculator entry as the `calculator` blueprint defines it. The add-on has no settings of its own: its configuration file holds none.

## Calculator

| Field | Type | Required | Effect |
| --- | --- | --- | --- |
| `title` | text | yes | The calculator's name. |
| `note` | Bard (simple lists) | no | Text shown with the calculator. The field comes from the `uamsweb_common` fieldset of the `uams-web/aether-shared` add-on. |
| `parts` | replicator | yes, one or more | The calculator's variables, each a `variable` set. |
| `slug` | slug | no | Localizable, 200 characters at most. |

## Variable

| Field | Type | Default | Effect |
| --- | --- | --- | --- |
| `kind` | select | none | `input` (typed, no formula), `output` (computed, read only) or `bidirectional` (typed and computed). Required. |
| `handle` | text | none | The name formulas use. Letters, numbers and underscores, starting with a letter or an underscore. Required. Also the key that mirrors a value between calculators on one page. |
| `primary` | toggle | off | Marks the variable the displayed equation is about. The caption prints its formula, an equals sign, then its label, so the primary's label comes last. |
| `label` | text | none | The name shown to the person using the calculator. Required. |
| `sync_across_calculators` | toggle | on | Mirrors this variable with variables of the same handle in other calculators on the page that also have it on. |
| `unit` | text | none | A suffix shown after the input, such as `kg`. |
| `formula` | code (JavaScript) | none | The expression that computes the variable. Shown and required only for `output` and `bidirectional`. |
| `decimals` | integer | `3` | Display precision of the result. Shown and required only for `output` and `bidirectional`. |
| `group` | text | none | Variables with the same group do not recompute one another when one is edited. Shown only for `bidirectional`. |
| `split` | replicator | none | Splits one variable into several inputs that share its value. |

## Split part

| Field | Type | Default | Effect |
| --- | --- | --- | --- |
| `handle` | text | none | The sub-input's name. Same rules as a variable handle. Required. |
| `label` | text | none | Required. |
| `unit` | text | none | A suffix, such as `lb`. |
| `strategy` | select | `integer` | Labeled `Integer part` and `Fractional × multiplier`. `integer` takes the whole-number part. `fractional_times` takes the fractional part and multiplies it. Required. |
| `multiplier` | integer | `16` | Shown and required only when the strategy is `fractional_times`: 16 for ounces from pounds, 60 for minutes from hours, 100 for cents from dollars. Minimum 2. |
| `decimals` | integer | `0` | Display precision of this sub-input. Required. |

## Computed tab

The blueprint's **Computed** tab holds the fields of the `uamsweb_computed_content_usage` fieldset. The fieldset belongs to the host site, which the add-on imports by its bare handle; the add-on defines none of these fields.

## Rules checked on save

- One primary: with several formula variables, exactly one has `primary` on. With a single formula variable it is implied.
- At least one variable has a formula, whether or not a variable is marked primary.
- A variable marked primary has a formula of its own.
- No handle is used twice, counting variable handles and split handles together.
- No formula names a split handle. A formula names the composite variable instead.

## Search index

The add-on defines a `calculators` search index (driver `local`, the `calculators` collection, fields `title` and `note`) unless the site defines one.

## Example

A computed variable whose formula uses another variable by handle:

```yaml
kind: output
handle: bmi
label: Body mass index
formula: weight_kg / (height_m * height_m)
decimals: 1
```
