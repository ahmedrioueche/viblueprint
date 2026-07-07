<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Repository\Actions\CreateGithubAuthorizationUrlAction;
use App\Domain\Repository\Actions\StoreGithubTokenAction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

final class GitHubRepoAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = $request->string('state')->toString();

        abort_if($state === '', 403);

        return Socialite::driver('github')
            ->scopes(['read:user', 'repo'])
            ->redirectUrl(config('services.github.repo_redirect'))
            ->with(['state' => $state])
            ->redirect();
    }

    public function callback(
        Request $request,
        CreateGithubAuthorizationUrlAction $createGithubAuthorizationUrl,
        StoreGithubTokenAction $storeGithubToken,
    ): RedirectResponse {
        $state = $request->string('state')->toString();
        $payload = $createGithubAuthorizationUrl->pullState($state);

        if ($payload === null) {
            return $this->redirectWithError('Authorization expired. Please try again.');
        }

        try {
            $socialUser = Socialite::driver('github')
                ->redirectUrl(config('services.github.repo_redirect'))
                ->stateless()
                ->user();

            $user = User::query()->findOrFail($payload['user_id']);
            $storeGithubToken($user, $socialUser->token, ['read:user', 'repo']);

            $projectId = $payload['project_id'] ?? null;
            $base = rtrim((string) config('app.frontend_url'), '/');

            if ($projectId !== null) {
                return redirect()->away($base.'/projects/'.$projectId.'/settings/repository?github=connected');
            }

            return redirect()->away($base.'/settings/security?github=connected');
        } catch (Throwable $exception) {
            Log::warning('GitHub repository OAuth failed', [
                'message' => $exception->getMessage(),
            ]);

            return $this->redirectWithError(__('errors.github_repo_oauth_failed'));
        }
    }

    private function redirectWithError(string $message): RedirectResponse
    {
        $query = http_build_query([
            'github' => 'failed',
            'message' => $message,
        ]);

        return redirect()->away(rtrim((string) config('app.frontend_url'), '/').'/settings/security?'.$query);
    }
}
