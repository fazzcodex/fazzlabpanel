<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Pterodactyl\Http\Controllers\Webhook\PaymentWebhookController;
use Pterodactyl\Http\Controllers\Webhook\TelegramWebhookController;

Route::post('/webhooks/payment/{gateway}', PaymentWebhookController::class)
    ->withoutMiddleware(VerifyCsrfToken::class)
    ->where('gateway', 'midtrans|xendit|stripe|manual')
    ->name('store.webhook');

Route::post('/webhooks/telegram', TelegramWebhookController::class)
    ->withoutMiddleware(VerifyCsrfToken::class)
    ->name('store.telegram.webhook');
