<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\ServerRequestController;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;

/*
|--------------------------------------------------------------------------
| Server Request Routes
|--------------------------------------------------------------------------
|
| Endpoint: /server-request
|
*/

$stack = Route::getGroupStack();
$hasWeb = false;
foreach ($stack as $group) {
    foreach ((array) ($group['middleware'] ?? []) as $item) {
        if ($item === 'web') {
            $hasWeb = true;
        }
    }
}

$middleware = $hasWeb ? [] : ['web'];
$middleware = array_merge($middleware, ['auth', 'auth.session', RequireTwoFactorAuthentication::class]);

Route::middleware($middleware)->group(function () {
    Route::get('/server-request', [ServerRequestController::class, 'create'])->name('server-request.create');
    Route::post('/server-request', [ServerRequestController::class, 'store'])->name('server-request.store');
});
