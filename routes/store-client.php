<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Client\GiveawayController;
use Pterodactyl\Http\Controllers\Client\StoreController;

/*
|--------------------------------------------------------------------------
| Client Store Pages
|--------------------------------------------------------------------------
|
| Dimuat di dalam grup middleware auth pada routes/client-pages.php.
|
*/
Route::post('/giveaway/{giveaway:slug}/join', [GiveawayController::class, 'enter'])
    ->middleware('turnstile')
    ->name('giveaway.enter');

Route::get('/checkout/{plan:slug}', [StoreController::class, 'checkout'])->name('store.checkout');
Route::post('/checkout/{plan:slug}', [StoreController::class, 'processCheckout'])->name('store.checkout.store');
Route::get('/orders', [StoreController::class, 'orders'])->name('store.orders');
Route::get('/orders/{order}', [StoreController::class, 'order'])->name('store.order');
Route::get('/orders/{order}/invoice', [StoreController::class, 'invoice'])->name('store.order.invoice');
Route::post('/orders/{order}/pay', [StoreController::class, 'markPaid'])->name('store.order.pay');
Route::post('/orders/{order}/wallet', [StoreController::class, 'payWithWallet'])->name('store.order.wallet');
Route::post('/orders/{order}/qris', [StoreController::class, 'createQris'])->name('store.order.qris.create');
Route::post('/orders/{order}/qris/check', [StoreController::class, 'checkQris'])->name('store.order.qris.check');
Route::post('/orders/{order}/renew', [StoreController::class, 'renew'])->name('store.order.renew');
