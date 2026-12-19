<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Tests;

use PriceBee\Laravel\Facades\PriceBee as PriceBeeFacade;
use PriceBee\PriceBee;

final class ClientTest extends TestCase
{
    public function test_the_client_is_built_from_the_config_once(): void
    {
        $client = $this->app->make(PriceBee::class);

        $this->assertSame($client, $this->app->make(PriceBee::class));
        $this->assertSame($client, PriceBeeFacade::getFacadeRoot());

        $baseUrl = (new \ReflectionProperty(PriceBee::class, 'baseUrl'))->getValue($client);
        $this->assertSame('https://pricebee.lv/api/v1/shop', $baseUrl);
    }

    public function test_without_a_token_it_says_what_to_set(): void
    {
        $this->app['config']->set('pricebee.token', null);
        $this->app->forgetInstance(PriceBee::class);

        $this->expectExceptionMessage('Set PRICEBEE_TOKEN');
        $this->app->make(PriceBee::class);
    }
}
