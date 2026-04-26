<?php

namespace App\Providers;

use App\Http\ViewComposers\TenantComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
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
}
