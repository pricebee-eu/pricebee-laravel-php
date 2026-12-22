<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Tests;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use PriceBee\Exception\TransportException;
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

    public function test_a_base_url_wins_over_the_site(): void
    {
        $this->app['config']->set('pricebee.base_url', 'http://pricebee.test/api/v1/shop/');
        $this->app->forgetInstance(PriceBee::class);

        $baseUrl = (new \ReflectionProperty(PriceBee::class, 'baseUrl'))->getValue($this->app->make(PriceBee::class));
        $this->assertSame('http://pricebee.test/api/v1/shop', $baseUrl);
    }

    public function test_the_user_agent_names_the_package_laravel_and_the_apps_integration(): void
    {
        $this->app['config']->set('pricebee.user_agent', 'my-shop-sync/2.1');
        $this->app->forgetInstance(PriceBee::class);

        $options = (new \ReflectionProperty(PriceBee::class, 'options'))->getValue($this->app->make(PriceBee::class));
        $this->assertMatchesRegularExpression('~^pricebee-laravel-php/\S+ Laravel/'.preg_quote($this->app->version(), '~').' my-shop-sync/2\.1$~', $options['user_agent']);
    }

    public function test_it_logs_to_the_default_channel_unless_told_otherwise(): void
    {
        $this->assertSame($this->app['log'], $this->clientLogger());

        $this->app['config']->set('logging.channels.pricebee', ['driver' => 'single', 'path' => storage_path('logs/pricebee.log')]);
        $this->app['config']->set('pricebee.log_channel', 'pricebee');
        $this->assertSame($this->app['log']->channel('pricebee'), $this->clientLogger());

        $this->app['config']->set('pricebee.log_channel', false);
        $this->assertInstanceOf(\Psr\Log\NullLogger::class, $this->clientLogger());
    }

    public function test_a_failed_request_reaches_the_apps_log(): void
    {
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logged) {
            $logged[] = [$event->level, $event->message];
        });
        // Nothing listens on port 9: refused at once
        $this->app['config']->set('pricebee.base_url', 'http://127.0.0.1:9/api/v1/shop');
        $this->app->forgetInstance(PriceBee::class);

        try {
            $this->app->make(PriceBee::class)->search('dyson');
            $this->fail('No exception');
        } catch (TransportException) {
        }

        $this->assertCount(1, $logged);
        $this->assertSame('error', $logged[0][0]);
        $this->assertStringStartsWith('PriceBee API GET search: no answer', $logged[0][1]);
    }

    /** The logger the container's client was given (setLogger()), inside the client's FailSafeLogger */
    private function clientLogger(): object
    {
        $this->app->forgetInstance(PriceBee::class);

        return (new \ReflectionProperty(PriceBee::class, 'logger'))->getValue($this->app->make(PriceBee::class))->logger;
    }

    public function test_without_a_token_it_says_what_to_set(): void
    {
        $this->app['config']->set('pricebee.token', null);
        $this->app->forgetInstance(PriceBee::class);

        $this->expectExceptionMessage('Set PRICEBEE_TOKEN');
        $this->app->make(PriceBee::class);
    }
}
