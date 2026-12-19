<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Http;

use Illuminate\Contracts\Cache\Factory as Cache;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PriceBee\Laravel\Events\WebhookEventReceived;
use PriceBee\Webhooks\InvalidSignatureException;
use PriceBee\Webhooks\WebhookReceiver;

/**
 * POST pricebee/webhook: checks the delivery's signature, then dispatches each event it hasn't
 * handled yet as itself (TopPriceEntered, FeedFailed, ...) and as WebhookEventReceived. Answers 204,
 * or 400 for a delivery that isn't PriceBee's. A listener that throws makes it answer 500, so
 * PriceBee retries; the events already handled are skipped then.
 */
final class WebhookController
{
    public function __invoke(Request $request, WebhookReceiver $receiver, Dispatcher $events, Cache $cache): Response
    {
        try {
            $delivery = $receiver->receive($request->getContent(), $request->headers->all());
        } catch (InvalidSignatureException $e) {
            return new Response('Invalid signature', 400);
        }

        $rememberFor = (int) config('pricebee.webhook.remember_events_for', 0);
        $store = $cache->store(config('pricebee.webhook.cache_store'));

        foreach ($delivery->events as $event) {
            $key = 'pricebee:webhook-event:'.$event->id;
            if ($rememberFor > 0 && $store->has($key)) {
                continue;
            }

            $events->dispatch($event);
            $events->dispatch(new WebhookEventReceived($event, $delivery));

            if ($rememberFor > 0) {
                $store->put($key, true, $rememberFor);
            }
        }

        return new Response('', 204);
    }
}
