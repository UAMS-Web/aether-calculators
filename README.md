# Aether Calculators

A Statamic add-on that holds the `calculators` collection and the tools that go with it, as its own package so a site installs it only when it needs calculators. It was moved out of the UAMS site (`UAMS-Web/uams-statamic#1608`).

## What it provides

- The `calculators` collection's `calculator` blueprint, served as the collection's own, so the collection keeps its handle and a host's saved override under `resources/blueprints/vendor/collections/calculators/` still wins. Serving a collection blueprint from an add-on needs the `statamic/cms` patch `statamic-blueprint-namespace-slash.patch` (UAMS-Web/patches-statamic-cms#6), which the host applies; the add-on requires it only for its own tests.
- A save-time check on `calculators` entries (`ValidateCalculatorEntry`): exactly one primary variable, no formula that names a split sub-handle, and no handle collisions.
- The `calculator_layout` Antlers tag, which classifies a calculator's parts for the equation the partial displays.
- The `calculators` search index (`title` and `note`), defined unless the host defines it.

The Bard set that picks a calculator (`uamsweb_set_calculator`) and its view belong to `uams-web/aether-page-builder`. The `note` field comes from the `uams-web/aether-shared` add-on's `uamsweb_common` fieldset, named `aether-shared::uamsweb_common.bard_simple_lists`, and the blueprint imports the host's `uamsweb_computed_content_usage` fieldset by its bare handle.

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later. Before 6.45.0, the host applies the `statamic-blueprint-namespace-slash.patch` patch; without it, loading a calculator entry fails with `Undefined array key 0`.
- The host's `uamsweb_computed_content_usage` fieldset, which the blueprint's **Computed** tab imports.

## Installation

```bash
composer require uams-web/aether-calculators
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-calculators-config
```

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest.
