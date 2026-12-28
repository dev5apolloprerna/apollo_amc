<?php

namespace App\Providers;

use App\Services\Auth\JwtService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Reset per request / per queued job (Octane- and worker-safe).
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(JwtService::class, fn ($app) => new JwtService($app['config']->get('jwt')));
    }

    public function boot(): void
    {
        // Mass-assignment and lazy-loading guards: fail loudly outside production.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute((int) config('jwt.login.max_attempts_per_minute', 5))->by('login:'.$email.'|'.$request->ip()),
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('auth-sensitive', fn (Request $request) => Limit::perMinute(5)->by('sens:'.$request->ip()));
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by('register:'.$request->ip()));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(300)->by('wh:'.$request->ip()));
        RateLimiter::for('refresh', fn (Request $request) => Limit::perMinute(30)->by('refresh:'.$request->ip()));
        RateLimiter::for('public-qr', fn (Request $request) => $request->isMethod('post')
            ? Limit::perHour(10)->by('qr-post:'.$request->ip())
            : Limit::perMinute(60)->by('qr:'.$request->ip()));

        // PDFs, Excel exports, uploads and backups are expensive: 30 per minute per user.
        RateLimiter::for('heavy', function (Request $request) {
            $claims = $request->attributes->get('jwt_claims');

            return Limit::perMinute(30)->by('heavy:'.($claims ? ($claims['aud'] ?? 'x').':'.$claims['sub'] : $request->ip()));
        });
        RateLimiter::for('api', function (Request $request) {
            $claims = $request->attributes->get('jwt_claims');
            $key = $claims ? ($claims['aud'] ?? 'x').':'.$claims['sub'] : 'ip:'.$request->ip();

            return Limit::perMinute(240)->by($key);
        });
    }
}
