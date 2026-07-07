<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\BlueprintController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DemoController;
use App\Http\Controllers\Api\V1\GitHubController;
use App\Http\Controllers\Api\V1\OnboardingController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ProjectRepositoryController;
use App\Http\Controllers\Api\V1\ProjectShareController;
use App\Http\Controllers\Api\V1\PromptController;
use App\Http\Controllers\Api\V1\ShareController;
use App\Http\Controllers\Api\V1\StackController;
use App\Http\Controllers\Api\V1\SystemCommentController;
use App\Http\Controllers\Api\V1\SystemController;
use App\Http\Controllers\Api\V1\TemplateController;
use Illuminate\Support\Facades\Route;

Route::get('demo', [DemoController::class, 'show'])->name('demo.show');
Route::get('share/{token}', [ShareController::class, 'show'])->name('share.show');

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->name('login');

    Route::middleware('email.feature')->group(function (): void {
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('password.forgot');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');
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
    Route::get('templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('templates/marketplace', [TemplateController::class, 'marketplace'])->name('templates.marketplace');

    Route::get('billing/plan', [BillingController::class, 'show'])->name('billing.plan');
    Route::post('billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
    Route::post('billing/sandbox-upgrade', [BillingController::class, 'sandboxUpgrade'])->name('billing.sandbox-upgrade');

    Route::get('github/connection', [GitHubController::class, 'connection'])->name('github.connection');
    Route::post('github/authorization-url', [GitHubController::class, 'authorizationUrl'])->name('github.authorization-url');
    Route::get('github/repositories', [GitHubController::class, 'repositories'])->name('github.repositories');

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('projects/from-template', [ProjectController::class, 'fromTemplate'])->name('projects.from-template');
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('projects/{project}/graph', [ProjectController::class, 'graph'])->name('projects.graph');
    Route::patch('projects/{project}/graph/positions', [ProjectController::class, 'updateGraphPositions'])->name('projects.graph.positions');
    Route::post('projects/{project}/graph/auto-layout', [ProjectController::class, 'autoLayoutGraph'])->name('projects.graph.auto-layout');
    Route::get('projects/{project}/build-plan', [ProjectController::class, 'buildPlan'])->name('projects.build-plan');
    Route::get('projects/{project}/health', [ProjectController::class, 'health'])->name('projects.health');
    Route::get('projects/{project}/repository', [ProjectRepositoryController::class, 'show'])->name('projects.repository.show');
    Route::post('projects/{project}/repository', [ProjectRepositoryController::class, 'store'])->name('projects.repository.store');
    Route::post('projects/{project}/repository/sync', [ProjectRepositoryController::class, 'sync'])->name('projects.repository.sync');
    Route::delete('projects/{project}/repository', [ProjectRepositoryController::class, 'destroy'])->name('projects.repository.destroy');
    Route::get('projects/{project}/export', [ProjectController::class, 'export'])->name('projects.export');
    Route::post('projects/{project}/architecture-review', [ProjectController::class, 'architectureReview'])->name('projects.architecture-review');
    Route::get('projects/{project}/share-links', [ProjectShareController::class, 'indexShareLinks'])->name('projects.share-links.index');
    Route::post('projects/{project}/share-links', [ProjectShareController::class, 'storeShareLink'])->name('projects.share-links.store');
    Route::delete('projects/{project}/share-links/{shareLink}', [ProjectShareController::class, 'destroyShareLink'])->name('projects.share-links.destroy');
    Route::get('projects/{project}/invitations', [ProjectShareController::class, 'indexInvitations'])->name('projects.invitations.index');
    Route::post('projects/{project}/invitations', [ProjectShareController::class, 'storeInvitation'])->name('projects.invitations.store');
    Route::get('projects/{project}/blueprints/compare', [BlueprintController::class, 'compare'])->name('projects.blueprints.compare');
    Route::get('projects/{project}/blueprints', [BlueprintController::class, 'index'])->name('projects.blueprints.index');
    Route::post('projects/{project}/blueprints', [BlueprintController::class, 'store'])->name('projects.blueprints.store');
    Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::put('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    Route::get('blueprints/{blueprint}', [BlueprintController::class, 'show'])->name('blueprints.show');
    Route::get('blueprints/{blueprint}/graph', [BlueprintController::class, 'graph'])->name('blueprints.graph');
    Route::get('blueprints/{blueprint}/status', [BlueprintController::class, 'status'])->name('blueprints.status');
    Route::post('blueprints/{blueprint}/reference', [BlueprintController::class, 'setReference'])->name('blueprints.reference');

    Route::get('systems/{system}', [SystemController::class, 'show'])->name('systems.show');
    Route::get('systems/{system}/comments', [SystemCommentController::class, 'index'])->name('systems.comments.index');
    Route::post('systems/{system}/comments', [SystemCommentController::class, 'store'])->name('systems.comments.store');
    Route::patch('systems/{system}/progress', [SystemController::class, 'updateProgress'])->name('systems.progress.update');

    Route::get('systems/{system}/prompts', [PromptController::class, 'index'])->name('systems.prompts.index');
    Route::post('systems/{system}/prompts', [PromptController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('systems.prompts.store');
    Route::post('systems/{system}/defer', [PromptController::class, 'defer'])->name('systems.defer');
});
