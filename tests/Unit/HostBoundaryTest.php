<?php

/**
 * The add-on must not reference the host site's `App\` classes.
 *
 * `arch()->expect(...)->not->toUse('App')` cannot check this here: Pest's arch
 * plugin builds the dependency side from the directories Composer maps for the
 * name, and in this package `App\` maps only to `laravel/pint`'s own classes,
 * so a reference to a host class is never seen (#54). This test reads the
 * tokens of each file instead, which also catches a class name in a string.
 */

declare(strict_types=1);

// cspell:ignore ENCAPSED (PHP's own T_CONSTANT_ENCAPSED_STRING token name)

/**
 * Return the line of each name or string in the code that starts with `App\`.
 *
 * @return list<int>
 */
$hostReferenceLines = static function (string $code): array {
    $lines = [];

    foreach (PhpToken::tokenize($code) as $token) {
        // Read names as written, and strings without their quotes with a doubled
        // backslash read as one, so 'App\Models\User' and "App\\Models\\User" match
        $text = match ($token->id) {
            T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED => ltrim($token->text, '\\'),
            T_CONSTANT_ENCAPSED_STRING => ltrim(str_replace('\\\\', '\\', substr($token->text, 1, -1)), '\\'),
            default => null,
        };

        if ($text !== null && str_starts_with($text, 'App\\')) {
            $lines[] = $token->line;
        }
    }

    return $lines;
};

test('no file under src references a host App class', function () use ($hostReferenceLines): void {
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src', FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }

    // An empty scan would pass, so require at least one file
    expect($files)->not->toBeEmpty();

    $references = [];

    foreach ($files as $path) {
        foreach ($hostReferenceLines((string) file_get_contents($path)) as $line) {
            $references[] = basename($path).':'.$line;
        }
    }

    expect($references)->toBe([]);
});

test('the host reference check sees an import, a qualified name and both class string forms', function () use ($hostReferenceLines): void {
    $code = <<<'PHP'
        <?php

        use App\Models\User;
        use Statamic\Facades\Entry;

        $user = new \App\Models\User();
        $class = 'App\Models\User';
        $escaped = "App\\Models\\User";
        $entry = Entry::query();
        PHP;

    expect($hostReferenceLines($code))->toBe([3, 6, 7, 8]);
});

test('the host reference check passes code that uses no App class', function () use ($hostReferenceLines): void {
    $code = <<<'PHP'
        <?php

        use Statamic\Facades\Entry;

        $label = 'Application';
        $entry = Entry::query();
        PHP;

    expect($hostReferenceLines($code))->toBe([]);
});
