<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureEmailFeatureEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('features.email_enabled')) {
            return response()->json([
                'message' => __('errors.email_verification_disabled'),
                'errors' => [],
                'code' => 'EMAIL_VERIFICATION_DISABLED',
            ], 404);
        }

        return $next($request);
    }
}
