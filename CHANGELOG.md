# Changelog

## 1.5.0

- The client logs through Laravel: each request at `debug`, refused requests at `warning`, server errors and no answer at `error`, to the default log channel; `PRICEBEE_LOG_CHANNEL` (config `pricebee.log_channel`) for a channel of its own or `false` for none. `php artisan about` shows it. Needs `pricebee/pricebee-php` 1.8.

## 1.4.0

- Needs `pricebee/pricebee-php` 1.6: `me()`, visitor ids and click tracking (`search(visitorId:, trackClicks:)`, `searchClick()`), the search's `role`, and `searchInsights()` (per role too) and the facade lists them; README examples.

## 1.3.0

- The User-Agent names this package and Laravel's version (`pricebee-laravel-php/1.3.0 Laravel/12.40.1`), plus `PRICEBEE_USER_AGENT` for your own integration's name. Needs `pricebee/pricebee-php` 1.3.

## 1.2.0

- Needs `pricebee/pricebee-php` 1.2: `PriceBee::feeds()` lists your feeds with their recent imports.

## 1.1.0

- Needs `pricebee/pricebee-php` 1.1: `PriceBee::deactivateOffers()` and `PriceBee::activateOffers()` take offers off PriceBee at once and bring them back.

## 1.0.2

- `PRICEBEE_BASE_URL` (`pricebee.base_url`): call any PriceBee API, e.g. a local or staging one; wins over the site. `php artisan about` shows the API address.

## 1.0.1

- A PriceBee section in `php artisan about`: site, token set or not, webhook route, version.

## 1.0.0

- `PriceBee` facade and container binding, configured from `.env` (`PRICEBEE_TOKEN`, `PRICEBEE_SITE`).
- `POST /pricebee/webhook`: checks the signature (the previous secret too while rotating), skips events already handled, and dispatches each event as itself (`TopPriceEntered`, `FeedFailed`, ...) and as `WebhookEventReceived`.
- Laravel 12 and 13.
