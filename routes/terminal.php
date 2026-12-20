<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Terminal\TerminalController;

/*
|--------------------------------------------------------------------------
| Web Terminal per Server
|--------------------------------------------------------------------------
|
| Route ini hanya dimuat untuk hostname server-<uuid>.<domain terminal>.
| Tidak memakai middleware auth panel karena autentikasinya adalah password
| terminal yang tersimpan per server.
|
*/

Route::get('/', [TerminalController::class, 'show'])->name('terminal.show');
Route::post('/login', [TerminalController::class, 'login'])
    ->middleware('throttle:terminal-login')
    ->name('terminal.login');
Route::post('/logout', [TerminalController::class, 'logout'])->name('terminal.logout');
Route::post('/token', [TerminalController::class, 'token'])
    ->middleware('throttle:terminal-token')
    ->name('terminal.token');
