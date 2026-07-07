<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\User\Actions\LoginAction;
use App\Domain\User\Actions\RegisterUserAction;
use App\Domain\User\Actions\RequestPasswordResetAction;
use App\Domain\User\Actions\ResetPasswordAction;
use App\Domain\User\Actions\ResendVerificationEmailAction;
use App\Domain\User\Actions\RevokeTokensAction;
use App\Domain\User\Actions\VerifyEmailAction;
use App\Domain\User\DataTransferObjects\LoginData;
use App\Domain\User\DataTransferObjects\RegisterUserData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUserAction $registerUser): JsonResponse
    {
        $user = $registerUser(new RegisterUserData(
            name: $request->string('name')->toString(),
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
        ));

        $token = $user->createToken('api')->plainTextToken;

        return (new AuthTokenResource([
            'user' => $user,
            'token' => $token,
        ]))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request, LoginAction $login): JsonResponse
    {
        $result = $login(new LoginData(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
        ));

        return (new AuthTokenResource($result))->response();
    }

    public function forgotPassword(
        ForgotPasswordRequest $request,
        RequestPasswordResetAction $requestPasswordReset,
    ): JsonResponse {
        $requestPasswordReset($request->string('email')->toString());

        return (new MessageResource([
            'message' => __('auth.password_reset_link_sent'),
        ]))->response();
    }

    public function resetPassword(
        ResetPasswordRequest $request,
        ResetPasswordAction $resetPassword,
    ): JsonResponse {
        $resetPassword(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return (new MessageResource([
            'message' => __('auth.password_reset_success'),
        ]))->response();
    }

    public function logout(Request $request, RevokeTokensAction $revokeTokens): JsonResponse
    {
        $revokeTokens($request->user());

        return (new MessageResource([
            'message' => __('auth.logged_out'),
        ]))->response();
    }

    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user()))->response();
    }

    public function verifyEmail(int $id, string $hash, VerifyEmailAction $verifyEmail): JsonResponse
    {
        $user = $verifyEmail($id, $hash);

        return (new UserResource($user))->response();
    }

    public function resendVerificationEmail(
        Request $request,
        ResendVerificationEmailAction $resendVerificationEmail,
    ): JsonResponse {
        $resendVerificationEmail($request->user());

        return (new MessageResource([
            'message' => __('auth.verification_link_sent'),
        ]))->response();
    }
}
