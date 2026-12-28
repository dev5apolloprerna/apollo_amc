<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Brute-force protection on top of the per-route 5/min limiter:
 * after N failures for an email within the window, the account is locked
 * for the remaining window regardless of source IP.
 */
class LoginThrottle
{
    public function ensureNotLocked(string $audience, string $email): void
    {
        $key = $this->key($audience, $email);
        if (RateLimiter::tooManyAttempts($key, (int) config('jwt.login.lockout_failures', 10))) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw new ApiException("Too many failed sign-in attempts. Try again in {$minutes} minute(s).", 429);
        }
    }

    public function hit(string $audience, string $email): void
    {
        RateLimiter::hit($this->key($audience, $email), 60 * (int) config('jwt.login.lockout_minutes', 15));
    }

    public function clear(string $audience, string $email): void
    {
        RateLimiter::clear($this->key($audience, $email));
    }

    private function key(string $audience, string $email): string
    {
        return "login-lock:{$audience}:".sha1(Str::lower(trim($email)));
    }
}
