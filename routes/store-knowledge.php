<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Client\KnowledgeController;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;

/*
|--------------------------------------------------------------------------
| Store Knowledge Base (Public)
|--------------------------------------------------------------------------
|
| Dimuat dari routes/base.php sebelum React catch-all. Halaman bantuan bisa
| dibaca tanpa login dan tanpa verifikasi dua faktor.
|
*/
Route::withoutMiddleware(['auth', 'auth.session', RequireTwoFactorAuthentication::class])->group(function () {
    Route::get('/bantuan', [KnowledgeController::class, 'index'])->name('store.help');
    Route::get('/bantuan/{article:slug}', [KnowledgeController::class, 'show'])->name('store.help.show');
});
