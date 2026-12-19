<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Tests;

use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PriceBee\Laravel\Events\WebhookEventReceived;
use PriceBee\Webhooks\Events\FeedFailed;
use PriceBee\Webhooks\Events\TopPriceEntered;
use StandardWebhooks\Webhook;

final class WebhookTest extends TestCase
{
    private function deliver(string $secret = self::SECRET, ?string $body = null): TestResponse
    {
        $body ??= (string) file_get_contents(__DIR__.'/fixtures/webhook-delivery.json');
        $id = 'dlv_01kcx7r2m3p8q9t0v1w2x3y4z5';
        $timestamp = time();

        return $this->call('POST', '/pricebee/webhook', [], [], [], [
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
            'HTTP_WEBHOOK_SIGNATURE' => (new Webhook($secret))->sign($id, $timestamp, $body),
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    public function test_each_event_is_dispatched_as_itself_and_as_webhook_event_received(): void
    {
        Event::fake();

        $this->deliver()->assertNoContent();

        Event::assertDispatched(TopPriceEntered::class, fn (TopPriceEntered $event) => $event->rank() === 1 && $event->productTitle() === 'Dyson V15 Detect');
        Event::assertDispatched(FeedFailed::class, fn (FeedFailed $event) => $event->reason() === 'download_failed');
        Event::assertDispatchedTimes(WebhookEventReceived::class, 6);
    }

    public function test_a_retry_is_not_handled_twice(): void
    {
        Event::fake();

        $this->deliver()->assertNoContent();
        $this->deliver()->assertNoContent();

        Event::assertDispatchedTimes(WebhookEventReceived::class, 6);
    }

    public function test_while_rotating_the_previous_secret_is_accepted(): void
    {
        Event::fake();

        $this->deliver(self::OLD_SECRET)->assertNoContent();

        Event::assertDispatchedTimes(WebhookEventReceived::class, 6);
    }

    public function test_a_delivery_not_signed_by_pricebee_is_refused(): void
    {
        Event::fake();

        $this->deliver('whsec_'.base64_encode(random_bytes(32)))->assertStatus(400);
        $this->postJson('/pricebee/webhook', ['events' => []])->assertStatus(400);

        Event::assertNotDispatched(WebhookEventReceived::class);
    }

    public function test_a_failing_listener_gets_a_retry_for_the_events_left(): void
    {
        $handled = [];
        $fail = true;
        Event::listen(WebhookEventReceived::class, function (WebhookEventReceived $received) use (&$handled, &$fail) {
            if ($received->event->id === 'evt_03' && $fail) {
                throw new \RuntimeException('Our database is down');
            }
            $handled[] = $received->event->id;
        });

        $this->deliver()->assertStatus(500);
        $fail = false;
        $this->deliver()->assertNoContent();

        $this->assertSame(['evt_01', 'evt_02', 'evt_03', 'evt_04', 'evt_05', 'evt_06'], $handled);
    }
}
