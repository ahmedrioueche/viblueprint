<?php

use App\Http\Middleware\EnsureEmailFeatureEnabled;
use App\Http\Middleware\EnsureEmailIsVerifiedWhenEnabled;
use App\Http\Middleware\SetLocaleFromHeader;
use App\Support\Exceptions\DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'verified.when.enabled' => EnsureEmailIsVerifiedWhenEnabled::class,
            'email.feature' => EnsureEmailFeatureEnabled::class,
        ]);

        $middleware->api(prepend: [
            SetLocaleFromHeader::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (DomainException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
                'code' => $exception->errorCode(),
            ], $exception->statusCode());
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => __('errors.validation_failed'),
                'errors' => $exception->errors(),
                'code' => 'VALIDATION_FAILED',
            ], 422);
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => __('errors.forbidden'),
                'errors' => [],
                'code' => 'FORBIDDEN',
            ], 403);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => __('errors.auth_unauthorized'),
                'errors' => [],
                'code' => 'AUTH_UNAUTHORIZED',
            ], 401);
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => __('errors.not_found'),
                'errors' => [],
                'code' => 'NOT_FOUND',
            ], 404);
        });

        // Catch-all: never leak internal exception details (SQL, stack traces, etc.)
        // to API clients. The original exception is still reported to the logs.
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : 500;

            return response()->json([
                'message' => $status < 500 ? __('errors.request_failed') : __('errors.server_error'),
                'errors' => [],
                'code' => 'SERVER_ERROR',
            ], $status);
        });
    })->create();
