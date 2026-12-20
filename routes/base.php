<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Base;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;

Route::get('/', [Base\IndexController::class, 'index'])->name('index')->fallback();
Route::get('/account', [Base\IndexController::class, 'index'])
    ->withoutMiddleware(RequireTwoFactorAuthentication::class)
    ->name('account');

Route::get('/locales/locale.json', Base\LocaleController::class)
    ->withoutMiddleware(['auth', RequireTwoFactorAuthentication::class])
    ->where('namespace', '.*');

// Public store pages: registration, email verification, pricing, and help center.
require __DIR__ . '/store-public.php';
require __DIR__ . '/store-knowledge.php';

// Payment gateway callbacks (CSRF-exempt, verified by signature in the controller).
require __DIR__ . '/store-webhooks.php';

// Register before the React catch-all so dedicated pages are not swallowed.
require __DIR__ . '/client-pages.php';

Route::get('/{react}', [Base\IndexController::class, 'index'])
    ->where('react', '^(?!(\/)?(api|auth|admin|daemon)).+');
