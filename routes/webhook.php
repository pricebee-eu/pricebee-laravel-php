<?php

use Illuminate\Support\Facades\Route;
use PriceBee\Laravel\Http\WebhookController;

Route::post(config('pricebee.webhook.path'), WebhookController::class)
    ->middleware(config('pricebee.webhook.middleware', []))
    ->name('pricebee.webhook');
