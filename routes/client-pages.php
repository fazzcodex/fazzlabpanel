<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Client;

/*
|--------------------------------------------------------------------------
| Client Pages
|--------------------------------------------------------------------------
|
| Loaded inside routes/base.php, which already applies the web session and
| two-factor middleware. These pages additionally require an authenticated
| user and stay above the React catch-all.
|
*/
Route::middleware('auth')->group(function () {
    Route::get('/marketplace', [Client\MarketplaceController::class, 'index'])->name('marketplace.index');
    Route::get('/marketplace/{egg:id}/create', [Client\MarketplaceController::class, 'create'])->name('marketplace.create');
    Route::post('/marketplace/{egg:id}', [Client\MarketplaceController::class, 'store'])->name('marketplace.store');

    Route::get('/tickets', [Client\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [Client\TicketController::class, 'show'])->name('tickets.view');
    Route::post('/tickets', [Client\TicketController::class, 'store'])
        ->middleware('turnstile')
        ->name('tickets.store');
    Route::post('/tickets/{ticket}/reply', [Client\TicketController::class, 'reply'])
        ->middleware('turnstile')
        ->name('tickets.reply');

    require __DIR__ . '/store-client.php';
    require __DIR__ . '/store-extra.php';
    require __DIR__ . '/store-invoices.php';
    require __DIR__ . '/server-requests.php';
});
