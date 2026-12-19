# Changelog

## 1.0.1

- A PriceBee section in `php artisan about`: site, token set or not, webhook route, version.

## 1.0.0

- `PriceBee` facade and container binding, configured from `.env` (`PRICEBEE_TOKEN`, `PRICEBEE_SITE`).
- `POST /pricebee/webhook`: checks the signature (the previous secret too while rotating), skips events already handled, and dispatches each event as itself (`TopPriceEntered`, `FeedFailed`, ...) and as `WebhookEventReceived`.
- Laravel 12 and 13.
