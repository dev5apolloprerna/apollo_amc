<?php

namespace App\Services\Billing;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Thin Razorpay REST client (no SDK dependency). Amounts are in paise.
 */
class RazorpayGateway
{
    public function configured(): bool
    {
        return (string) config('apollo.razorpay.key_id') !== '' && (string) config('apollo.razorpay.key_secret') !== '';
    }

    public function keyId(): ?string
    {
        return config('apollo.razorpay.key_id');
    }

    /** @return array<string,mixed> Razorpay order entity */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        return $this->request('post', '/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => substr($receipt, 0, 40),
            'notes' => $notes,
            'payment_capture' => 1,
        ]);
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->request('get', '/payments/'.rawurlencode($paymentId));
    }

    public function capture(string $paymentId, int $amountPaise): array
    {
        return $this->request('post', '/payments/'.rawurlencode($paymentId).'/capture', ['amount' => $amountPaise, 'currency' => 'INR']);
    }

    /** Checkout success callback signature: HMAC-SHA256(order_id|payment_id, key_secret). */
    public function validCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('apollo.razorpay.key_secret'));

        return $signature !== '' && hash_equals($expected, $signature);
    }

    /** Webhook signature: HMAC-SHA256(raw body, webhook_secret). */
    public function validWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = (string) config('apollo.razorpay.webhook_secret');
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /** True only for local development with TEST keys and the explicit .env switch. */
    public function skipsSslVerification(): bool
    {
        return (bool) config('apollo.razorpay.local_skip_ssl_verify')
            && app()->environment('local')
            && str_starts_with((string) $this->keyId(), 'rzp_test_');
    }

    /** Lightweight authenticated call used by `php artisan apollo:doctor`. */
    public function ping(): void
    {
        $this->request('get', '/orders', ['count' => 1]);
    }

    /** Turns low-level connection errors into an actionable message (details only when APP_DEBUG=true). */
    public static function explainConnectionError(Throwable $e): string
    {
        $raw = trim(strtok($e->getMessage(), "\n"));
        if (! config('app.debug')) {
            return 'Could not reach the payment gateway. Please try again.';
        }
        if (stripos($raw, 'SSL certificate') !== false || stripos($raw, 'local issuer') !== false || str_contains($raw, 'cURL error 60') || str_contains($raw, 'cURL error 77')) {
            return 'Could not reach Razorpay: SSL certificate problem. For local testing with rzp_test_ keys add RAZORPAY_LOCAL_SKIP_SSL_VERIFY=true to .env '
                .'and restart; or install cacert.pem (curl.cainfo/openssl.cafile in '.(php_ini_loaded_file() ?: 'php.ini').'). ('.$raw.')';
        }
        if (str_contains($raw, 'cURL error 6') || stripos($raw, 'resolve host') !== false) {
            return 'Could not reach Razorpay: no internet / DNS on the server. ('.$raw.')';
        }
        if (str_contains($raw, 'cURL error 28') || stripos($raw, 'timed out') !== false) {
            return 'Could not reach Razorpay: the connection timed out (firewall or antivirus may be blocking PHP). ('.$raw.')';
        }

        return 'Could not reach Razorpay: '.$raw;
    }

    private function request(string $method, string $path, array $data = []): array
    {
        if (! $this->configured()) {
            throw new ApiException('Online payments are not configured. Contact Apollo Infotech support.', 503);
        }
        try {
            $http = Http::withBasicAuth((string) config('apollo.razorpay.key_id'), (string) config('apollo.razorpay.key_secret'))
                ->acceptJson()->timeout(20)->retry(2, 300, throw: false);
            if ($this->skipsSslVerification()) {
                $http = $http->withoutVerifying();
            }
            $res = $http
                ->{$method}(config('apollo.razorpay.base_url').$path, $data);
        } catch (Throwable $e) {
            report($e);
            throw new ApiException(self::explainConnectionError($e), 502);
        }
        if ($res->failed()) {
            report(new \RuntimeException('Razorpay '.$path.' failed: '.$res->body()));
            throw new ApiException($res->json('error.description') ?: 'The payment gateway rejected the request.', 502);
        }

        return (array) $res->json();
    }
}
