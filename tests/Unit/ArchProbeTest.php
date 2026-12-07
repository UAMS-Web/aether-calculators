<?php

declare(strict_types=1);

arch('probe: framework-free src')->expect('UAMSWeb\Aether\Calculators')->not->toUse(['Illuminate', 'Statamic']);
arch('probe: misspelled subject, rule')->expect('UAMSWeb\Aether\Calculator')->not->toUse('App');
arch('probe: misspelled subject, control')->expect('UAMSWeb\Aether\Calculator')->toUse('Statamic');
arch('probe: function control on a function not called')->expect('UAMSWeb\Aether\Calculators\Tags\CalculatorLayout')->toUse('curl_init');
arch('probe: sees App when present')->expect('UAMSWeb\Aether\Calculators\Tests\TestCase')->toUse('Orchestra');
