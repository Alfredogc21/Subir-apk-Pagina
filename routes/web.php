<?php

use App\Http\Controllers\ApkController;
use App\Services\ApkStorage;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:30,1', 'auth.basic'])->group(function (): void {
    Route::get('/', [ApkController::class, 'index'])->name('apks.index');
    Route::post('/apks', [ApkController::class, 'store'])->name('apks.store');
    Route::get('/apks/{apk}', [ApkController::class, 'download'])
        ->where('apk', ApkStorage::FILENAME_PATTERN)
        ->name('apks.download');
});
