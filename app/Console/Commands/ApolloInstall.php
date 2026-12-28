<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use App\Models\User;
use App\Services\Auth\JwtService;
use App\Support\Setup\EnvFile;
use App\Support\Setup\HealthChecks;
use Database\Seeders\DemoCompanySeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * One command to get a working installation (local, WAMP, staging):
 * fixes .env, prepares the database, seeds reference data and creates logins.
 * Safe to run repeatedly — every step is idempotent.
 */
class ApolloInstall extends Command
{
    protected $signature = 'apollo:install
        {--admin-email= : Super Admin email (created if no Super Admin exists)}
        {--admin-password= : Super Admin password}
        {--demo : Also create the demo company and demo logins}';

    protected $description = 'Set up Apollo AMC: .env, JWT secrets, cache/queue drivers, database, seed data and logins';

    public function handle(HealthChecks $checks): int
    {
        $env = new EnvFile(base_path('.env'));
        if (! $env->exists()) {
            copy(base_path('.env.example'), base_path('.env'));
            $this->warn('.env was missing — created from .env.example. Set your DB_* values in .env, then run this command again.');

            return self::FAILURE;
        }
        if (is_file(base_path('bootstrap/cache/config.php'))) {
            $this->callSilent('config:clear');
            $this->warn('Cleared cached configuration. Run this command again so it reads your .env.');

            return self::FAILURE;
        }

        $this->step('PHP');
        foreach ($checks->php() as [$status, $label, $detail]) {
            $this->report($status, $label, $detail);
            if ($status === 'fail') {
                return self::FAILURE;
            }
        }

        $this->step('Configuration (.env)');
        $this->fixEnv($env);

        $this->step('Database');
        try {
            try {
                DB::connection()->getPdo();
            } catch (Throwable $e) {
                if (! str_contains($e->getMessage(), '1049') && ! str_contains($e->getMessage(), 'Unknown database')) {
                    throw $e;
                }
                $this->createDatabase();
                DB::purge();
                DB::connection()->getPdo();
                $this->report('ok', 'Database', 'Created '.DB::connection()->getDatabaseName());
            }
            $this->report('ok', 'Connection', DB::connection()->getDatabaseName());
        } catch (Throwable $e) {
            $this->report('fail', 'Connection', strtok($e->getMessage(), "\n"));
            $this->line('   Create the database in phpMyAdmin (utf8mb4_unicode_ci), set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env, then run this command again.');

            return self::FAILURE;
        }

        $this->call('migrate', ['--force' => true]);
        $this->callSilent('db:seed', ['--class' => PermissionSeeder::class, '--force' => true]);
        $this->callSilent('db:seed', ['--class' => ReferenceDataSeeder::class, '--force' => true]);
        $this->report('ok', 'Seed data', 'Permissions, plans, settings, templates');

        $this->step('Logins');
        $this->ensureSuperAdmin();
        if ($this->option('demo') || (app()->environment('local') && ! User::exists() && $this->confirm('Create the demo company and demo logins?', true))) {
            $this->callSilent('db:seed', ['--class' => DemoCompanySeeder::class, '--force' => true]);
            $this->report('ok', 'Demo company', 'owner@ / manager@ / office@ / tech@demo.apolloamc.test — password Password@123');
        }

        $this->callSilent('cache:clear');
        $this->callSilent('route:clear');

        $this->step('Final check');
        $failed = 0;
        foreach ($checks->all() as [$status, $label, $detail]) {
            $this->report($status, $label, $detail);
            $failed += $status === 'fail' ? 1 : 0;
        }

        $this->newLine();
        if ($failed) {
            $this->error("Setup finished with {$failed} problem(s) — see above.");

            return self::FAILURE;
        }
        $front = config('apollo.frontend_url');
        $this->info('Apollo AMC is ready.');
        $this->line(' 1. Start the API:      php artisan serve');
        $this->line(' 2. Start the web app:  (in the web folder) npm install && npm run dev');
        $this->line(" 3. Open:               {$front}/login   ·   Super Admin: {$front}/admin/login");

        return self::SUCCESS;
    }

    private function fixEnv(EnvFile $env): void
    {
        if (! config('app.key')) {
            $this->callSilent('key:generate', ['--force' => true]);
            config(['app.key' => $env->get('APP_KEY')]);
            $this->report('ok', 'APP_KEY', 'Generated');
        } else {
            $this->report('ok', 'APP_KEY', 'Present');
        }

        $company = (string) $env->get('JWT_COMPANY_SECRET');
        $admin = (string) $env->get('JWT_ADMIN_SECRET');
        $weak = fn (string $s) => strlen(base64_decode($s, true) ?: $s) < 32;
        if ($weak($company) || $weak($admin) || $company === $admin) {
            $company = base64_encode(random_bytes(48));
            $admin = base64_encode(random_bytes(48));
            $env->set('JWT_COMPANY_SECRET', $company);
            $env->set('JWT_ADMIN_SECRET', $admin);
            $this->report('ok', 'JWT secrets', 'Generated two new secrets (existing sessions are signed out)');
        } else {
            $this->report('ok', 'JWT secrets', 'Present');
        }
        config(['jwt.audiences.company.secret' => $company, 'jwt.audiences.admin.secret' => $admin]);
        app()->forgetInstance(JwtService::class);

        $redisOk = app(HealthChecks::class)->redisUsable();
        foreach (['CACHE_STORE' => 'cache.default', 'QUEUE_CONNECTION' => 'queue.default'] as $key => $cfg) {
            if (config($cfg) === 'redis' && ! $redisOk) {
                $env->set($key, 'database');
                config([$cfg => 'database']);
                $this->report('ok', $key, 'Redis not available — switched to database');
            } else {
                $this->report('ok', $key, (string) config($cfg));
            }
        }
        if ($env->get('REDIS_CLIENT') === 'phpredis' && ! extension_loaded('redis')) {
            $env->set('REDIS_CLIENT', 'predis');
            config(['database.redis.client' => 'predis']);
        }
        // The API is stateless; sessions are only touched by the browser redirect route.
        $driver = (string) config('session.driver');
        $sessionBroken = ($driver === 'redis' && ! $redisOk)
            || ($driver === 'database' && ! $this->sessionsTableExists());
        if ($sessionBroken || $env->get('SESSION_DRIVER') === null) {
            $env->set('SESSION_DRIVER', 'array');
            config(['session.driver' => 'array']);
        }

        $front = (string) ($env->get('FRONTEND_URL') ?: 'http://localhost:5173');
        if (! $env->get('FRONTEND_URL')) {
            $env->set('FRONTEND_URL', $front);
            config(['apollo.frontend_url' => $front]);
        }
        if (str_starts_with($front, 'http://') && config('jwt.cookies.secure')) {
            $env->set('AUTH_COOKIE_SECURE', 'false');
            config(['jwt.cookies.secure' => false]);
            $this->report('ok', 'AUTH_COOKIE_SECURE', 'Set to false for local http');
        }
        if (! $env->get('CORS_ALLOWED_ORIGINS')) {
            $env->set('CORS_ALLOWED_ORIGINS', $front);
        }
    }

    /** WAMP/XAMPP convenience: create the configured MySQL database if it does not exist yet. */
    private function createDatabase(): void
    {
        $c = config('database.connections.'.config('database.default'));
        $name = (string) ($c['database'] ?? '');
        if (! in_array($c['driver'] ?? '', ['mysql', 'mariadb'], true) || ! preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new \RuntimeException("Database '{$name}' does not exist. Create it in phpMyAdmin.");
        }
        $pdo = new \PDO("mysql:host={$c['host']};port={$c['port']}", $c['username'], $c['password']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    private function sessionsTableExists(): bool
    {
        try {
            return Schema::hasTable('sessions');
        } catch (Throwable) {
            return false;
        }
    }

    private function ensureSuperAdmin(): void
    {
        if (PlatformAdmin::where('status', 'active')->exists() && ! $this->option('admin-email')) {
            $this->report('ok', 'Super Admin', PlatformAdmin::where('status', 'active')->pluck('email')->implode(', '));

            return;
        }

        $demoDefaults = $this->option('demo') && ! $this->option('admin-email') && ! env('SUPERADMIN_EMAIL');
        $email = (string) ($this->option('admin-email') ?: (env('SUPERADMIN_EMAIL')
            ?: ($demoDefaults ? 'admin@apolloamc.test' : $this->ask('Super Admin email', 'admin@apolloamc.test'))));
        $password = (string) ($this->option('admin-password') ?: env('SUPERADMIN_PASSWORD') ?: ($demoDefaults ? 'Admin@Demo2026!' : ''));
        $generated = false;
        if ($password === '') {
            $password = $this->input->isInteractive()
                ? (string) $this->secret('Super Admin password (leave empty to generate one)')
                : '';
            if ($password === '') {
                $password = 'Apollo@'.Str::password(10, symbols: false);
                $generated = true;
            }
        }

        $code = $this->callSilent('apollo:super-admin', ['email' => $email, '--password' => $password]);
        if ($code !== self::SUCCESS) {
            $this->report('fail', 'Super Admin', 'Password must be 12+ characters with upper, lower case and a number. Run: php artisan apollo:super-admin '.$email);

            return;
        }
        $this->report('ok', 'Super Admin', $email.($generated ? "  password: {$password}  (write it down)" : ''));
    }

    private function step(string $title): void
    {
        $this->newLine();
        $this->line("<options=bold>{$title}</>");
    }

    private function report(string $status, string $label, string $detail): void
    {
        $icon = ['ok' => '<fg=green>✔</>', 'warn' => '<fg=yellow>!</>', 'fail' => '<fg=red>✘</>'][$status];
        $this->line(sprintf(' %s  %-22s %s', $icon, $label, $detail));
    }
}
