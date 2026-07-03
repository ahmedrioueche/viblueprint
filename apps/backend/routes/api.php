<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BlueprintController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\OnboardingController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\PromptController;
use App\Http\Controllers\Api\V1\StackController;
use App\Http\Controllers\Api\V1\SystemController;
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

    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::patch('onboarding', [OnboardingController::class, 'update'])->name('onboarding.update');
    Route::post('onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');
    Route::delete('onboarding', [OnboardingController::class, 'destroy'])->name('onboarding.destroy');

    Route::get('stacks', StackController::class)->name('stacks.index');

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('projects/{project}/graph', [ProjectController::class, 'graph'])->name('projects.graph');
    Route::get('projects/{project}/blueprints', [BlueprintController::class, 'index'])->name('projects.blueprints.index');
    Route::post('projects/{project}/blueprints', [BlueprintController::class, 'store'])->name('projects.blueprints.store');
    Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::put('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    Route::get('blueprints/{blueprint}', [BlueprintController::class, 'show'])->name('blueprints.show');
    Route::get('blueprints/{blueprint}/graph', [BlueprintController::class, 'graph'])->name('blueprints.graph');
    Route::get('blueprints/{blueprint}/status', [BlueprintController::class, 'status'])->name('blueprints.status');

    Route::get('systems/{system}', [SystemController::class, 'show'])->name('systems.show');
    Route::patch('systems/{system}/progress', [SystemController::class, 'updateProgress'])->name('systems.progress.update');

    Route::get('systems/{system}/prompts', [PromptController::class, 'index'])->name('systems.prompts.index');
    Route::post('systems/{system}/prompts', [PromptController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('systems.prompts.store');
});
