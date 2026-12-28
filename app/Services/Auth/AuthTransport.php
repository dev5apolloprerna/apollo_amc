<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * How refresh credentials travel:
 *  - Web  : refresh token in an HttpOnly/Secure/SameSite=Strict cookie scoped to the
 *           auth path, plus a readable CSRF cookie that must be echoed in X-CSRF-Token.
 *  - Mobile (X-Client-Type: mobile): refresh token in JSON body, never in cookies.
 */
class AuthTransport
{
    public function isMobile(Request $request): bool
    {
        return $request->header('X-Client-Type') === 'mobile';
    }

    /** Extract the presented refresh token, enforcing CSRF for the cookie path. */
    public function readRefreshToken(Request $request, string $audience): ?string
    {
        $cfg = config("jwt.audiences.{$audience}");

        if ($this->isMobile($request)) {
            $token = $request->input('refresh_token');

            return is_string($token) && $token !== '' ? $token : null;
        }

        $token = $request->cookie($cfg['refresh_cookie']);
        if (! is_string($token) || $token === '') {
            return null;
        }

        $csrfCookie = (string) $request->cookie($cfg['csrf_cookie'], '');
        $csrfHeader = (string) $request->header('X-CSRF-Token', '');
        if ($csrfCookie === '' || ! hash_equals($csrfCookie, $csrfHeader)) {
            throw ApiException::forbidden('CSRF token mismatch.');
        }

        return $token;
    }

    /**
     * Attach refresh credentials to a login/refresh response.
     *
     * @param  array{token:string,expires_at:\Carbon\CarbonInterface}  $refresh
     */
    public function attach(JsonResponse $response, Request $request, string $audience, array $refresh): JsonResponse
    {
        if ($this->isMobile($request)) {
            $data = $response->getData(true);
            $data['data']['refresh_token'] = $refresh['token'];
            $data['data']['refresh_expires_at'] = $refresh['expires_at']->toIso8601String();

            return $response->setData($data);
        }

        $cfg = config("jwt.audiences.{$audience}");
        $minutes = (int) now()->diffInMinutes($refresh['expires_at'], true);
        $csrf = bin2hex(random_bytes(32));

        return $response
            ->withCookie($this->cookie($cfg['refresh_cookie'], $refresh['token'], $minutes, $cfg['cookie_path'], true))
            ->withCookie($this->cookie($cfg['csrf_cookie'], $csrf, $minutes, '/', false));
    }

    public function clear(JsonResponse $response, string $audience): JsonResponse
    {
        $cfg = config("jwt.audiences.{$audience}");

        return $response
            ->withCookie($this->cookie($cfg['refresh_cookie'], '', -2628000, $cfg['cookie_path'], true))
            ->withCookie($this->cookie($cfg['csrf_cookie'], '', -2628000, '/', false));
    }

    private function cookie(string $name, string $value, int $minutes, string $path, bool $httpOnly): Cookie
    {
        $c = config('jwt.cookies');

        return Cookie::create(
            $name,
            $value,
            $minutes > 0 ? now()->addMinutes($minutes) : 1,
            $path,
            $c['domain'],
            (bool) $c['secure'],
            $httpOnly,
            false,
            $c['same_site'],
        );
    }
}
