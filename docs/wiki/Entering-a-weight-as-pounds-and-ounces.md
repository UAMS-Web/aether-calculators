A weight is entered in kilograms or in pounds and ounces, and either entry computes the other. This takes two bidirectional variables, one marked primary, and a split on the pounds.

## Steps

1. Add a variable with kind `Bidirectional`, handle `weight_kg`, label `Weight`, unit `kg` and formula `weight_lb * 0.45359237`. Turn on **Primary**.
2. Add a second variable with kind `Bidirectional`, handle `weight_lb`, label `Weight in pounds` and formula `weight_kg / 0.45359237`.
3. On `weight_lb`, choose **Add Split** and add a split part with handle `lb`, label `Pounds`, unit `lb`, strategy `Integer part` and decimals `0`.
4. Add a second split part with handle `oz`, label `Ounces`, unit `oz`, strategy `Fractional × multiplier`, multiplier `16` and decimals `1`.
5. Save the entry.

The two split parts show one value, `weight_lb`, as whole pounds and as the remaining fraction times 16. A formula refers to `weight_lb`, never to `lb` or `oz`.

Two variables with formulas need exactly one primary, because the displayed equation needs one primary. The caption prints the primary's formula, an equals sign, then its label, so marking `weight_kg` shows the pounds expression first and ends with the label `Weight`. With no primary, or with two, the entry does not save (see [Troubleshooting](Troubleshooting.md)).

## Reference

- [Variable fields](Variable-fields.md): kind, primary, formula, decimals, and the split fields used here.
- [Calculator layout tag](Calculator-layout-tag.md): how the primary variable decides the displayed equation.
