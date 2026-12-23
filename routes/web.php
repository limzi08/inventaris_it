<?php

use App\Http\Controllers\AssetController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Tamu diarahkan ke login Filament, lalu kembali ke halaman perangkat
Route::get('/login', fn () => redirect()->route('filament.admin.auth.login'))->name('login');

Route::middleware('auth')->group(function () {
    Route::get('/a/{asset:uuid}', [AssetController::class, 'show'])->name('assets.show');
    Route::post('/a/{asset:uuid}/lapor', [AssetController::class, 'report'])
        ->middleware('throttle:5,1')->name('assets.report');
    Route::get('/a/{asset:uuid}/label', [AssetController::class, 'label'])->name('assets.label');
});