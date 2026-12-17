<?php

declare(strict_types=1);

use Statamic\Events\EntrySaving;
use Statamic\Facades\Addon;
use UAMSWeb\Aether\Calculators\Listeners\ValidateCalculatorEntry;
use UAMSWeb\Aether\Calculators\ServiceProvider;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-calculators');
});

it('publishes its config file under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-calculators-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/aether-calculators.php')])
        ->and(array_values($paths))->toBe([config_path('aether-calculators.php')]);
});

it('registers the calculator entry validator for the entry saving event', function (): void {
    // Subclass the provider to expose its protected listener map
    $probe = new class(app()) extends ServiceProvider
    {
        /**
         * The provider's event listeners.
         *
         * @return array<class-string, list<class-string>> The provider's `$listen` property, unchanged.
         */
        public function listeners(): array
        {
            return $this->listen;
        }
    };

    // Expect the validator to be the only listener, on the entry saving event only
    expect($probe->listeners())->toBe([
        EntrySaving::class => [ValidateCalculatorEntry::class],
    ]);
});
