# Aether Calculators

A Statamic add-on that holds the `calculators` collection and the tools that go with it, as its own package so a site installs it only when it needs calculators. It was moved out of the UAMS site (`UAMS-Web/uams-statamic#1608`).

The add-on is being set up: the collection, its blueprints and views arrive in later pull requests, and this page lists only what exists.

## Requirements

- PHP 8.4 or later
- Statamic 6.35 or later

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
