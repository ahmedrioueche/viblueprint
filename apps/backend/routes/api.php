<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->name('login');

    Route::middleware('email.feature')->group(function (): void {
        Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
            ->middleware('signed')
            ->name('email.verify');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');

        Route::middleware('email.feature')->group(function (): void {
            Route::post('email/resend', [AuthController::class, 'resendVerificationEmail'])->name('email.resend');
        });
    });
});

Route::middleware(['auth:sanctum', 'verified.when.enabled'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});
