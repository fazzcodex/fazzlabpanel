<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Client\StoreController;
use Pterodactyl\Http\Controllers\Client\FazzPageController;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePaymentMethod;
use Pterodactyl\Http\Middleware\Api\Client\RequirePlanFeature;

/*
|--------------------------------------------------------------------------
| Extra Client Store Pages
|--------------------------------------------------------------------------
|
| Dimuat di dalam grup middleware auth pada routes/client-pages.php.
|
*/
Route::get('/payment-methods', [StoreController::class, 'paymentMethods'])->name('store.payment-methods');
Route::post('/payment-methods', [StoreController::class, 'storePaymentMethod'])->name('store.payment-methods.store');
Route::delete('/payment-methods/{method}', [StoreController::class, 'destroyPaymentMethod'])->name('store.payment-methods.destroy');

Route::post('/orders/{order}/auto-renew', [StoreController::class, 'toggleAutoRenew'])
    ->middleware(RequirePlanFeature::class . ':auto_renew')->name('store.order.auto-renew');
Route::get('/orders/{order}/upgrade', [StoreController::class, 'upgrade'])->name('store.order.upgrade');
Route::post('/orders/{order}/upgrade', [StoreController::class, 'processUpgrade'])->name('store.order.upgrade.store');

Route::get('/wallet', [StoreController::class, 'wallet'])
    ->middleware(RequirePlanFeature::class . ':wallet')->name('store.wallet');
Route::post('/wallet/topup', [StoreController::class, 'topup'])
    ->middleware(RequirePlanFeature::class . ':wallet')->name('store.wallet.topup');
Route::post('/wallet/referral', [StoreController::class, 'applyReferral'])
    ->middleware(RequirePlanFeature::class . ':referral')->name('store.wallet.referral');
Route::post('/pricing/trial/{plan:slug}', [StoreController::class, 'startTrial'])
    ->middleware(RequirePlanFeature::class . ':trial')->name('store.trial.start');
Route::post('/orders/{order}/addon', [StoreController::class, 'buyAddon'])
    ->middleware(RequirePlanFeature::class . ':addons')->name('store.order.addon');

Route::middleware([RequirePlanFeature::class . ':migration'])->group(function () {
    Route::get('/pindah-vps', [StoreController::class, 'migrationIndex'])->name('store.migrations');
    Route::get('/orders/{order}/migrate', [StoreController::class, 'migrate'])->name('store.order.migrate');
    Route::post('/orders/{order}/migrate', [StoreController::class, 'processMigration'])->name('store.order.migrate.store');
});

Route::middleware([RequirePlanFeature::class . ':blueprints'])->group(function () {
    Route::get('/blueprints', [FazzPageController::class, 'blueprints'])->name('fazz.blueprints');
    Route::post('/blueprints', [FazzPageController::class, 'captureBlueprint'])->name('fazz.blueprints.store');
    Route::post('/blueprints/{blueprint}/deploy', [FazzPageController::class, 'deployBlueprint'])->name('fazz.blueprints.deploy');
    Route::post('/blueprints/{blueprint}/delete', [FazzPageController::class, 'destroyBlueprint'])->name('fazz.blueprints.destroy');
});
Route::get('/timeline', [FazzPageController::class, 'timeline'])->name('fazz.timeline');
Route::get('/billing', [FazzPageController::class, 'billing'])->name('fazz.billing');
Route::put('/billing', [FazzPageController::class, 'updateBilling'])->name('fazz.billing.update');
Route::put('/billing/telegram', [FazzPageController::class, 'updateTelegram'])->name('fazz.billing.telegram');
Route::put('/billing/contact', [FazzPageController::class, 'updateContact'])->name('fazz.billing.contact');
