<?php

namespace App\Providers;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Policies\BlueprintPolicy;
use App\Domain\Blueprint\Policies\SystemPolicy;
use App\Domain\Project\Models\Project;
use App\Domain\Project\Policies\ProjectPolicy;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Domain\Prompt\Policies\GeneratedPromptPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Blueprint::class, BlueprintPolicy::class);
        Gate::policy(System::class, SystemPolicy::class);
        Gate::policy(GeneratedPrompt::class, GeneratedPromptPolicy::class);

        Route::bind('project', function (string $value): Project {
            return Project::query()
                ->where('user_id', auth()->id())
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('blueprint', function (string $value): Blueprint {
            return Blueprint::query()
                ->whereHas('project', fn ($query) => $query->where('user_id', auth()->id()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('system', function (string $value): System {
            return System::query()
                ->whereHas('blueprint.project', fn ($query) => $query->where('user_id', auth()->id()))
                ->whereKey($value)
                ->firstOrFail();
        });

        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
            $signedUrl = URL::temporarySignedRoute(
                'auth.email.verify',
                now()->addMinutes(60),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
            );

            parse_str((string) parse_url($signedUrl, PHP_URL_QUERY), $query);

            return $frontendUrl.'/verify-email?'.http_build_query([
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
                'expires' => $query['expires'] ?? '',
                'signature' => $query['signature'] ?? '',
            ]);
        });

        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

            return $frontendUrl.'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
