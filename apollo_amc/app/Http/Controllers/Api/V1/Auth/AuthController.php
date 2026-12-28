<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\AuthTransport;
use App\Services\Auth\CompanyAuthService;
use App\Services\Auth\JwtService;
use App\Services\Auth\SessionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Company Admin / Employee / Technician authentication — POST /api/v1/auth/*
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly CompanyAuthService $auth,
        private readonly AuthTransport $transport,
        private readonly SessionService $sessions,
        private readonly TenantContext $tenant,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login(
            (string) $request->input('email'),
            (string) $request->input('password'),
            $request->input('company_public_id'),
            $request,
        );

        if (isset($result['requires_company_selection'])) {
            return ApiResponse::ok($result, 'Select the company you want to sign in to.');
        }

        return $this->tokenResponse($result, $request, 'Signed in successfully.');
    }

    public function refresh(Request $request): JsonResponse
    {
        $plain = $this->transport->readRefreshToken($request, JwtService::AUD_COMPANY);
        if (! $plain) {
            throw ApiException::unauthenticated('Missing refresh token.');
        }

        return $this->tokenResponse($this->auth->refresh($plain, $request), $request, 'Token refreshed.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->attributes->get('session_id'), $this->tenant->user());

        return $this->transport->clear(ApiResponse::ok(null, 'Signed out successfully.'), JwtService::AUD_COMPANY);
    }

    public function me(): JsonResponse
    {
        return ApiResponse::ok($this->auth->me($this->tenant->user(), $this->tenant->membership()));
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $request->attributes->get('session_id');
        $rows = $this->sessions->listFor('user', $this->tenant->user()->id)->map(fn ($s) => [
            'session_id' => $s->session_id,
            'current' => $s->session_id === $current,
            'client_type' => $s->client_type,
            'device_name' => $s->device_name,
            'ip' => $s->ip,
            'user_agent' => $s->user_agent,
            'signed_in_at' => $s->created_at?->toIso8601String(),
            'last_used_at' => $s->last_used_at?->toIso8601String(),
            'expires_at' => $s->expires_at?->toIso8601String(),
        ])->unique('session_id')->values();

        return ApiResponse::ok($rows);
    }

    public function revokeSession(string $sessionId): JsonResponse
    {
        $user = $this->tenant->user();
        if (! $this->sessions->ownsSession('user', $user->id, $sessionId)) {
            throw new ApiException('Record not found.', 404);
        }
        $this->sessions->revokeSession($sessionId, 'user_revoked');

        return ApiResponse::ok(null, 'Session signed out.');
    }

    private function tokenResponse(array $result, Request $request, string $message): JsonResponse
    {
        $response = ApiResponse::ok([
            'access_token' => $result['access']['token'],
            'token_type' => 'Bearer',
            'expires_in' => $result['access']['expires_in'],
            'me' => $result['me'],
        ], $message);

        return $this->transport->attach($response, $request, JwtService::AUD_COMPANY, $result['refresh']);
    }
}
