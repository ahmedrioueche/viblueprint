<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureEmailIsVerifiedWhenEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('features.email_enabled')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user !== null && ! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => __('errors.email_not_verified'),
                'errors' => [],
                'code' => 'EMAIL_NOT_VERIFIED',
            ], 403);
        }

        return $next($request);
    }
}
