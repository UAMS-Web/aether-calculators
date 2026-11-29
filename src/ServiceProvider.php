<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Calculators;

use Statamic\Events\EntrySaving;
use Statamic\Facades\Blueprint;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\Calculators\Listeners\ValidateCalculatorEntry;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. It serves the `calculators` collection's blueprint, validates a
 * calculator entry when it is saved, and defines the collection's search index
 * unless the host does. Statamic finds the `calculator_layout` tag in `src/Tags`,
 * so it is not listed here.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The collections whose blueprints this add-on serves, each from its own
     * directory under `resources/collection-blueprints/`.
     *
     * @var list<string>
     */
    // PCOV attributes no coverage to a constant's initializer, so Pest selects no test for its
    // mutants and reports them uncovered. Removing the entry, applied by hand, fails
    // "serves the calculators blueprint under the collection's own namespace".
    // @pest-mutate-ignore: RemoveArrayItem
    public const array COLLECTION_BLUEPRINT_DIRECTORIES = ['calculators'];

    /**
     * The search index of the `calculators` collection, which the Calculator Entry
     * field of the page builder's calculator set names in its `search_index`.
     *
     * A host that defines the index itself keeps its own definition.
     *
     * @var array{driver: string, searchables: string, fields: list<string>}
     */
    // A constant initializer has no executable line for the coverage driver; the tests read
    // the registered index back and compare it with the definition the site carried.
    // @pest-mutate-ignore: RemoveArrayItem
    public const array SEARCH_INDEX = [
        'driver' => 'local',
        'searchables' => 'collection:calculators',
        'fields' => ['title', 'note'],
    ];

    /**
     * Listeners for the events this add-on handles.
     *
     * @var array<class-string, list<class-string>>
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although the tests save an invalid entry and expect the listener to refuse it.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $listen = [
        EntrySaving::class => [
            ValidateCalculatorEntry::class,
        ],
    ];

    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * Boot the add-on once Statamic has booted.
     */
    public function bootAddon(): void
    {
        // Serve the calculators blueprint as the collection's own, with its handles unchanged
        foreach (self::COLLECTION_BLUEPRINT_DIRECTORIES as $collection) {
            Blueprint::addNamespace("collections.{$collection}", self::collectionBlueprintPath($collection));
        }

        // Define the search index, unless the host already has
        if (config('statamic.search.indexes.calculators') === null) {
            config(['statamic.search.indexes.calculators' => self::SEARCH_INDEX]);
        }
    }

    /**
     * The directory holding a collection's blueprints in this add-on.
     *
     * A collection's blueprints are read from here in place of the host's
     * `resources/blueprints/collections/<collection>/`, which Statamic then no
     * longer reads. Saving one in the Control Panel writes an override to the
     * host's `resources/blueprints/vendor/collections/<collection>/`, which wins.
     *
     * Listing them needs the `statamic/cms` patch UAMS-Web/patches-statamic-cms#6
     * adds: unpatched, a collection listing its blueprints from an added namespace
     * fails with "Undefined array key 0".
     *
     * @param  string  $collection  The collection handle.
     */
    public static function collectionBlueprintPath(string $collection): string
    {
        return \dirname(__DIR__)."/resources/collection-blueprints/{$collection}";
    }
}
