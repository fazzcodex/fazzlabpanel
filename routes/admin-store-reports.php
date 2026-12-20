<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\StoreReportController;

/*
|--------------------------------------------------------------------------
| Laporan Toko
|--------------------------------------------------------------------------
|
| Dimuat dari routes/admin.php sehingga URL akhirnya adalah /admin/store/...
|
*/

Route::get('/store/reports', [StoreReportController::class, 'index'])->name('admin.store.reports');
Route::get('/store/reports/orders.csv', [StoreReportController::class, 'ordersCsv'])->name('admin.store.reports.orders');
Route::get('/store/reports/invoices.csv', [StoreReportController::class, 'invoicesCsv'])->name('admin.store.reports.invoices');
