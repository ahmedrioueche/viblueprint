<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\User\Actions\AuthenticateOAuthUserAction;
use App\Domain\User\Exceptions\OAuthAuthenticationFailedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

final class SocialAuthController extends Controller
{
    /** @var list<string> */
    private const SUPPORTED_PROVIDERS = ['github', 'google'];

    public function redirect(string $provider): SymfonyRedirectResponse
    {
        $this->ensureSupportedProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider, AuthenticateOAuthUserAction $authenticateOAuthUser): RedirectResponse
    {
        $this->ensureSupportedProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
            $result = $authenticateOAuthUser($provider, $socialUser);

            $query = http_build_query([
                'token' => $result['token'],
            ]);

            return redirect()->away(config('app.frontend_url').'/auth/callback?'.$query);
        } catch (OAuthAuthenticationFailedException $exception) {
            return $this->redirectWithOAuthError($exception->getMessage());
        } catch (Throwable $exception) {
            Log::warning('OAuth callback failed', [
                'provider' => $provider,
                'message' => $exception->getMessage(),
            ]);

            return $this->redirectWithOAuthError(__('errors.oauth_failed'));
        }
    }

    private function ensureSupportedProvider(string $provider): void
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            abort(404);
        }
    }

    private function redirectWithOAuthError(string $message): RedirectResponse
    {
        $query = http_build_query([
            'oauth' => 'failed',
            'message' => $message,
        ]);

        return redirect()->away(config('app.frontend_url').'/login?'.$query);
    }
}
