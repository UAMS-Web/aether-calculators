Written against v0.1.0.

By the end of this page you will have saved a body mass index calculator: two inputs, one computed result, and a calculator the add-on has checked.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-calculators#installation)) in a Statamic Control Panel whose `calculators` collection exists.

## 1. Create the entry

Open **Collections**, then **Calculators**, then create an entry. Give it the title `Body mass index`. The **Note** field is optional text shown with the calculator.

## 2. Add the inputs

Under **Parts**, choose **Add Part** and then **Variable**. Fill in:

- **Kind**: `Input`
- **Handle**: `weight_kg`
- **Label**: `Weight`
- **Unit**: `kg`

Add a second variable with kind `Input`, handle `height_m`, label `Height` and unit `m`.

A handle can contain letters, numbers and underscores, and must start with a letter or an underscore. Formulas refer to a variable by its handle.

## 3. Add the computed result

Add a third variable:

- **Kind**: `Output`
- **Handle**: `bmi`
- **Label**: `Body mass index`
- **Formula**: `weight_kg / (height_m * height_m)`
- **Decimals**: `1`

The **Formula** and **Decimals** fields appear only for a kind of `Output` or `Bidirectional`. This is the only variable with a formula, so it is the primary variable without being marked.

## 4. Save

Save the entry. The add-on checks the calculator on every save. A calculator that breaks a rule is not saved, and the Control Panel shows the message (see [Troubleshooting](Troubleshooting.md)).

**Note:** the page that shows a calculator, and the arithmetic done as someone types, belong to the site's template and scripts. The add-on stores the calculator, checks it and sorts its variables (see [Calculator layout tag](Calculator-layout-tag.md)).

## Go further

- [Entering a weight as pounds and ounces](Entering-a-weight-as-pounds-and-ounces.md): variables that compute each other, and a value entered as two fields.
- [Variable fields](Variable-fields.md): every field used above, and the ones not used.
