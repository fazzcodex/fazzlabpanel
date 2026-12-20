<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin;
use Pterodactyl\Http\Middleware\AdminAuthenticate;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;

/*
|--------------------------------------------------------------------------
| Extra Administration Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin
|
| This file can be included from routes/admin.php (which already carries the
| /admin prefix and admin middleware) or loaded beside it. In the latter case
| the same middleware and prefix are applied here so the routes stay guarded.
|
*/

$registerRoutes = function (): void {
    /*
    |--------------------------------------------------------------------------
    | Server Request Controller Routes
    |--------------------------------------------------------------------------
    |
    | Endpoint: /admin/requests
    |
    */
    Route::group(['prefix' => 'requests'], function () {
        Route::get('/', [Admin\ServerRequestController::class, 'index'])->name('admin.requests');
        Route::post('/{serverRequest:id}/approve', [Admin\ServerRequestController::class, 'approve'])
            ->name('admin.requests.approve');
        Route::post('/{serverRequest:id}/reject', [Admin\ServerRequestController::class, 'reject'])
            ->name('admin.requests.reject');
    });

    /*
    |--------------------------------------------------------------------------
    | Bulk Allocation Routes
    |--------------------------------------------------------------------------
    |
    | Endpoint: /admin/nodes/{node}/allocations
    |
    */
    Route::group(['prefix' => 'nodes'], function () {
        Route::get('/{node:id}/allocations', [Admin\AllocationBulkController::class, 'index'])
            ->name('admin.nodes.allocations');
        Route::post('/{node:id}/allocations/bulk', [Admin\AllocationBulkController::class, 'bulk'])
            ->name('admin.nodes.allocations.bulk');
    });

    /*
    |--------------------------------------------------------------------------
    | Maintenance Routes
    |--------------------------------------------------------------------------
    |
    | Endpoint: /admin/maintenance
    |
    */
    Route::get('/maintenance', [Admin\MaintenanceController::class, 'index'])->name('admin.maintenance');
    Route::post('/maintenance', [Admin\MaintenanceController::class, 'store'])->name('admin.maintenance.store');
};

$stack = Route::getGroupStack();
$middleware = [];
$hasWeb = false;
$hasAdmin = false;
$hasAdminPrefix = false;

foreach ($stack as $group) {
    foreach ((array) ($group['middleware'] ?? []) as $item) {
        if ($item === 'web') {
            $hasWeb = true;
        }

        if (is_string($item) && $item === AdminAuthenticate::class) {
            $hasAdmin = true;
        }
    }

    if (trim((string) ($group['prefix'] ?? ''), '/') === 'admin') {
        $hasAdminPrefix = true;
    }
}

if (!$hasWeb) {
    $middleware[] = 'web';
}

if (!$hasAdmin) {
    $middleware = array_merge($middleware, [
        'auth.session',
        RequireTwoFactorAuthentication::class,
        AdminAuthenticate::class,
    ]);
}

if ($hasAdminPrefix) {
    if (!empty($middleware)) {
        Route::middleware($middleware)->group($registerRoutes);
    } else {
        $registerRoutes();
    }
} else {
    Route::middleware($middleware)->prefix('/admin')->group($registerRoutes);
}
