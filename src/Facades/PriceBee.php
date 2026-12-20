<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \PriceBee\Search\SearchResults search(string $query, int $page = 1, int $perPage = 20, ?float $minPrice = null, ?float $maxPrice = null, ?string $visitorId = null, bool $trackClicks = false, ?string $role = null)
 * @method static void searchClick(int $searchId, string $externalId, ?int $position = null)
 * @method static \PriceBee\Search\SearchInsights searchInsights(int $days = 30, ?string $role = null)
 * @method static \PriceBee\Account\Me me()
 * @method static string visitorId(string $id, string $secret)
 * @method static \PriceBee\MarketPrices\MarketPricesPage marketPrices(int $page = 1, int $perPage = 100)
 * @method static \Generator<int, \PriceBee\MarketPrices\ProductPrices> allMarketPrices(int $perPage = 100)
 * @method static list<\PriceBee\Feeds\Feed> feeds()
 * @method static \PriceBee\Offers\OfferChanges deactivateOffers(array $externalIds, ?int $holdHours = null, ?int $holdMinutes = null)
 * @method static \PriceBee\Offers\OfferChanges activateOffers(array $externalIds)
 * @method static \PriceBee\Webhooks\Settings\WebhookSettings webhook()
 * @method static \PriceBee\Webhooks\Settings\WebhookSettings updateWebhookEvents(array $events)
 *
 * @see \PriceBee\PriceBee
 */
final class PriceBee extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \PriceBee\PriceBee::class;
    }
}
