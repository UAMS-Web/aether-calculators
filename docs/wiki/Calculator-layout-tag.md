`{{ calculator_layout }}` sorts a calculator's variables by their role in the displayed equation. It is layout-neutral: a template decides how each group looks.

## Use

Place the tag in a template that is rendering a calculator entry. It reads the entry's `parts` and returns:

| Variable | Contents |
| --- | --- |
| `primary_handle` | The handle of the primary variable. |
| `primary` | A list holding the primary variable. |
| `referenced` | The variables the primary's formula names, in part order. |
| `other` | The variables that are neither. |
| `caption_html` | The primary's formula as HTML, with each variable's label in bold and `*` and `/` shown as the multiplication and division signs, followed by an equals sign and the primary's label in bold. Output it with `raw`. |

The primary is the variable marked `primary`. When none is marked, it is the only variable with a formula. When none is marked and the formulas are not exactly one, it is the first variable, so an entry that has not been saved through the check still renders. A calculator with no parts returns empty values.

## Example

```antlers
{{ calculator_layout }}
    {{ primary }}...{{ /primary }}
    {{ referenced }}...{{ /referenced }}
    {{ other }}...{{ /other }}
{{ /calculator_layout }}
```

Function names in a formula, such as `floor` or `sqrt`, are not variables and pass through unchanged. Every part of the caption is HTML-escaped, so a formula holding `<` or `"` cannot add markup.
