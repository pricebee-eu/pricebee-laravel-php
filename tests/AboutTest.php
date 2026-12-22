<?php

declare(strict_types=1);

namespace PriceBee\Laravel\Tests;

use Illuminate\Support\Facades\Artisan;

final class AboutTest extends TestCase
{
    public function test_artisan_about_says_whether_it_is_set_up(): void
    {
        Artisan::call('about', ['--json' => true]);
        $about = json_decode(Artisan::output(), true);

        // "PriceBee" becomes price_bee in the JSON
        $this->assertSame(['api' => 'https://pricebee.lv/api/v1/shop', 'token' => 'SET', 'webhook' => 'POST /pricebee/webhook'], array_intersect_key($about['price_bee'], array_flip(['api', 'token', 'webhook'])));
        $this->assertSame('default channel (stack)', $about['price_bee']['log']);
        $this->assertStringNotContainsString('test-token', Artisan::output());
    }
}
