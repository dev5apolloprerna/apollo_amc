<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Issues and verifies short-lived access tokens.
 * Signature, exp, nbf and iat are verified by firebase/php-jwt; issuer, audience
 * and token type are verified here. Each audience has its own secret.
 */
class JwtService
{
    public const AUD_COMPANY = 'company';

    public const AUD_ADMIN = 'admin';

    public function __construct(private readonly array $config) {}

    /**
     * @param  array<string,mixed>  $claims  extra claims (cid, mid, tv …)
     * @return array{token:string,expires_in:int,jti:string}
     */
    public function issue(string $audience, int|string $subject, string $sessionId, array $claims = []): array
    {
        $now = now()->getTimestamp();
        $ttl = (int) $this->config['access_ttl'];
        $jti = (string) Str::ulid();

        $payload = array_merge($claims, [
            'iss' => $this->config['issuer'],
            'aud' => $this->aud($audience),
            'sub' => (string) $subject,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => $jti,
            'sid' => $sessionId,
            'typ' => 'access',
        ]);

        return [
            'token' => JWT::encode($payload, $this->secret($audience), $this->config['algorithm']),
            'expires_in' => $ttl,
            'jti' => $jti,
        ];
    }

    /** @return array<string,mixed> verified claims */
    public function verify(string $token, string $audience): array
    {
        JWT::$leeway = (int) $this->config['leeway'];
        // Use the application clock (testable with Carbon time travel).
        JWT::$timestamp = now()->getTimestamp();

        try {
            $claims = (array) JWT::decode($token, new Key($this->secret($audience), $this->config['algorithm']));
        } catch (ExpiredException) {
            throw ApiException::unauthenticated('Access token has expired.');
        } catch (Throwable) {
            throw ApiException::unauthenticated('Invalid access token.');
        }

        $aud = $claims['aud'] ?? null;
        $audOk = is_array($aud) ? in_array($this->aud($audience), $aud, true) : $aud === $this->aud($audience);

        if (! $audOk
            || ($claims['iss'] ?? null) !== $this->config['issuer']
            || ($claims['typ'] ?? null) !== 'access'
            || (string) ($claims['sub'] ?? '') === '' || (string) ($claims['sid'] ?? '') === '') {
            throw ApiException::unauthenticated('Invalid access token.');
        }

        return $claims;
    }

    private function aud(string $audience): string
    {
        return $this->audienceConfig($audience)['aud'];
    }

    private function secret(string $audience): string
    {
        $secret = (string) ($this->audienceConfig($audience)['secret'] ?? '');
        $decoded = base64_decode($secret, true);
        $raw = $decoded !== false && strlen($decoded) >= 32 ? $decoded : $secret;
        if (strlen($raw) < 32) {
            throw new RuntimeException("JWT secret for audience '{$audience}' is missing or shorter than 256 bits.");
        }

        return $raw;
    }

    private function audienceConfig(string $audience): array
    {
        return $this->config['audiences'][$audience]
            ?? throw new RuntimeException("Unknown JWT audience '{$audience}'.");
    }
}
