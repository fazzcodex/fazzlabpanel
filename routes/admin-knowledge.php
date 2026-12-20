<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin\KnowledgeController;

/*
|--------------------------------------------------------------------------
| Admin Store Knowledge Base
|--------------------------------------------------------------------------
|
| Dimuat dari routes/admin.php oleh pemilik sesi. Prefix ditulis di sini agar
| berkas ini tetap bisa disertakan langsung di grup admin utama.
|
*/
Route::group(['prefix' => 'store/knowledge'], function () {
    Route::get('/', [KnowledgeController::class, 'index'])->name('admin.store.knowledge');
    Route::get('/new', [KnowledgeController::class, 'create'])->name('admin.store.knowledge.create');
    Route::post('/', [KnowledgeController::class, 'store'])->name('admin.store.knowledge.store');
    Route::get('/{article:slug}/edit', [KnowledgeController::class, 'edit'])->name('admin.store.knowledge.edit');
    Route::patch('/{article:slug}', [KnowledgeController::class, 'update'])->name('admin.store.knowledge.update');
    Route::delete('/{article:slug}', [KnowledgeController::class, 'destroy'])->name('admin.store.knowledge.destroy');
});
