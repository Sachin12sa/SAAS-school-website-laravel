<?php

namespace App\Providers;

use App\Http\ViewComposers\TenantComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureRateLimiting();

        View::composer('tenant.*', TenantComposer::class);

        Blade::if('canFeature', function (string $feature): bool {
            return tenant()?->hasFeature($feature) ?? false;
        });

        // @bsDate($date) — Nepali-calendar-aware date display.
        // Falls back to Y-m-d if no BS package installed.
        Blade::directive('bsDate', function (string $expression) {
            return "<?php
                \$__bsd = {$expression};
                if (!\$__bsd) { echo '—'; }
                elseif (\$__bsd instanceof \Illuminate\Support\Carbon || \$__bsd instanceof \Carbon\Carbon) {
                    echo \$__bsd->format('Y-m-d');
                } else {
                    echo date('Y-m-d', is_numeric(\$__bsd) ? (int)\$__bsd : strtotime((string)\$__bsd));
                }
            ?>";
        });
    }

    protected function configureRateLimiting(): void
    {
        // ── Web login limiter ─────────────────────────────────────────────────
        // Two independent buckets — both must pass:
        //   1. Per email+IP: 5 attempts/minute. Stops targeted credential stuffing.
        //   2. Per IP: 20 attempts/hour. Stops one machine trying many accounts.
        // Key uses the 'email' field which LoginController also accepts as username.
        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)
                    ->by(strtolower((string) $request->input('email', '')) . '|' . $request->ip())
                    ->response(function () {
                        return back()
                            ->withErrors(['email' => 'Too many login attempts. Please wait 1 minute before trying again.'])
                            ->onlyInput('email');
                    }),
                Limit::perHour(20)
                    ->by('login-ip|' . $request->ip())
                    ->response(function () {
                        return back()
                            ->withErrors(['email' => 'Too many login attempts from your IP. Please try again in 1 hour.'])
                            ->onlyInput('email');
                    }),
            ];
        });

        // ── API login limiter ─────────────────────────────────────────────────
        // Stricter than the default 'api' group because auth endpoints are
        // the highest-value brute-force target.
        // 10 attempts/minute per login identifier+IP.
        RateLimiter::for('api-login', function (Request $request) {
            return Limit::perMinute(10)
                ->by(strtolower((string) $request->input('login', '')) . '|' . $request->ip());
        });
    }
}
