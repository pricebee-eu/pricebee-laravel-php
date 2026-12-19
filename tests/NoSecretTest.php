<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Tests;

final class NoSecretTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('pricebee.webhook.secret', null);
    }

    public function test_without_a_secret_there_is_no_webhook_route(): void
    {
        $this->post('/pricebee/webhook')->assertNotFound();
    }
}
