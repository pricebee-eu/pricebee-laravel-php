<?php

return [

    // The shop's API token, from the PriceBee partner panel's API page
    'token' => env('PRICEBEE_TOKEN'),

    // Your country's PriceBee site: lt, lv, ee or es. Links in the answers point to it.
    'site' => env('PRICEBEE_SITE', 'lt'),

    // The API's full base URL instead of the site's, e.g. a local or staging PriceBee:
    // http://pricebee.test/api/v1/shop. Wins over the site when set.
    'base_url' => env('PRICEBEE_BASE_URL'),

    // Seconds per request
    'timeout' => env('PRICEBEE_TIMEOUT', 10),

    // Your integration's name for the User-Agent, e.g. my-shop-sync/2.1 (this package adds its own
    // and Laravel's version): it helps PriceBee help you when something goes wrong
    'user_agent' => env('PRICEBEE_USER_AGENT'),

    // Where the client logs its requests (debug), refused ones (warning) and failures (error):
    // null for the app's default log channel, a channel's name (config/logging.php) for its own,
    // false for none. Never the token; a visitor's search text only at debug.
    'log_channel' => env('PRICEBEE_LOG_CHANNEL'),

    'webhook' => [
        // The webhook's secret, from the partner panel's Webhooks page. The route below is
        // registered only when it's set.
        'secret' => env('PRICEBEE_WEBHOOK_SECRET'),

        // While rotating: the old secret, still accepted for the 24 hours PriceBee signs with both
        'previous_secret' => env('PRICEBEE_WEBHOOK_PREVIOUS_SECRET'),

        // The URL path PriceBee posts to: https://your-shop.example/pricebee/webhook
        'path' => env('PRICEBEE_WEBHOOK_PATH', 'pricebee/webhook'),

        // Middleware for the route, e.g. ['throttle:60,1']. No session or CSRF: it's signed.
        'middleware' => [],

        // How long a handled event's id is remembered, so a retry isn't handled twice (seconds;
        // PriceBee retries for about 6 hours). 0 to handle every delivery.
        'remember_events_for' => 60 * 60 * 24,

        // The cache store for that; null for the default one
        'cache_store' => null,
    ],

];
