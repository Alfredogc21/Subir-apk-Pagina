<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\ApkController;
use App\Http\Middleware\RequirePassword;
use App\Services\ApkStorage;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AccessController::class, 'create'])->name('login');
Route::post('/login', [AccessController::class, 'store'])->name('login.store');

Route::middleware(RequirePassword::class)->group(function (): void {
    Route::post('/logout', [AccessController::class, 'destroy'])->name('logout');
    Route::get('/', [ApkController::class, 'index'])->name('apks.index');
    Route::post('/apks', [ApkController::class, 'store'])->name('apks.store');
    Route::get('/apks/{apk}', [ApkController::class, 'download'])
        ->where('apk', ApkStorage::FILENAME_PATTERN)
        ->name('apks.download');
});
