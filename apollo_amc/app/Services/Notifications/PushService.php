<?php

namespace App\Services\Notifications;

use App\Models\DeviceToken;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging (HTTP v1) for the mobile app. Off unless
 * FIREBASE_CREDENTIALS points at a service-account JSON file.
 * Invalid/unregistered device tokens are deleted automatically.
 */
class PushService
{
    public function enabled(): bool
    {
        return $this->credentials() !== null;
    }

    /** @return int devices the message was accepted for */
    public function toUser(int $userId, ?int $companyId, string $title, string $body, array $data = []): int
    {
        $cred = $this->credentials();
        if (! $cred) {
            return 0;
        }
        $tokens = DeviceToken::where('user_id', $userId)->when($companyId, fn ($q) => $q->where('company_id', $companyId))->pluck('token');
        if ($tokens->isEmpty()) {
            return 0;
        }
        $access = $this->accessToken($cred);
        $ok = 0;
        foreach ($tokens as $token) {
            $res = Http::withToken($access)->acceptJson()->timeout(10)->post("https://fcm.googleapis.com/v1/projects/{$cred['project_id']}/messages:send", [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => mb_substr($title, 0, 120), 'body' => mb_substr($body, 0, 400)],
                    'data' => array_map('strval', array_filter($data, fn ($v) => is_scalar($v))),
                    'android' => ['priority' => 'HIGH', 'notification' => ['channel_id' => 'apollo_default']],
                ],
            ]);
            if ($res->successful()) {
                $ok++;
            } elseif (in_array($res->json('error.status'), ['NOT_FOUND', 'UNREGISTERED', 'INVALID_ARGUMENT'], true) || $res->status() === 404) {
                DeviceToken::where('token', $token)->delete();
            } else {
                Log::warning('FCM push failed', ['status' => $res->status(), 'error' => $res->json('error.message')]);
            }
        }

        return $ok;
    }

    private function credentials(): ?array
    {
        $path = (string) config('apollo.push.firebase_credentials');
        if ($path === '' || ! is_file($path)) {
            return null;
        }
        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json) && isset($json['client_email'], $json['private_key'], $json['project_id']) ? $json : null;
    }

    private function accessToken(array $cred): string
    {
        return Cache::remember('fcm-token:'.md5($cred['client_email']), 3000, function () use ($cred) {
            $now = time();
            $assertion = JWT::encode([
                'iss' => $cred['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
            ], $cred['private_key'], 'RS256');
            $res = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $assertion,
            ]);
            if ($res->failed()) {
                throw new \RuntimeException('Firebase login failed: '.($res->json('error_description') ?? $res->status()));
            }

            return (string) $res->json('access_token');
        });
    }
}
