<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TranslationController;
use App\Http\Controllers\Api\TranslationExportController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('token', [AuthController::class, 'store']);

    Route::middleware('auth.token')->group(function (): void {
        Route::delete('token', [AuthController::class, 'destroy']);
    });
});

Route::middleware('auth.token')->group(function (): void {
    Route::get('translations', [TranslationController::class, 'index']);
    Route::post('translations', [TranslationController::class, 'store']);
    Route::get('translations/export/{locale}', TranslationExportController::class);
    Route::get('translations/{translation}', [TranslationController::class, 'show']);
    Route::put('translations/{translation}', [TranslationController::class, 'update']);
});
