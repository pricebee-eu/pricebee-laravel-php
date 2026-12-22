<?php

declare(strict_types=1);

namespace PriceBee\Laravel;

use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\ServiceProvider;
use PriceBee\PriceBee;
use PriceBee\Webhooks\WebhookReceiver;
use Psr\Log\LoggerInterface;

final class PriceBeeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pricebee.php', 'pricebee');

        $this->app->singleton(PriceBee::class, function ($app) {
            $config = $app['config']['pricebee'];
            if (empty($config['token'])) {
                throw new \RuntimeException('Set PRICEBEE_TOKEN (config pricebee.token) to call the PriceBee API.');
            }

            $client = new PriceBee((string) $config['token'], array_filter([
                'site' => (string) ($config['site'] ?: 'lt'),
                'base_url' => $config['base_url'] ?? null,
                'timeout' => (float) $config['timeout'],
                'user_agent' => trim(self::userAgent().' '.($config['user_agent'] ?? '')),
            ], fn ($value) => $value !== null && $value !== ''));

            $logger = self::logger($app, $config['log_channel'] ?? null);
            if ($logger !== null) {
                $client->setLogger($logger);
            }

            return $client;
        });

        $this->app->singleton(WebhookReceiver::class, function ($app) {
            $webhook = $app['config']['pricebee.webhook'];

            return new WebhookReceiver(array_values(array_filter([$webhook['secret'] ?? null, $webhook['previous_secret'] ?? null])));
        });
    }

    /** The log channel the config names; the app's default one for null; none for false */
    private static function logger($app, mixed $channel): ?LoggerInterface
    {
        if ($channel === false || $channel === 'false' || $channel === 'none') {
            return null;
        }

        return $channel === null || $channel === '' ? $app['log'] : $app['log']->channel((string) $channel);
    }

    /** pricebee-laravel-php/1.3.0 Laravel/12.40.1, after the client's own pricebee-php/x PHP/y */
    public static function userAgent(): string
    {
        return 'pricebee-laravel-php/'.self::version().' Laravel/'.app()->version();
    }

    private static function version(): string
    {
        return InstalledVersions::isInstalled('pricebee/pricebee-laravel-php')
            ? ltrim((string) InstalledVersions::getPrettyVersion('pricebee/pricebee-laravel-php'), 'v')
            : 'dev';
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/pricebee.php' => config_path('pricebee.php')], 'pricebee-config');

            // php artisan about: whether it's set up, without reading .env
            AboutCommand::add('PriceBee', fn () => [
                'API' => config('pricebee.base_url') ?: 'https://pricebee.'.(config('pricebee.site') ?: 'lt').'/api/v1/shop',
                'Token' => empty(config('pricebee.token')) ? '<fg=yellow;options=bold>NOT SET</>' : '<fg=green;options=bold>SET</>',
                'Webhook' => empty(config('pricebee.webhook.secret')) ? 'OFF (no PRICEBEE_WEBHOOK_SECRET)' : 'POST /'.ltrim((string) config('pricebee.webhook.path'), '/'),
                'Log' => match (true) {
                    in_array(config('pricebee.log_channel'), [false, 'false', 'none'], true) => 'OFF',
                    empty(config('pricebee.log_channel')) => 'default channel ('.config('logging.default').')',
                    default => (string) config('pricebee.log_channel'),
                },
                'Version' => self::version(),
            ]);
        }

        if (! empty(config('pricebee.webhook.secret')) && ! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');
        }
    }
}
