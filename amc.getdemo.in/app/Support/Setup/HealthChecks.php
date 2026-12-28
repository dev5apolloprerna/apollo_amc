<?php

namespace App\Support\Setup;

use App\Services\Auth\JwtService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Environment checks shared by `php artisan apollo:doctor`, `apollo:install`
 * and GET /api/v1/health. Each check returns [status, label, detail/fix].
 * status: 'ok' | 'warn' | 'fail'.
 */
class HealthChecks
{
    public const REQUIRED_EXTENSIONS = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'gd', 'zip', 'intl', 'ctype', 'tokenizer', 'xml', 'curl'];

    /** @return list<array{0:string,1:string,2:string}> */
    public function all(): array
    {
        return array_merge(
            $this->php(),
            [$this->appKey(), $this->jwt(), $this->cookies(), $this->cache(), $this->queue(), $this->configCache(), $this->razorpay()],
            $this->database(),
        );
    }

    /**
     * Go-live checks (php artisan apollo:doctor --production).
     *
     * @return list<array{0:string,1:string,2:string}>
     */
    public function production(): array
    {
        $out = [];
        $https = fn (?string $u) => is_string($u) && str_starts_with($u, 'https://');
        $out[] = app()->environment('production') ? ['ok', 'APP_ENV', 'production'] : ['fail', 'APP_ENV', 'Set APP_ENV=production on the live server.'];
        $out[] = config('app.debug') ? ['fail', 'APP_DEBUG', 'Set APP_DEBUG=false — debug pages show secrets and code to visitors.'] : ['ok', 'APP_DEBUG', 'false'];
        $out[] = $https(config('app.url')) ? ['ok', 'APP_URL', config('app.url')] : ['fail', 'APP_URL', 'Use the https:// address of the API.'];
        $out[] = $https(config('apollo.frontend_url')) ? ['ok', 'FRONTEND_URL', config('apollo.frontend_url')] : ['fail', 'FRONTEND_URL', 'Use the https:// address of the web app.'];
        $out[] = config('jwt.cookies.secure') ? ['ok', 'Secure cookies', 'AUTH_COOKIE_SECURE=true'] : ['fail', 'Secure cookies', 'Set AUTH_COOKIE_SECURE=true (requires https).'];
        foreach (['company', 'admin'] as $aud) {
            $len = strlen((string) config("jwt.audiences.{$aud}.secret"));
            $out[] = $len >= 32 ? ['ok', "JWT {$aud} secret", "{$len} characters"] : ['fail', "JWT {$aud} secret", 'Use a random secret of at least 32 characters (php artisan apollo:install generates one).'];
        }
        $origins = (array) config('cors.allowed_origins');
        $out[] = $origins && ! in_array('*', $origins, true) && collect($origins)->every(fn ($o) => $https($o))
            ? ['ok', 'CORS', implode(', ', $origins)] : ['fail', 'CORS', 'CORS_ALLOWED_ORIGINS must list only your https web address(es), never *.'];
        $mailer = (string) config('mail.default');
        $out[] = in_array($mailer, ['log', 'array'], true) ? ['fail', 'Email', "MAIL_MAILER={$mailer} — emails are not sent. Configure SMTP / SES."] : ['ok', 'Email', $mailer.' via '.config("mail.mailers.{$mailer}.host", '—')];
        $beat = Cache::get('apollo:scheduler-heartbeat');
        $out[] = $beat && now()->diffInMinutes($beat, true) <= 5 ? ['ok', 'Scheduler', 'Last run '.$beat]
            : ['fail', 'Scheduler', 'Not running. Add the cron: * * * * * cd /path/to/api && php artisan schedule:run >> /dev/null 2>&1'];
        $out[] = in_array((string) config('queue.default'), ['sync'], true) ? ['warn', 'Queue', 'QUEUE_CONNECTION=sync — fine for now (mail is sent in the request).'] : ['ok', 'Queue', (string) config('queue.default').' (run a worker under supervisor)'];
        $key = (string) config('apollo.razorpay.key_id');
        $out[] = str_starts_with($key, 'rzp_live_') ? ['ok', 'Razorpay', 'Live keys'] : ['warn', 'Razorpay', $key ? 'Test keys in production — customers cannot really pay.' : 'Not configured — online subscription payments are off.'];
        $out[] = config('apollo.razorpay.webhook_secret') ? ['ok', 'Razorpay webhook', 'Secret set'] : ['warn', 'Razorpay webhook', 'RAZORPAY_WEBHOOK_SECRET is empty — payments still activate from the browser, but not if the customer closes the page.'];
        if (config('apollo.razorpay.local_skip_ssl_verify') || config('apollo.whatsapp.local_skip_ssl_verify')) {
            $out[] = ['fail', 'SSL verification', 'Remove RAZORPAY_LOCAL_SKIP_SSL_VERIFY / WHATSAPP_LOCAL_SKIP_SSL_VERIFY from the production .env.'];
        }
        try {
            $latest = collect(app(\App\Services\Ops\BackupService::class)->list())->first();
            $out[] = $latest && now()->diffInHours(\Carbon\Carbon::parse($latest['created_at']), true) <= 36 ? ['ok', 'Backups', 'Latest '.$latest['name']]
                : ['fail', 'Backups', 'No backup in the last 36 hours. Run php artisan apollo:backup and check the scheduler. Copy backups off the server (BACKUP_DISK=s3).'];
        } catch (Throwable $e) {
            $out[] = ['fail', 'Backups', $e->getMessage()];
        }
        $out[] = config('apollo.backup.disk') === 'local' ? ['warn', 'Backup location', 'Backups stay on this server. Use BACKUP_DISK=s3 (or copy them off daily) so a disk failure does not lose them.'] : ['ok', 'Backup location', (string) config('apollo.backup.disk')];
        $out[] = is_writable(storage_path()) ? ['ok', 'Storage', 'Writable'] : ['fail', 'Storage', 'storage/ is not writable by the web server user.'];

        return $out;
    }

    public function php(): array
    {
        $out = [];
        $out[] = version_compare(PHP_VERSION, '8.2.0', '>=')
            ? ['ok', 'PHP version', PHP_VERSION]
            : ['fail', 'PHP version', PHP_VERSION.' — PHP 8.2 or newer is required.'];

        $missing = array_values(array_filter(self::REQUIRED_EXTENSIONS, fn ($e) => ! extension_loaded($e)));
        $out[] = $missing === []
            ? ['ok', 'PHP extensions', 'All required extensions loaded']
            : ['fail', 'PHP extensions', 'Missing: '.implode(', ', $missing).'. Enable them in '.(php_ini_loaded_file() ?: 'php.ini').' (remove the leading ;) and restart the terminal.'];

        return $out;
    }

    public function appKey(): array
    {
        return config('app.key')
            ? ['ok', 'APP_KEY', 'Set']
            : ['fail', 'APP_KEY', 'Empty. Run: php artisan key:generate'];
    }

    public function jwt(): array
    {
        try {
            $company = (string) config('jwt.audiences.company.secret');
            $admin = (string) config('jwt.audiences.admin.secret');
            if ($company !== '' && $company === $admin) {
                return ['fail', 'JWT secrets', 'JWT_COMPANY_SECRET and JWT_ADMIN_SECRET must be different. Run: php artisan apollo:install'];
            }
            $jwt = app(JwtService::class);
            foreach ([JwtService::AUD_COMPANY, JwtService::AUD_ADMIN] as $aud) {
                $jwt->verify($jwt->issue($aud, 1, '00000000000000000000000000')['token'], $aud);
            }

            return ['ok', 'JWT secrets', 'Company and admin tokens sign and verify correctly'];
        } catch (Throwable $e) {
            return ['fail', 'JWT secrets', $e->getMessage().' Run: php artisan apollo:install'];
        }
    }

    public function cookies(): array
    {
        $secure = (bool) config('jwt.cookies.secure');
        $front = (string) config('apollo.frontend_url');
        if ($secure && str_starts_with($front, 'http://')) {
            return ['fail', 'Auth cookies', 'AUTH_COOKIE_SECURE=true but FRONTEND_URL is http:// — browsers drop Secure cookies on http, so you are logged out on refresh. Set AUTH_COOKIE_SECURE=false for local development.'];
        }

        return ['ok', 'Auth cookies', ($secure ? 'Secure' : 'Not secure (local http)').', frontend '.$front];
    }

    public function cache(): array
    {
        $store = (string) config('cache.default');
        try {
            Cache::put('apollo:health', 'ok', 10);
            $ok = Cache::get('apollo:health') === 'ok';

            return $ok ? ['ok', 'Cache', "Store '{$store}' works"] : ['fail', 'Cache', "Store '{$store}' did not return the stored value."];
        } catch (Throwable $e) {
            return ['fail', 'Cache', "Store '{$store}' failed: ".$this->short($e).' Fix: set CACHE_STORE=database in .env (or run php artisan apollo:install).'];
        }
    }

    public function queue(): array
    {
        $conn = (string) config('queue.default');
        if ($conn === 'redis' && ! $this->redisUsable()) {
            return ['fail', 'Queue', "QUEUE_CONNECTION=redis but Redis is not available. Set QUEUE_CONNECTION=database."];
        }

        return ['ok', 'Queue', "Connection '{$conn}'".($conn === 'sync' ? '' : ' — run php artisan queue:work to send emails')];
    }

    /** Only run by apollo:doctor / apollo:install (makes one outbound call to Razorpay). */
    public function razorpay(): array
    {
        $gw = app(\App\Services\Billing\RazorpayGateway::class);
        if (! $gw->configured()) {
            return ['warn', 'Razorpay', app()->environment('local')
                ? 'Keys not set — payments run in test-simulator mode (local only).'
                : 'Keys not set — online payment is unavailable. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET.'];
        }
        $mode = str_starts_with((string) $gw->keyId(), 'rzp_live_') ? 'LIVE' : 'TEST';
        try {
            $gw->ping();
            $webhook = (string) config('apollo.razorpay.webhook_secret') !== '' ? 'webhook secret set' : 'webhook secret not set (needed on a public server)';

            $ssl = $gw->skipsSslVerification() ? ' · SSL check skipped (local test mode only)' : '';

            return [$ssl ? 'warn' : 'ok', 'Razorpay', "{$mode} keys work · {$webhook}{$ssl}"];
        } catch (\App\Exceptions\ApiException $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'Authentication failed') !== false || stripos($msg, 'rejected') !== false) {
                $msg = 'Key ID / Key Secret rejected by Razorpay — copy both again from Dashboard → Settings → API Keys (same Test/Live mode). '.$msg;
            }

            return ['fail', 'Razorpay', $msg];
        }
    }

    public function configCache(): array
    {
        return is_file(base_path('bootstrap/cache/config.php'))
            ? ['warn', 'Config cache', 'Config is cached; .env changes are ignored until you run: php artisan config:clear']
            : ['ok', 'Config cache', 'Not cached (reads .env directly)'];
    }

    public function database(): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            return [['fail', 'Database', 'Cannot connect ('.config('database.default').'): '.$this->short($e)
                .' Fix: create the database in phpMyAdmin and set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD in .env.']];
        }

        $out = [['ok', 'Database', 'Connected to '.DB::connection()->getDatabaseName()]];
        $missing = array_values(array_filter(['users', 'companies', 'permissions', 'roles', 'refresh_tokens', 'plans', 'cache', 'jobs'], fn ($t) => ! Schema::hasTable($t)));
        if ($missing !== []) {
            $out[] = ['fail', 'Tables', 'Missing: '.implode(', ', $missing).'. Run: php artisan apollo:install (or import database/sql/apollo_amc_schema.sql).'];

            return $out;
        }
        $out[] = ['ok', 'Tables', 'Schema present'];

        $perms = DB::table('permissions')->count();
        $out[] = $perms > 0 ? ['ok', 'Permissions', "{$perms} seeded"] : ['fail', 'Permissions', 'None seeded. Run: php artisan db:seed --class=PermissionSeeder'];

        $admins = DB::table('platform_admins')->where('status', 'active')->count();
        $out[] = $admins > 0 ? ['ok', 'Super Admin accounts', (string) $admins]
            : ['fail', 'Super Admin accounts', 'None. Run: php artisan apollo:super-admin you@example.com'];

        $users = DB::table('company_memberships')->where('status', 'active')->count();
        $out[] = $users > 0 ? ['ok', 'Company users', (string) $users]
            : ['warn', 'Company users', 'None yet. For demo logins run: php artisan apollo:install --demo'];

        return $out;
    }

    public function redisUsable(): bool
    {
        $client = (string) config('database.redis.client', 'phpredis');
        if ($client === 'phpredis' && ! extension_loaded('redis')) {
            return false;
        }
        if ($client === 'predis' && ! class_exists(\Predis\Client::class)) {
            return false;
        }
        try {
            \Illuminate\Support\Facades\Redis::connection()->ping();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function short(Throwable $e): string
    {
        return trim(strtok($e->getMessage(), "\n"));
    }
}
