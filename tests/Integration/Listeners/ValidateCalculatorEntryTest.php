<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Statamic\Entries\Collection;
use Statamic\Entries\Entry;
use Statamic\Events\EntrySaving;
use UAMSWeb\Aether\Calculators\Listeners\ValidateCalculatorEntry;

uses(MockeryPHPUnitIntegration::class);

/**
 * Build an EntrySaving event whose entry belongs to the given collection
 * (defaults to `calculators`) and whose `parts` field returns the array.
 *
 * @param  array<int, array<string, mixed>>  $parts
 */
function validateCalculatorMakeEvent(array $parts, string $collectionHandle = 'calculators'): EntrySaving
{
    $collection = Mockery::mock(Collection::class);
    $collection->shouldReceive('handle')->andReturn($collectionHandle);

    $entry = Mockery::mock(Entry::class);
    $entry->shouldReceive('collection')->andReturn($collection);
    $entry->shouldReceive('get')->with('parts')->andReturn($parts);

    return new EntrySaving($entry);
}

/**
 * Feature tests for ValidateCalculatorEntry listener.
 *
 * Covers the three cross-field rules the listener enforces at save time:
 *   1. Exactly one primary (explicit or implied)
 *   2. No handle collisions across composite handles and split sub-handles
 *   3. No formula references to split sub-handles
 *
 * Each test builds a synthetic `parts` array, wraps it in a mocked entry
 * stamped with the `calculators` collection handle, fires an EntrySaving
 * event, and asserts the listener throws (or doesn't).
 *
 * @covers \UAMSWeb\Aether\Calculators\Listeners\ValidateCalculatorEntry
 *
 * Mutation-clean on UAMSWeb\Aether\Calculators\Listeners\ValidateCalculatorEntry (UAMS-Web/uams-statamic#315).
 * Accepted equivalents, annotated in the listener: the string casts on array keys
 * and on handles that only reach sprintf('%s'), the `true` stored for a handle that
 * isset() alone reads, the empty-formula skip, and the `array_unique()` over
 * identifiers when the first match throws.
 *
 * @command  vendor/bin/pest tests/Integration/Listeners/ValidateCalculatorEntryTest.php
 */
it('skips validation for non-calculator collections', function (): void {
    // Other collections never trigger any of the calculator rules even
    // when the data shape would otherwise be invalid.
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'foo', 'primary' => true],
        ['handle' => 'foo', 'primary' => true],
    ], collectionHandle: 'articles');

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('passes with a single output and no explicit primary', function (): void {
    // One formula-having variable => implicit primary, no flag needed.
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'result', 'kind' => 'output', 'formula' => ['code' => 'a + b']],
        ['handle' => 'a', 'kind' => 'input'],
        ['handle' => 'b', 'kind' => 'input'],
    ]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('passes with an explicit primary on one of two bidirectional variables', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'kg', 'kind' => 'bidirectional', 'primary' => true, 'formula' => ['code' => 'lb * 0.4535']],
        ['handle' => 'lb', 'kind' => 'bidirectional', 'formula' => ['code' => 'kg / 0.4535']],
    ]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('throws when no formula exists anywhere', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'a', 'kind' => 'input'],
        ['handle' => 'b', 'kind' => 'input'],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, 'at least one variable with a formula');
});

it('throws when multiple formulas exist and no primary is set', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'kg', 'kind' => 'bidirectional', 'formula' => ['code' => 'lb * 0.4535']],
        ['handle' => 'lb', 'kind' => 'bidirectional', 'formula' => ['code' => 'kg / 0.4535']],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, 'mark exactly one as Primary');
});

it('throws when no variable has a formula, even with a primary marked', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'a', 'kind' => 'input', 'primary' => true],
        ['handle' => 'b', 'kind' => 'input'],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, 'A calculator must have at least one variable with a formula. None of the variables are computed.');
});

it('throws when the primary has no formula while another variable has one', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'weight', 'kind' => 'input', 'primary' => true],
        ['handle' => 'result', 'kind' => 'output', 'formula' => ['code' => 'weight * 2']],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "The variable marked Primary ('weight') has no formula. Write its formula, or mark a variable that has one as Primary.");
});

it('names a primary without a text handle as ? when it has no formula', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['primary' => true],
        ['handle' => 'result', 'formula' => ['code' => 'a + 1']],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "The variable marked Primary ('?') has no formula.");
});

it('passes with one formula and no primary, and with two formulas and one primary', function (): void {
    $listener = new ValidateCalculatorEntry;
    $single = validateCalculatorMakeEvent([
        ['handle' => 'result', 'formula' => ['code' => 'a + 1']],
        ['handle' => 'a', 'kind' => 'input'],
    ]);
    $pair = validateCalculatorMakeEvent([
        ['handle' => 'kg', 'primary' => true, 'formula' => ['code' => 'lb * 0.4535']],
        ['handle' => 'lb', 'formula' => ['code' => 'kg / 0.4535']],
    ]);

    expect(throwableFrom(fn () => $listener->handle($single)))->toBeNull()
        ->and(throwableFrom(fn () => $listener->handle($pair)))->toBeNull();
});

it('throws when more than one primary is marked', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'a', 'primary' => true, 'formula' => ['code' => 'b']],
        ['handle' => 'b', 'primary' => true, 'formula' => ['code' => 'a']],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, 'Only one variable may be marked Primary');
});

it('throws on duplicate composite handles', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'x', 'kind' => 'output', 'formula' => ['code' => 'y']],
        ['handle' => 'x', 'kind' => 'input'],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "Handle 'x' is used more than once");
});

it('throws on a sub-handle colliding with a composite handle', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        [
            'handle' => 'imperial',
            'kind' => 'bidirectional',
            'formula' => ['code' => 'kg / 0.4535'],
            'split' => [
                ['handle' => 'kg', 'strategy' => 'integer'],
            ],
        ],
        ['handle' => 'kg', 'kind' => 'bidirectional', 'primary' => true, 'formula' => ['code' => 'imperial * 0.4535']],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "Handle 'kg' is used more than once");
});

it('throws when a formula references a split sub-handle', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        [
            'handle' => 'imperial',
            'kind' => 'bidirectional',
            'formula' => ['code' => 'kg / 0.4535'],
            'split' => [
                ['handle' => 'lb', 'strategy' => 'integer'],
                ['handle' => 'oz', 'strategy' => 'fractional_times', 'multiplier' => 16],
            ],
        ],
        // kg's formula references `lb` directly — should be flagged.
        ['handle' => 'kg', 'kind' => 'bidirectional', 'primary' => true, 'formula' => ['code' => 'lb * 0.4535 + oz * 0.0283']],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "Formula on 'kg' references 'lb'");
});

it('passes when a formula references only composite handles', function (): void {
    // Mirrors the weight-conversion entry shape exactly. Should pass.
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'weight_kg', 'kind' => 'bidirectional', 'primary' => true, 'formula' => ['code' => 'weight_imperial * 0.453592']],
        [
            'handle' => 'weight_imperial',
            'kind' => 'bidirectional',
            'formula' => ['code' => 'weight_kg / 0.453592'],
            'split' => [
                ['handle' => 'weight_lb', 'strategy' => 'integer'],
                ['handle' => 'weight_oz', 'strategy' => 'fractional_times', 'multiplier' => 16],
            ],
        ],
    ]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('passes with empty parts', function (): void {
    // Entries that haven't been authored yet shouldn't blow up on save.
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('names each marked primary in the refusal, a missing or non-text handle as ?', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 7, 'primary' => true, 'formula' => 'a + 1'],
        ['primary' => true],
        ['handle' => ['not', 'text'], 'primary' => true],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, 'Only one variable may be marked Primary, but the following are: 7, ?, ?.');
});

it('names each formula variable in the refusal when none is marked primary', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 7, 'formula' => 'a + 1'],
        ['formula' => 'b + 1'],
        ['handle' => ['not', 'text'], 'formula' => 'c + 1'],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, 'This calculator has 3 variables with formulas (7, ?, ?); mark exactly one as Primary so the displayed equation has an unambiguous left side.');
});

it('does not count an empty handle as a handle', function (): void {
    // Two variables left without a handle are not a duplicate.
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => '', 'formula' => 'a + 1'],
        ['handle' => ''],
    ]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('goes on to the next sub-handle after one it skips', function (mixed $skipped): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'weight', 'formula' => 'height * 2', 'split' => [['handle' => $skipped], ['handle' => 'weight']]],
        ['handle' => 'height'],
    ]);

    expect(fn () => $listener->handle($event))->toThrow(Exception::class, "Handle 'weight' is used more than once");
})->with(['a non-text sub-handle' => [['not', 'text']], 'an empty sub-handle' => ['']]);

it('ignores a split whose sub-handle is not text when checking formulas', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'weight', 'formula' => 'height * 2', 'split' => [['handle' => ['not', 'text']]]],
        ['handle' => 'height'],
    ]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
});

it('names the composite of a referenced sub-handle as ? when it has no text handle', function (string $case): void {
    $composite = match ($case) {
        'no handle' => [],
        'non-text handle' => ['handle' => ['not', 'text']],
        default => throw new InvalidArgumentException("No such composite: {$case}"),
    };

    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        [...$composite, 'split' => [['handle' => 'lb']]],
        ['handle' => 'total', 'primary' => true, 'formula' => 'lb * 2'],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "Formula on 'total' references 'lb', which is a split sub-handle of '?'.");
})->with(['no handle' => ['no handle'], 'a non-text handle' => ['non-text handle']]);

it('names the composite of a referenced sub-handle in full', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'kg', 'split' => [['handle' => 'lb']]],
        ['handle' => 'total', 'primary' => true, 'formula' => 'lb * 2'],
    ]);

    expect(fn () => $listener->handle($event))
        ->toThrow(Exception::class, "Formula on 'total' references 'lb', which is a split sub-handle of 'kg'. Sub-handles are display-only; reference the composite handle 'kg' instead.");
});

it('checks the formulas after one that is empty', function (): void {
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'kg', 'split' => [['handle' => 'lb']]],
        ['handle' => 'blank', 'formula' => ''],
        ['handle' => 'total', 'primary' => true, 'formula' => 'lb * 2'],
    ]);

    expect(fn () => $listener->handle($event))->toThrow(Exception::class, "Formula on 'total' references 'lb'");
});

it('reads a blank or code-less formula as no formula', function (mixed $formula): void {
    // The variable with the blank formula is not a second formula variable, so the
    // other one is the implied primary.
    $listener = new ValidateCalculatorEntry;
    $event = validateCalculatorMakeEvent([
        ['handle' => 'a', 'formula' => 'b + 1'],
        ['handle' => 'c', 'formula' => $formula],
    ]);

    expect(throwableFrom(fn () => $listener->handle($event)))->toBeNull();
})->with(['only spaces' => ['   '], 'a code field missing' => [['mode' => 'javascript']]]);

/**
 * Calculator variables that each break one rule.
 *
 * @return array<int, array<string, mixed>>
 */
function validateCalculatorBrokenParts(string $case): array
{
    return match ($case) {
        'two primaries' => [['handle' => 'a', 'primary' => true, 'formula' => ['code' => 'b']], ['handle' => 'b', 'primary' => true, 'formula' => ['code' => 'a']]],
        'no formula' => [['handle' => 'a', 'kind' => 'input']],
        'primary without a formula' => [['handle' => 'a', 'primary' => true], ['handle' => 'b', 'formula' => ['code' => 'a']]],
        'several formulas, no primary' => [['handle' => 'a', 'formula' => ['code' => 'b']], ['handle' => 'b', 'formula' => ['code' => 'a']]],
        'repeated handle' => [['handle' => 'a', 'formula' => ['code' => '1']], ['handle' => 'a', 'kind' => 'input']],
        'repeated sub-handle' => [['handle' => 'a', 'formula' => ['code' => '1'], 'split' => [['handle' => 's'], ['handle' => 's']]]],
        'formula names a sub-handle' => [['handle' => 'a', 'split' => [['handle' => 's']]], ['handle' => 'b', 'formula' => ['code' => 's + 1']]],
        default => throw new InvalidArgumentException("No such broken calculator: {$case}"),
    };
}

/**
 * The validation error the listener refuses the given parts with.
 *
 * @param  array<int, array<string, mixed>>  $parts
 */
function validateCalculatorRefusal(array $parts): ?ValidationException
{
    try {
        (new ValidateCalculatorEntry)->handle(validateCalculatorMakeEvent($parts));
    } catch (ValidationException $validationException) {
        return $validationException;
    }

    return null;
}

it('refuses every broken rule with a validation error on the parts field', function (string $case, string $message): void {
    $refusal = validateCalculatorRefusal(validateCalculatorBrokenParts($case));

    expect($refusal)->toBeInstanceOf(ValidationException::class)
        ->and($refusal?->errors())->toBe(['parts' => [$message]])
        ->and($refusal?->getMessage())->toBe($message);
})->with([
    'two primaries' => ['two primaries', 'Only one variable may be marked Primary, but the following are: a, b.'],
    'no formula' => ['no formula', 'A calculator must have at least one variable with a formula. None of the variables are computed.'],
    'primary without a formula' => ['primary without a formula', "The variable marked Primary ('a') has no formula. Write its formula, or mark a variable that has one as Primary."],
    'several formulas, no primary' => ['several formulas, no primary', 'This calculator has 2 variables with formulas (a, b); mark exactly one as Primary so the displayed equation has an unambiguous left side.'],
    'repeated handle' => ['repeated handle', "Handle 'a' is used more than once. Every variable and split sub-handle must be unique within the calculator."],
    'repeated sub-handle' => ['repeated sub-handle', "Handle 's' is used more than once. Every variable and split sub-handle must be unique within the calculator."],
    'formula names a sub-handle' => ['formula names a sub-handle', "Formula on 'b' references 's', which is a split sub-handle of 'a'. Sub-handles are display-only; reference the composite handle 'a' instead."],
]);
