<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin;

/*
|--------------------------------------------------------------------------
| Admin Content Controller Routes
|--------------------------------------------------------------------------
|
| This file follows the same style as routes/admin.php: it contains only
| relative paths and is expected to be loaded inside the admin route group
| (web + auth.session + two-factor + AdminAuthenticate, with the /admin
| prefix applied by the RouteServiceProvider).
|
| Endpoint: /admin/updates
|
*/
Route::get('/updates', [Admin\UpdateCenterController::class, 'index'])->name('admin.updates');

/*
|--------------------------------------------------------------------------
| Email Template Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/settings/templates
|
*/
Route::group(['prefix' => 'settings'], function () {
    Route::get('/templates', [Admin\Settings\EmailTemplateController::class, 'index'])->name('admin.settings.templates');
    Route::put('/templates/{key}', [Admin\Settings\EmailTemplateController::class, 'update'])->name('admin.settings.templates.update');
});
