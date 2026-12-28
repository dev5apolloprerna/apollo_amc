<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\AccountRecoveryService;
use App\Services\Onboarding\RegistrationService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;

class AccountController extends Controller
{
    public function __construct(private readonly AccountRecoveryService $recovery) {}

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->recovery->sendResetLink((string) $request->input('email'));

        return ApiResponse::ok(null, 'If an account exists for that email, a password reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->recovery->reset((string) $request->input('email'), (string) $request->input('token'), (string) $request->input('password'));

        return ApiResponse::ok(null, 'Your password has been reset. Please sign in with your new password.');
    }

    public function verifyEmail(VerifyEmailRequest $request, RegistrationService $registration): JsonResponse
    {
        $user = $this->recovery->verify((string) $request->input('token'));
        $registration->activateAfterVerification($user);

        return ApiResponse::ok(['verified' => true], 'Email verified. Your account is active — sign in to start your free trial.');
    }

    public function resendVerification(TenantContext $tenant): JsonResponse
    {
        $this->recovery->sendVerification($tenant->user());

        return ApiResponse::ok(null, 'Verification email sent.');
    }
}
