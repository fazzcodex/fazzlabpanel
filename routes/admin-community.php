<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin;

/*
|--------------------------------------------------------------------------
| Admin Community Routes
|--------------------------------------------------------------------------
|
| Loaded inside routes/admin.php so the /admin prefix and admin middleware
| are inherited automatically.
|
*/
Route::get('/announcements', [Admin\AnnouncementController::class, 'index'])->name('admin.announcements');
Route::get('/announcements/new', [Admin\AnnouncementController::class, 'create'])->name('admin.announcements.new');
Route::post('/announcements', [Admin\AnnouncementController::class, 'store'])->name('admin.announcements.store');
Route::get('/announcements/{announcement:id}/edit', [Admin\AnnouncementController::class, 'edit'])
    ->name('admin.announcements.edit');
Route::patch('/announcements/{announcement:id}', [Admin\AnnouncementController::class, 'update'])
    ->name('admin.announcements.update');
Route::delete('/announcements/{announcement:id}', [Admin\AnnouncementController::class, 'destroy'])
    ->name('admin.announcements.destroy');

Route::get('/activity', [Admin\ActivityLogController::class, 'index'])->name('admin.activity');
