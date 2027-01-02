One entry per message a calculator refuses to save with. Each appears as the Control Panel's save-failed banner.

- [Only one variable may be marked Primary](#only-one-variable-may-be-marked-primary)
- [A calculator must have at least one variable with a formula](#a-calculator-must-have-at-least-one-variable-with-a-formula)
- [The variable marked Primary has no formula](#the-variable-marked-primary-has-no-formula)
- [Several variables have formulas](#several-variables-have-formulas)
- [A handle is used more than once](#a-handle-is-used-more-than-once)
- [A formula references a split sub-handle](#a-formula-references-a-split-sub-handle)
- [Undefined array key 0](#undefined-array-key-0)
- [Fixed](#fixed)

## Only one variable may be marked Primary

The entry does not save, and the banner reads:

```text
Only one variable may be marked Primary, but the following are: weight_kg, weight_lb.
```

**Cause:** two or more variables have **Primary** on.

**Fix:** leave it on for one variable, the one whose formula the caption shows, followed by an equals sign and that variable's label.

## A calculator must have at least one variable with a formula

```text
A calculator must have at least one variable with a formula. None of the variables are computed.
```

**Cause:** every variable has kind `Input`, or its formula is empty. This holds even when one variable is marked **Primary**.

**Fix:** give one variable the kind `Output` or `Bidirectional` and write its formula.

## The variable marked Primary has no formula

```text
The variable marked Primary ('weight') has no formula. Write its formula, or mark a variable that has one as Primary.
```

**Cause:** **Primary** is on for a variable whose formula is empty, while another variable has a formula.

**Fix:** write a formula for the variable named in the message, or turn **Primary** off there and on for a variable that has a formula.

## Several variables have formulas

```text
This calculator has 2 variables with formulas (weight_kg, weight_lb); mark exactly one as Primary so the displayed equation has an unambiguous left side.
```

**Cause:** two or more variables have formulas and none is marked **Primary**.

**Fix:** turn on **Primary** for exactly one of the named variables.

## A handle is used more than once

```text
Handle 'weight' is used more than once. Every variable and split sub-handle must be unique within the calculator.
```

**Cause:** two variables share a handle, or a split part reuses a variable's handle or another split's.

**Fix:** rename one. Variable handles and split handles share one namespace within a calculator.

## A formula references a split sub-handle

```text
Formula on 'weight_kg' references 'oz', which is a split sub-handle of 'weight_lb'. Sub-handles are display-only; reference the composite handle 'weight_lb' instead.
```

**Cause:** a formula names a split part's handle.

**Fix:** name the variable the split belongs to. A split only changes how one value is entered and shown.

## Undefined array key 0

On a site running `statamic/cms` before 6.45.0, loading a calculator entry fails with:

```text
Undefined array key 0
```

**Cause:** the add-on serves the `calculator` blueprint from its own directory under the `collections.calculators` namespace, and those releases do not read that namespace ([statamic/cms#15881](https://github.com/statamic/cms/pull/15881)). The host applies the `statamic-blueprint-namespace-slash.patch` patch to cover it.

**Fix:** move the site to `statamic/cms` 6.45.0 or later, or apply that patch until then.

## Fixed

Problems fixed in a release stay here, with the release that fixed them. None so far.
