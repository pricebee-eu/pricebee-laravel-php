# PriceBee for Laravel (PHP)

Laravel integration for the PriceBee Shop API, for shops listed on PriceBee
([pricebee.lt](https://pricebee.lt), [pricebee.lv](https://pricebee.lv),
[pricebee.ee](https://pricebee.ee), [pricebee.es](https://pricebee.es)): put PriceBee's search in
your site's search box, see how your products are priced across the market, and get PriceBee's
webhooks as Laravel events.

Built on [`pricebee/pricebee-php`](https://github.com/pricebee-eu/pricebee-php); its README covers
everything the client returns. Laravel 12 or 13.

```bash
composer require pricebee/pricebee-laravel-php
```

## Setup

Create a token for your shop on the PriceBee partner panel's **API** page, and add it to `.env`:

```dotenv
PRICEBEE_TOKEN=your-token
PRICEBEE_SITE=lt   # your country's site: lt, lv, ee or es
```

To name your integration in the requests' User-Agent (it helps PriceBee help you when something
goes wrong; this package already adds its own name and Laravel's version):

```dotenv
PRICEBEE_USER_AGENT=my-shop-sync/2.1
```

To call another PriceBee, e.g. a local or staging one, set the API's full base URL instead; it wins
over the site:

```dotenv
PRICEBEE_BASE_URL=http://pricebee.test/api/v1/shop
```

The client logs to your app's default log channel: each request at `debug` (method, path, status,
duration, a search's `search_id`), refused requests at `warning`, server errors and no answer at
`error`. Never the token, and a visitor's search text only at `debug`. Which lines you keep follows
your channel's level: with Laravel's default `LOG_LEVEL=debug` that's every request, with `warning`
only the problems. To keep PriceBee quieter than the rest of your app, give it a channel of its own
in `config/logging.php`, e.g. its own file with its own `level`:

```php
'channels' => [
    // ...
    'pricebee' => [
        'driver' => 'single',
        'path' => storage_path('logs/pricebee.log'),
        'level' => 'warning',
    ],
],
```

and name it, or turn PriceBee's logging off:

```dotenv
PRICEBEE_LOG_CHANNEL=pricebee   # or false for none
```

A channel that isn't defined doesn't break anything: Laravel logs to its emergency log instead, with
"Log [pricebee] is not defined".

`php artisan about` shows a PriceBee section: the API address it calls, whether the token is set
(never the token itself), the log channel and the webhook route.

To change more (the webhook path, its middleware, the cache), publish the config:

```bash
php artisan vendor:publish --tag=pricebee-config
```

## Search and market prices

```php
use PriceBee\Laravel\Facades\PriceBee;

$results = PriceBee::search($request->input('q'), perPage: 20);

foreach ($results as $result) {
    // $result->externalId is the id from your feed: look the product up in your own catalogue
}

foreach (PriceBee::allMarketPrices() as $prices) {
    $lowest = $prices->cheapestMarketOffer();
}
```

When an offer sells out, take it off PriceBee at once instead of waiting for your next feed import
(a token allowed **Offer availability**, free on every plan):

```php
PriceBee::deactivateOffers(['SKU-4471'], holdHours: 6); // stays down 6 hours even if your feed still lists it
PriceBee::activateOffers(['SKU-4471']);                 // back in stock
```

Your feeds and how their recent imports went (a token allowed **Feed status**):

```php
foreach (PriceBee::feeds() as $feed) {
    $feed->lastImport()?->succeeded(); // and ->reason, ->error, ->offersRead, ...
}
```

Who the token is and the searches left this month (free, any token):

```php
$me = PriceBee::me();
$me->can('search:read');
echo $me->shopTitle, ': ', $me->searchesLeft(), ' searches left';
```

Tell one visitor's searches from another's, and report the results they open (from your server, never
the browser: the token must stay secret). Clicks are free:

```php
$results = PriceBee::search($q, visitorId: \PriceBee\PriceBee::visitorId(session()->getId(), $secret), trackClicks: true);
// keep $results->searchId with the page; when a visitor opens a result:
PriceBee::searchClick($searchId, $result->externalId, position: 1);
```

What your visitors searched and clicked over the last 30 days (up to 90): the top queries, the ones
that found nothing and the ones nobody clicked:

```php
foreach (PriceBee::searchInsights(30)->foundNothing as $stats) {
    echo $stats->query, ': ', $stats->searches, PHP_EOL;
}
```

Or inject `PriceBee\PriceBee` wherever you need it; the container gives you one configured client.
Errors are exceptions: see the client's README.

## Webhooks

Add the webhook's secret from the partner panel's **Webhooks** page to `.env`, and give PriceBee
your URL, `https://your-shop.example/pricebee/webhook`:

```dotenv
PRICEBEE_WEBHOOK_SECRET=whsec_...
```

The route exists once the secret is set. It checks each delivery's signature (400 if it isn't
from PriceBee), skips events it has already handled, and dispatches every event as a Laravel event,
twice: as itself, for listeners of one type, and as `WebhookEventReceived`, for listeners of all of
them.

```php
use Illuminate\Support\Facades\Event;
use PriceBee\Laravel\Events\WebhookEventReceived;
use PriceBee\Webhooks\Events\FeedFailed;
use PriceBee\Webhooks\Events\TopPriceEntered;

Event::listen(function (TopPriceEntered $event) {
    // $event->productTitle(), $event->rank(), $event->externalId(), $event->top()
});

Event::listen(function (FeedFailed $event) {
    // $event->reason(), $event->error()
});

Event::listen(function (WebhookEventReceived $received) {
    logger('PriceBee event', ['type' => $received->event->type, 'data' => $received->event->data]);
});
```

PriceBee waits 5 seconds for an answer. Anything slow (sending mail, calling other APIs) belongs
in a queued listener: implement `ShouldQueue`.

If a listener throws, the route answers 500 and PriceBee retries the delivery later. The events
handled before the failure are skipped then; the rest run again. Handled event ids are kept in the
cache for a day (`pricebee.webhook.remember_events_for`).

**Rotating the secret:** PriceBee signs with the old secret too for 24 hours. Put the new one in
`PRICEBEE_WEBHOOK_SECRET` and the old one in `PRICEBEE_WEBHOOK_PREVIOUS_SECRET`, and drop the old
one after a day.

The route has no session or CSRF middleware (it's signed). It runs your `pricebee.webhook.middleware`,
e.g. `['throttle:60,1']`. With `php artisan route:cache`, the secret has to be set when the cache is
built.

## Development

```bash
composer install
vendor/bin/phpunit
```

## License

MIT
