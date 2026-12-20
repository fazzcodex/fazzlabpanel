<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\FazzProController;
use Pterodactyl\Http\Controllers\Admin\PoolController;

/*
| Fitur Pro FazzLab: status page, blueprint resmi, dan timeline pengguna.
*/
Route::get('/fazz/status', [FazzProController::class, 'status'])->name('admin.fazz.status');
Route::post('/fazz/status/refresh', [FazzProController::class, 'refreshStatus'])->name('admin.fazz.status.refresh');
Route::patch('/fazz/status/checks/{check}', [FazzProController::class, 'updateCheck'])->name('admin.fazz.status.check');
Route::post('/fazz/status/incidents', [FazzProController::class, 'storeIncident'])->name('admin.fazz.status.incident.store');
Route::patch('/fazz/status/incidents/{incident}', [FazzProController::class, 'updateIncident'])->name('admin.fazz.status.incident.update');
Route::post('/fazz/status/incidents/{incident}/updates', [FazzProController::class, 'storeIncidentUpdate'])
    ->name('admin.fazz.status.incident.update-log');

// Aturan autoheal bawaan per egg.
Route::get('/fazz/autoheal-rules', [FazzProController::class, 'autohealRules'])->name('admin.fazz.autoheal-rules');
Route::patch('/fazz/autoheal-rules/{rule}', [FazzProController::class, 'updateAutohealRule'])
    ->name('admin.fazz.autoheal-rules.update');

Route::get('/fazz/blueprints', [FazzProController::class, 'blueprints'])->name('admin.fazz.blueprints');
Route::post('/fazz/blueprints/sync', [FazzProController::class, 'syncBlueprints'])->name('admin.fazz.blueprints.sync');

Route::get('/fazz/activity', [FazzProController::class, 'activity'])->name('admin.fazz.activity');

// Kuota pooling Kelas/Tim.
Route::get('/fazz/pools', [PoolController::class, 'index'])->name('admin.fazz.pools');
Route::post('/fazz/pools', [PoolController::class, 'store'])->name('admin.fazz.pools.store');
Route::patch('/fazz/pools/{pool}', [PoolController::class, 'update'])->name('admin.fazz.pools.update');
Route::delete('/fazz/pools/{pool}', [PoolController::class, 'destroy'])->name('admin.fazz.pools.destroy');
Route::post('/fazz/pools/{pool}/members', [PoolController::class, 'addMember'])->name('admin.fazz.pools.members.store');
Route::delete('/fazz/pools/{pool}/members/{user:id}', [PoolController::class, 'removeMember'])->name('admin.fazz.pools.members.destroy');

// Backup & restore panel itu sendiri (database, .env, storage/app).
Route::get('/fazz/panel-backup', [FazzProController::class, 'panelBackup'])->name('admin.fazz.panel-backup');
Route::post('/fazz/panel-backup', [FazzProController::class, 'createPanelBackup'])->name('admin.fazz.panel-backup.create');
Route::get('/fazz/panel-backup/{file}/download', [FazzProController::class, 'downloadPanelBackup'])
    ->where('file', '[A-Za-z0-9._-]+')->name('admin.fazz.panel-backup.download');
Route::delete('/fazz/panel-backup/{file}', [FazzProController::class, 'deletePanelBackup'])
    ->where('file', '[A-Za-z0-9._-]+')->name('admin.fazz.panel-backup.delete');
