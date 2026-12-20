<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Auth\RegisterController;
use Pterodactyl\Http\Controllers\Client\GiveawayController;
use Pterodactyl\Http\Controllers\Client\StoreController;
use Pterodactyl\Http\Controllers\Client\StatusPageController;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;
use Pterodactyl\Http\Middleware\Api\Client\RequirePlanFeature;

/*
|--------------------------------------------------------------------------
| Public Store Pages
|--------------------------------------------------------------------------
|
| Dimuat dari routes/base.php sebelum React catch-all. Middleware sesi dan
| autentikasi dua faktor dari grup induk tidak diperlukan untuk halaman ini.
|
*/
Route::withoutMiddleware(['auth', 'auth.session', RequireTwoFactorAuthentication::class])->group(function () {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('turnstile')
        ->name('register.store');
    Route::get('/register/verify/{user:id}/{hash}', [RegisterController::class, 'verify'])->name('register.verify');
    Route::post('/register/verify/resend', [RegisterController::class, 'resend'])
        ->middleware(['turnstile', 'throttle:5,10'])
        ->name('register.verify.resend');
    Route::get('/register/verify-notice', [RegisterController::class, 'notice'])->name('register.notice');
    Route::get('/pricing', [StoreController::class, 'pricing'])->name('store.pricing');
    Route::get('/giveaway', [GiveawayController::class, 'index'])->name('giveaway.index');
    Route::get('/giveaway/{giveaway:slug}', [GiveawayController::class, 'show'])->name('giveaway.show');
    Route::middleware([RequirePlanFeature::class . ':status_page'])->group(function () {
        Route::get('/status', [StatusPageController::class, 'index'])->name('status.index');
        Route::post('/status/subscribe', [StatusPageController::class, 'subscribe'])
            ->middleware('turnstile')
            ->name('status.subscribe');
    });
});
