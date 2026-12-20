<?php

use Pterodactyl\Enum\ResourceLimit;
use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Api\Client;
use Pterodactyl\Http\Middleware\Activity\ServerSubject;
use Pterodactyl\Http\Middleware\Activity\AccountSubject;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;
use Pterodactyl\Http\Middleware\Api\Client\Server\ResourceBelongsToServer;
use Pterodactyl\Http\Middleware\Api\Client\Server\AuthenticateServerAccess;
use Pterodactyl\Http\Middleware\Api\Client\Server\BlockServerMaintenance;
use Pterodactyl\Http\Middleware\Api\Client\RequirePlanFeature;

/*
|--------------------------------------------------------------------------
| Client Control API
|--------------------------------------------------------------------------
|
| Endpoint: /api/client
|
*/
Route::get('/', [Client\ClientController::class, 'index'])->name('api:client.index');
Route::get('/permissions', [Client\ClientController::class, 'permissions']);
Route::get('/announcements', [Client\AnnouncementController::class, 'index'])->name('api:client.announcements');

Route::prefix('/account')->middleware(AccountSubject::class)->group(function () {
    Route::prefix('/')->withoutMiddleware(RequireTwoFactorAuthentication::class)->group(function () {
        Route::get('/', [Client\AccountController::class, 'index'])->name('api:client.account');
        Route::get('/two-factor', [Client\TwoFactorController::class, 'index']);
        Route::post('/two-factor', [Client\TwoFactorController::class, 'store']);
        Route::post('/two-factor/disable', [Client\TwoFactorController::class, 'delete']);
    });

    Route::put('/email', [Client\AccountController::class, 'updateEmail'])
        ->middleware('throttle')
        ->name('api:client.account.update-email');
    Route::put('/password', [Client\AccountController::class, 'updatePassword'])->name('api:client.account.update-password');

    Route::get('/activity', Client\ActivityLogController::class)->name('api:client.account.activity');

    Route::get('/api-keys', [Client\ApiKeyController::class, 'index']);
    Route::post('/api-keys', [Client\ApiKeyController::class, 'store']);
    Route::delete('/api-keys/{identifier}', [Client\ApiKeyController::class, 'delete']);

    Route::get('/sessions', [Client\SessionController::class, 'index']);
    Route::delete('/sessions/{id}', [Client\SessionController::class, 'destroy']);
    Route::delete('/sessions', [Client\SessionController::class, 'destroyAll']);

    // Fitur khas FazzLab yang bersifat akun.
    Route::get('/timeline', [Client\FazzFeatureController::class, 'timeline']);
    Route::get('/security', [Client\FazzFeatureController::class, 'security']);
    Route::get('/health', [Client\FazzFeatureController::class, 'healthOverview'])
        ->middleware(RequirePlanFeature::class . ':health_score');
    Route::get('/billing', [Client\FazzFeatureController::class, 'billing']);
    Route::put('/billing', [Client\FazzFeatureController::class, 'updateBilling']);
    Route::put('/telegram', [Client\FazzFeatureController::class, 'updateTelegram']);
    Route::get('/migrations', [Client\FazzFeatureController::class, 'migrations'])
        ->middleware(RequirePlanFeature::class . ':migration');
    Route::get('/features', [Client\FazzFeatureController::class, 'features']);
    Route::get('/pools', [Client\FazzFeatureController::class, 'pools'])
        ->middleware(RequirePlanFeature::class . ':pooling');

    // Jadwal ON/OFF dan Mode Ujian.
    Route::middleware([RequirePlanFeature::class . ':power_schedule'])->group(function () {
        Route::get('/power', [Client\FazzPowerController::class, 'index']);
        Route::post('/power', [Client\FazzPowerController::class, 'store']);
        Route::put('/power/{schedule}', [Client\FazzPowerController::class, 'update']);
        Route::delete('/power/{schedule}', [Client\FazzPowerController::class, 'destroy']);
        Route::get('/exam', [Client\FazzPowerController::class, 'examStatus']);
        Route::post('/exam', [Client\FazzPowerController::class, 'activateExam']);
        Route::delete('/exam', [Client\FazzPowerController::class, 'deactivateExam']);
    });
    Route::middleware([RequirePlanFeature::class . ':blueprints'])->group(function () {
        Route::get('/blueprints', [Client\FazzFeatureController::class, 'blueprints']);
        Route::post('/blueprints/{blueprint}/deploy', [Client\FazzFeatureController::class, 'deployBlueprint']);
        Route::delete('/blueprints/{blueprint}', [Client\FazzFeatureController::class, 'destroyBlueprint']);
    });

    Route::prefix('/ssh-keys')->group(function () {
        Route::get('/', [Client\SSHKeyController::class, 'index']);
        Route::post('/', [Client\SSHKeyController::class, 'store']);
        Route::post('/remove', [Client\SSHKeyController::class, 'delete']);
    });
});

/*
|--------------------------------------------------------------------------
| Client Control API
|--------------------------------------------------------------------------
|
| Endpoint: /api/client/servers/{server}
|
*/
Route::group([
    'prefix' => '/servers/{server}',
    'middleware' => [
        ServerSubject::class,
        AuthenticateServerAccess::class,
        BlockServerMaintenance::class,
        ResourceBelongsToServer::class,
    ],
], function () {
    Route::get('/', [Client\Servers\ServerController::class, 'index'])->name('api:client:server.view');
    Route::middleware([ResourceLimit::Websocket->middleware()])
        ->get('/websocket', Client\Servers\WebsocketController::class)
        ->name('api:client:server.ws');
    Route::get('/terminal', [Client\Servers\TerminalController::class, 'index'])
        ->name('api:client:server.terminal');
    Route::post('/terminal', [Client\Servers\TerminalController::class, 'store'])
        ->name('api:client:server.terminal.store');
    Route::delete('/terminal', [Client\Servers\TerminalController::class, 'destroy'])
        ->name('api:client:server.terminal.destroy');
    Route::get('/resources', Client\Servers\ResourceUtilizationController::class)->name('api:client:server.resources');
    Route::get('/activity', Client\Servers\ActivityLogController::class)->name('api:client:server.activity');
    Route::get('/maintenance-state', [Client\Servers\MaintenanceStateController::class, 'index'])
        ->name('api:client:server.maintenance-state');

    // Fitur khas FazzLab yang bersifat per-server.
    Route::prefix('/fazz')->group(function () {
        Route::middleware([RequirePlanFeature::class . ':secrets'])->group(function () {
            Route::get('/secrets', [Client\FazzFeatureController::class, 'secrets']);
            Route::post('/secrets', [Client\FazzFeatureController::class, 'storeSecret']);
            Route::get('/secrets/{key}/history', [Client\FazzFeatureController::class, 'secretHistory']);
            Route::post('/secrets/{secret}/rollback', [Client\FazzFeatureController::class, 'rollbackSecret']);
            Route::delete('/secrets/{secret}', [Client\FazzFeatureController::class, 'destroySecret']);
        });

        Route::middleware([RequirePlanFeature::class . ':health_score'])->group(function () {
            Route::get('/health', [Client\FazzFeatureController::class, 'health']);
        });

        Route::middleware([RequirePlanFeature::class . ':file_history'])->group(function () {
            Route::get('/file-history', [Client\FazzFeatureController::class, 'fileHistory']);
            Route::get('/file-history/files', [Client\FazzFeatureController::class, 'backupFiles']);
            Route::post('/file-history/restore', [Client\FazzFeatureController::class, 'restoreFile']);
            Route::post('/file-history/decompress', [Client\FazzFeatureController::class, 'decompressArchive']);
        });

        Route::middleware([RequirePlanFeature::class . ':bandwidth'])->group(function () {
            Route::get('/bandwidth', [Client\FazzFeatureController::class, 'bandwidth']);
            Route::post('/bandwidth/topup', [Client\FazzFeatureController::class, 'topupBandwidth']);
        });

        Route::middleware([RequirePlanFeature::class . ':autoheal'])->group(function () {
            Route::get('/autoheal', [Client\FazzFeatureController::class, 'autoheal']);
            Route::put('/autoheal', [Client\FazzFeatureController::class, 'updateAutoheal']);
        });

        Route::middleware([RequirePlanFeature::class . ':backup_vault'])->group(function () {
            Route::get('/backup-schedule', [Client\FazzFeatureController::class, 'backupSchedule']);
            Route::put('/backup-schedule', [Client\FazzFeatureController::class, 'updateBackupSchedule']);
            Route::post('/backup-schedule/preview', [Client\FazzFeatureController::class, 'backupPreview']);
            Route::get('/backup-telegram', [Client\FazzFeatureController::class, 'backupTelegram']);
            Route::put('/backup-telegram', [Client\FazzFeatureController::class, 'updateBackupTelegram']);
            Route::post('/backup-telegram/send', [Client\FazzFeatureController::class, 'sendBackupTelegram']);
        });

        Route::middleware([RequirePlanFeature::class . ':blueprints'])->group(function () {
            Route::post('/blueprints', [Client\FazzFeatureController::class, 'captureBlueprint']);
        });

        Route::middleware([RequirePlanFeature::class . ':staging'])->group(function () {
            Route::get('/clones', [Client\FazzFeatureController::class, 'clones']);
            Route::post('/clones', [Client\FazzFeatureController::class, 'createClone']);
            Route::post('/clones/{clone}/promote', [Client\FazzFeatureController::class, 'promoteClone']);
            Route::delete('/clones/{clone}', [Client\FazzFeatureController::class, 'destroyClone']);
        });
    });

    Route::post('/command', [Client\Servers\CommandController::class, 'index']);
    Route::post('/power', [Client\Servers\PowerController::class, 'index']);

    Route::group(['prefix' => '/databases'], function () {
        Route::get('/', [Client\Servers\DatabaseController::class, 'index']);
        Route::middleware([ResourceLimit::Database->middleware()])
            ->post('/', [Client\Servers\DatabaseController::class, 'store']);
        Route::post('/{database}/rotate-password', [Client\Servers\DatabaseController::class, 'rotatePassword']);
        Route::delete('/{database}', [Client\Servers\DatabaseController::class, 'delete']);
    });

    Route::group(['prefix' => '/files'], function () {
        Route::get('/list', [Client\Servers\FileController::class, 'directory']);
        Route::get('/contents', [Client\Servers\FileController::class, 'contents']);
        Route::get('/download', [Client\Servers\FileController::class, 'download']);
        Route::put('/rename', [Client\Servers\FileController::class, 'rename']);
        Route::post('/copy', [Client\Servers\FileController::class, 'copy']);
        Route::post('/write', [Client\Servers\FileController::class, 'write']);
        Route::post('/compress', [Client\Servers\FileController::class, 'compress']);
        Route::post('/decompress', [Client\Servers\FileController::class, 'decompress']);
        Route::post('/delete', [Client\Servers\FileController::class, 'delete']);
        Route::post('/create-folder', [Client\Servers\FileController::class, 'create']);
        Route::post('/chmod', [Client\Servers\FileController::class, 'chmod']);
        Route::middleware([ResourceLimit::FilePull->middleware()])
            ->post('/pull', [Client\Servers\FileController::class, 'pull']);
        Route::get('/upload', Client\Servers\FileUploadController::class);
    });

    Route::group(['prefix' => '/schedules'], function () {
        Route::get('/', [Client\Servers\ScheduleController::class, 'index']);
        Route::middleware([ResourceLimit::Schedule->middleware()])
            ->post('/', [Client\Servers\ScheduleController::class, 'store']);
        Route::get('/{schedule}', [Client\Servers\ScheduleController::class, 'view']);
        Route::post('/{schedule}', [Client\Servers\ScheduleController::class, 'update']);
        Route::post('/{schedule}/execute', [Client\Servers\ScheduleController::class, 'execute']);
        Route::delete('/{schedule}', [Client\Servers\ScheduleController::class, 'delete']);

        Route::post('/{schedule}/tasks', [Client\Servers\ScheduleTaskController::class, 'store']);
        Route::post('/{schedule}/tasks/{task}', [Client\Servers\ScheduleTaskController::class, 'update']);
        Route::delete('/{schedule}/tasks/{task}', [Client\Servers\ScheduleTaskController::class, 'delete']);
    });

    Route::group(['prefix' => '/network'], function () {
        Route::get('/allocations', [Client\Servers\NetworkAllocationController::class, 'index']);
        Route::middleware([ResourceLimit::Allocation->middleware()])
            ->post('/allocations', [Client\Servers\NetworkAllocationController::class, 'store']);
        Route::post('/allocations/{allocation}', [Client\Servers\NetworkAllocationController::class, 'update']);
        Route::post('/allocations/{allocation}/primary', [Client\Servers\NetworkAllocationController::class, 'setPrimary']);
        Route::delete('/allocations/{allocation}', [Client\Servers\NetworkAllocationController::class, 'delete']);
    });

    Route::group(['prefix' => '/users'], function () {
        Route::get('/', [Client\Servers\SubuserController::class, 'index']);
        Route::middleware([ResourceLimit::Subuser->middleware()])
            ->post('/', [Client\Servers\SubuserController::class, 'store']);
        Route::get('/{user}', [Client\Servers\SubuserController::class, 'view']);
        Route::post('/{user}', [Client\Servers\SubuserController::class, 'update']);
        Route::delete('/{user}', [Client\Servers\SubuserController::class, 'delete']);
    });

    Route::group(['prefix' => '/backups'], function () {
        Route::get('/', [Client\Servers\BackupController::class, 'index']);
        Route::post('/', [Client\Servers\BackupController::class, 'store']);
        Route::get('/{backup}', [Client\Servers\BackupController::class, 'view']);
        Route::get('/{backup}/download', [Client\Servers\BackupController::class, 'download']);
        Route::post('/{backup}/lock', [Client\Servers\BackupController::class, 'toggleLock']);
        Route::middleware([ResourceLimit::Backup->middleware()])
            ->post('/{backup}/restore', [Client\Servers\BackupController::class, 'restore']);
        Route::delete('/{backup}', [Client\Servers\BackupController::class, 'delete']);
    });

    Route::group(['prefix' => '/startup'], function () {
        Route::get('/', [Client\Servers\StartupController::class, 'index']);
        Route::put('/variable', [Client\Servers\StartupController::class, 'update']);
    });

    Route::group(['prefix' => '/settings'], function () {
        Route::post('/rename', [Client\Servers\SettingsController::class, 'rename']);
        Route::post('/reinstall', [Client\Servers\SettingsController::class, 'reinstall']);
        Route::put('/docker-image', [Client\Servers\SettingsController::class, 'dockerImage']);
    });

    Route::group(['prefix' => '/subdomain'], function () {
        Route::get('/', [Client\Servers\SubdomainController::class, 'index']);
        Route::post('/', [Client\Servers\SubdomainController::class, 'store']);
        Route::delete('/', [Client\Servers\SubdomainController::class, 'destroy']);
    });

    // Fitur SSH VPS diarsipkan. Route hanya didaftarkan bila fitur diaktifkan
    // kembali lewat FAZZLAB_SSH_ENABLED=true (lalu jalankan route:cache).
    if (config('fazzlab.ssh_enabled', false)) {
        Route::group(['prefix' => '/ssh'], function () {
            Route::get('/', [Client\Servers\ServerSshController::class, 'index']);
            Route::get('/key', [Client\Servers\ServerSshController::class, 'key']);
            Route::post('/rotate', [Client\Servers\ServerSshController::class, 'rotate']);
            Route::post('/sync', [Client\Servers\ServerSshController::class, 'sync']);
        });
    }

    Route::group(['prefix' => '/custom-domain'], function () {
        Route::get('/', [Client\Servers\CustomDomainController::class, 'index']);
        Route::post('/', [Client\Servers\CustomDomainController::class, 'store']);
        Route::post('/verify', [Client\Servers\CustomDomainController::class, 'verify']);
        Route::delete('/', [Client\Servers\CustomDomainController::class, 'destroy']);
    });

    Route::get('/domain-health', Client\Servers\DomainHealthController::class)
        ->name('api:client:server.domain-health');
    Route::post('/domain-health/retry', [Client\Servers\DomainHealthController::class, 'retry'])
        ->name('api:client:server.domain-health.retry');
});
