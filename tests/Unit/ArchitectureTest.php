<?php

/**
 * Architecture rules for the add-on's own code under `src/`.
 *
 * Each rule is paired with a control that must see a known reference of the
 * same kind, so a rule whose subject or matcher matches nothing fails the
 * control instead of passing silently. `arch()` reads direct references only:
 * a class name built in a string, or reached by dynamic dispatch, is not seen.
 * A dependency name is resolved through Composer's autoload map, so a name it
 * does not map (the host site's `App\`) cannot fail a rule here: that boundary
 * is checked from the tokens in `HostBoundaryTest.php` instead (#54).
 */

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use UAMSWeb\Aether\Calculators\Tags\CalculatorLayout;

arch('the add-on calls no debugging or output function')
    ->expect('UAMSWeb\Aether\Calculators')
    ->not->toUse([
        'dd',
        'ddd',
        'dump',
        'ray',
        'var_dump',
        'var_export',
        'print_r',
        'debug_backtrace',
        'debug_print_backtrace',
        'phpinfo',
    ]);

arch('the add-on makes no network or file write call')
    ->expect('UAMSWeb\Aether\Calculators')
    ->not->toUse([
        'curl_init',
        'curl_exec',
        'fsockopen',
        'file_get_contents',
        'file_put_contents',
        'fopen',
        Http::class,
        Storage::class,
        File::class,
    ]);

// Controls: the same subject, so a misspelled namespace fails here too
arch('the rules see a namespace prefix the add-on does use')
    ->expect('UAMSWeb\Aether\Calculators')
    ->toUse('Statamic');

arch('the rules see a function call the add-on does make')
    ->expect(CalculatorLayout::class)
    ->toUse('htmlspecialchars');
