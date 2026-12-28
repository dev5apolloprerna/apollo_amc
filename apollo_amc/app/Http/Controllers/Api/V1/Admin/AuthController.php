<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responses\ApiResponse;
use App\Models\PlatformAdmin;
use App\Services\Auth\AdminAuthService;
use App\Services\Auth\AuthTransport;
use App\Services\Auth\JwtService;
use App\Services\Auth\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Super Admin authentication — /api/v1/admin/auth/*
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AdminAuthService $auth,
        private readonly AuthTransport $transport,
        private readonly SessionService $sessions,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login((string) $request->input('email'), (string) $request->input('password'), $request);

        return $this->tokenResponse($result, $request, 'Signed in successfully.');
    }

    public function refresh(Request $request): JsonResponse
    {
        $plain = $this->transport->readRefreshToken($request, JwtService::AUD_ADMIN);
        if (! $plain) {
            throw ApiException::unauthenticated('Missing refresh token.');
        }

        return $this->tokenResponse($this->auth->refresh($plain, $request), $request, 'Token refreshed.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->attributes->get('session_id'), $this->admin($request));

        return $this->transport->clear(ApiResponse::ok(null, 'Signed out successfully.'), JwtService::AUD_ADMIN);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::ok($this->auth->me($this->admin($request)));
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $request->attributes->get('session_id');
        $rows = $this->sessions->listFor('admin', $this->admin($request)->id)->map(fn ($s) => [
            'session_id' => $s->session_id,
            'current' => $s->session_id === $current,
            'ip' => $s->ip,
            'user_agent' => $s->user_agent,
            'signed_in_at' => $s->created_at?->toIso8601String(),
            'last_used_at' => $s->last_used_at?->toIso8601String(),
        ])->unique('session_id')->values();

        return ApiResponse::ok($rows);
    }

    public function revokeSession(Request $request, string $sessionId): JsonResponse
    {
        if (! $this->sessions->ownsSession('admin', $this->admin($request)->id, $sessionId)) {
            throw new ApiException('Record not found.', 404);
        }
        $this->sessions->revokeSession($sessionId, 'user_revoked');

        return ApiResponse::ok(null, 'Session signed out.');
    }

    private function admin(Request $request): PlatformAdmin
    {
        return $request->attributes->get('platform_admin');
    }

    private function tokenResponse(array $result, Request $request, string $message): JsonResponse
    {
        $response = ApiResponse::ok([
            'access_token' => $result['access']['token'],
            'token_type' => 'Bearer',
            'expires_in' => $result['access']['expires_in'],
            'me' => $result['me'],
        ], $message);

        return $this->transport->attach($response, $request, JwtService::AUD_ADMIN, $result['refresh']);
    }
}
