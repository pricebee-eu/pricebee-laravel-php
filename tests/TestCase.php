<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Tests;

use Orchestra\Testbench\TestCase as Testbench;
use PriceBee\Laravel\PriceBeeServiceProvider;

abstract class TestCase extends Testbench
{
    protected const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

    protected const OLD_SECRET = 'whsec_C2FVsBQIhrscChlQIMV+b5sSYspob7oD';

    protected function getPackageProviders($app): array
    {
        return [PriceBeeServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['PriceBee' => \PriceBee\Laravel\Facades\PriceBee::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('pricebee.token', 'test-token');
        $app['config']->set('pricebee.site', 'lv');
        $app['config']->set('pricebee.webhook.secret', self::SECRET);
        $app['config']->set('pricebee.webhook.previous_secret', self::OLD_SECRET);
        $app['config']->set('cache.default', 'array');
    }
}
