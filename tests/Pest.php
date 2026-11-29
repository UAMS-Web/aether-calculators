<?php

/**
 * Pest configuration for the add-on.
 *
 * Integration tests boot a minimal Statamic through Orchestra Testbench via
 * `Tests\TestCase`; Unit tests stay on PHPUnit's own base class and boot
 * nothing. Shared helpers and custom expectations go here when the suite
 * grows them.
 */

declare(strict_types=1);

use UAMSWeb\Aether\Calculators\Tests\TestCase;

pest()->extend(TestCase::class)->in('Integration');

if (! function_exists('throwableFrom')) {
    /**
     * Run a callback once and return what it threw, or null when it threw nothing.
     *
     * The callback runs a single time so a Mockery call-count expectation on its
     * subject is not counted twice.
     *
     * @param  callable  $callback  The code under test.
     * @return ?Throwable The throwable the callback raised, or null.
     */
    function throwableFrom(callable $callback): ?Throwable
    {
        // Run the subject once and hand back whatever it threw
        try {
            $callback();
        } catch (Throwable $throwable) {
            return $throwable;
        }

        return null;
    }
}
