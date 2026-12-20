<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Client\StoreInvoiceController;

/*
|--------------------------------------------------------------------------
| Invoice Pesanan Toko
|--------------------------------------------------------------------------
|
| Dimuat di dalam grup middleware auth pada routes/client-pages.php.
|
*/
Route::get('/orders/{order}/invoice.pdf', [StoreInvoiceController::class, 'download'])
    ->name('store.order.invoice.pdf');

Route::post('/orders/{order}/invoice/email', [StoreInvoiceController::class, 'email'])
    ->name('store.order.invoice.email');
