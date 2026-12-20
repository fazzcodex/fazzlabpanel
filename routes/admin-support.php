<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin;

/*
|--------------------------------------------------------------------------
| Admin Support Routes
|--------------------------------------------------------------------------
|
| Loaded inside routes/admin.php so the /admin prefix and admin middleware
| are inherited automatically.
|
*/
Route::group(['prefix' => 'tickets'], function () {
    Route::get('/', [Admin\TicketController::class, 'index'])->name('admin.tickets');
    Route::get('/{ticket}', [Admin\TicketController::class, 'view'])->name('admin.tickets.view');
    Route::post('/{ticket}/reply', [Admin\TicketController::class, 'reply'])->name('admin.tickets.reply');
    Route::post('/{ticket}/close', [Admin\TicketController::class, 'close'])->name('admin.tickets.close');
});
