<?php

declare(strict_types=1);

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Statamic\Entries\Collection as EntriesCollection;
use Statamic\Entries\Entry;
use Statamic\Events\EntrySaving;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Fields\Blueprint as StatamicBlueprint;
use Statamic\Fields\Field;
use Statamic\Fields\FieldsetRepository;
use UAMSWeb\Aether\Calculators\ServiceProvider;
use UAMSWeb\Aether\Calculators\Tags\CalculatorLayout;

uses(MockeryPHPUnitIntegration::class);

/**
 * The calculators collection's blueprint, search index and save-time validation are
 * served from the add-on (UAMS-Web/aether-calculators#5).
 *
 * The collection blueprint keeps its handle and is served as the collection's own.
 * The `note` field comes from the `aether-shared` add-on's `uamsweb_common` fieldset
 * (UAMS-Web/aether-calculators#35). The host's `uamsweb_computed_content_usage`
 * fieldset, which the blueprint names by its bare handle, is stood in for by
 * `tests/Fixtures/HostFieldsets/`.
 *
 * @command  vendor/bin/pest tests/Integration/CalculatorsCollectionTest.php
 */
beforeEach(function (): void {
    // Read host fieldsets from the stand-ins, as the host would from its own directory
    app(FieldsetRepository::class)->setDirectory(__DIR__.'/../Fixtures/HostFieldsets');
});

it("serves the calculators blueprint under the collection's own namespace", function (): void {
    // Make the collection, as the host's content does
    Collection::make('calculators')->save();

    // List the blueprints the collection finds
    $listed = Collection::findByHandle('calculators')?->entryBlueprints();
    if (! $listed instanceof Illuminate\Support\Collection) {
        throw new LogicException('The calculators collection listed no blueprints.');
    }

    expect($listed->map(fn (mixed $found): ?string => $found instanceof StatamicBlueprint ? $found->handle() : null)->all())->toBe(['calculator'])
        ->and(Blueprint::in('collections/calculators')->keys()->all())->toBe(['calculator']);
});

it('reads the collection blueprint from the add-on directory', function (): void {
    // Read the directory registered for the collection
    $registered = Blueprint::getAdditionalNamespaces()->get('collections.calculators');
    if (! is_string($registered)) {
        throw new LogicException('No directory is registered for the calculators collection.');
    }

    expect(realpath($registered))->toBe(realpath(__DIR__.'/../../resources/collection-blueprints/calculators'))
        ->and(ServiceProvider::collectionBlueprintPath('calculators'))->toBe($registered)
        ->and(ServiceProvider::COLLECTION_BLUEPRINT_DIRECTORIES)->toBe(['calculators']);
});

it('keeps the blueprint field handles and names the shared field under the aether-shared namespace', function (): void {
    // Make the collection, then read the blueprint as it serves it
    Collection::make('calculators')->save();
    $blueprint = Collection::findByHandle('calculators')?->entryBlueprint('calculator');
    if (! $blueprint instanceof StatamicBlueprint) {
        throw new LogicException('The calculators blueprint is not served.');
    }

    // Expect the blueprint's own fields in order, with the fieldsets' own fields absent
    expect($blueprint->fields()->all()->keys()->all())->toBe(['title', 'note', 'parts', 'slug'])
        // Expect the shared field under its namespace, and the host fieldset by its bare handle
        ->and((string) file_get_contents(__DIR__.'/../../resources/collection-blueprints/calculators/calculator.yaml'))
        ->toContain('field: aether-shared::uamsweb_common.bard_simple_lists')
        ->not->toContain('field: uamsweb_common.')
        ->toContain('import: uamsweb_computed_content_usage');
});

it("resolves the note field from aether-shared as a Bard field with the blueprint's own display", function (): void {
    // Read the blueprint with no host copy of uamsweb_common, only the shared add-on's fieldset
    Collection::make('calculators')->save();
    $blueprint = Collection::findByHandle('calculators')?->entryBlueprint('calculator');
    if (! $blueprint instanceof StatamicBlueprint) {
        throw new LogicException('The calculators blueprint is not served.');
    }
    $note = $blueprint->field('note');
    if (! $note instanceof Field) {
        throw new LogicException('The calculators blueprint has no note field.');
    }

    // Expect the shared fieldset's Bard type under the blueprint's own display
    expect($note->type())->toBe('bard')
        ->and($note->get('display'))->toBe('Note')
        ->and(app(FieldsetRepository::class)->find('aether-shared::uamsweb_common')?->field('bard_simple_lists')?->type())->toBe('bard');
});

it('serves the blueprint byte for byte as moved from uams-statamic@0ebb46c, with the shared field namespaced', function (): void {
    // Hash the add-on's copy: the moved file with only the note field's reference changed (#35)
    expect(hash_file('sha256', __DIR__.'/../../resources/collection-blueprints/calculators/calculator.yaml'))
        ->toBe('aeae623ed0f64e8c5fd8ace1e9f8249504368b4170097125bdd3b421e43be68b');
});

it('defines the calculators search index as the site did', function (): void {
    // Read the index the add-on defined at boot
    $index = config('statamic.search.indexes.calculators');

    expect($index)->toBe([
        'driver' => 'local',
        'searchables' => 'collection:calculators',
        'fields' => ['title', 'note'],
    ]);
});

it("keeps a host's own definition of the calculators search index", function (): void {
    // Define the index differently, then boot the provider again
    config(['statamic.search.indexes.calculators' => ['driver' => 'local', 'searchables' => 'all', 'fields' => ['title']]]);
    new ServiceProvider(app())->bootAddon();

    expect(config('statamic.search.indexes.calculators.fields'))->toBe(['title']);
});

it('validates a calculator entry when Statamic fires EntrySaving', function (): void {
    // Build an entry of the calculators collection whose two formulas have no primary
    $collection = Mockery::mock(EntriesCollection::class);
    $collection->shouldReceive('handle')->andReturn('calculators');
    $entry = Mockery::mock(Entry::class);
    $entry->shouldReceive('collection')->andReturn($collection);
    $entry->shouldReceive('get')->with('parts')->andReturn([
        ['handle' => 'kg', 'kind' => 'bidirectional', 'formula' => ['code' => 'lb * 0.4535']],
        ['handle' => 'lb', 'kind' => 'bidirectional', 'formula' => ['code' => 'kg / 0.4535']],
    ]);

    // Fire the event through the dispatcher, as saving an entry does
    expect(fn () => event(new EntrySaving($entry)))
        ->toThrow(Exception::class, 'mark exactly one as Primary');
});

it('registers the calculator_layout tag Statamic finds in src/Tags', function (): void {
    // Read the tag's handle and class from Statamic's tag registry
    expect(app('statamic.tags')->get('calculator_layout'))->toBe(CalculatorLayout::class);
});
