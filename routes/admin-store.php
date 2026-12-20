<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\GiveawayController;
use Pterodactyl\Http\Controllers\Admin\StoreController;

Route::group(['prefix' => 'store'], function () {
    Route::get('/', [StoreController::class, 'dashboard'])->name('admin.store');

    Route::get('/plans', [StoreController::class, 'plans'])->name('admin.store.plans');
    Route::get('/plans/new', [StoreController::class, 'createPlan'])->name('admin.store.plans.new');
    Route::post('/plans', [StoreController::class, 'storePlan'])->name('admin.store.plans.store');
    Route::get('/plans/{plan:id}/edit', [StoreController::class, 'editPlan'])->name('admin.store.plans.edit');
    Route::patch('/plans/{plan:id}', [StoreController::class, 'updatePlan'])->name('admin.store.plans.update');
    Route::delete('/plans/{plan:id}', [StoreController::class, 'destroyPlan'])->name('admin.store.plans.destroy');

    Route::get('/settings', [StoreController::class, 'settings'])->name('admin.store.settings');
    Route::patch('/settings', [StoreController::class, 'updateSettings'])->name('admin.store.settings.update');

    Route::get('/orders', [StoreController::class, 'orders'])->name('admin.store.orders');
    Route::get('/orders/{order}', [StoreController::class, 'viewOrder'])->name('admin.store.orders.view');
    Route::post('/orders/{order}/verify', [StoreController::class, 'verifyOrder'])->name('admin.store.orders.verify');
    Route::post('/orders/{order}/refund', [StoreController::class, 'refundOrder'])->name('admin.store.orders.refund');
    Route::post('/orders/{order}/cancel', [StoreController::class, 'cancelOrder'])->name('admin.store.orders.cancel');

    Route::get('/giveaways', [GiveawayController::class, 'index'])->name('admin.store.giveaways');
    Route::get('/giveaways/new', [GiveawayController::class, 'create'])->name('admin.store.giveaways.new');
    Route::post('/giveaways', [GiveawayController::class, 'store'])->name('admin.store.giveaways.store');
    Route::get('/giveaways/{giveaway:slug}', [GiveawayController::class, 'show'])->name('admin.store.giveaways.show');
    Route::get('/giveaways/{giveaway:slug}/edit', [GiveawayController::class, 'edit'])->name('admin.store.giveaways.edit');
    Route::patch('/giveaways/{giveaway:slug}', [GiveawayController::class, 'update'])->name('admin.store.giveaways.update');
    Route::post('/giveaways/{giveaway:slug}/draw', [GiveawayController::class, 'draw'])->name('admin.store.giveaways.draw');
    Route::post('/giveaways/{giveaway:slug}/cancel', [GiveawayController::class, 'cancel'])->name('admin.store.giveaways.cancel');
    Route::delete('/giveaways/{giveaway:slug}', [GiveawayController::class, 'destroy'])->name('admin.store.giveaways.destroy');

    Route::get('/coupons', [StoreController::class, 'coupons'])->name('admin.store.coupons');
    Route::post('/coupons', [StoreController::class, 'storeCoupon'])->name('admin.store.coupons.store');
    Route::delete('/coupons/{coupon:code}', [StoreController::class, 'destroyCoupon'])->name('admin.store.coupons.destroy');
});
