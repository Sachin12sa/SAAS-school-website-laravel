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
         Blade::if('canFeature', function(string $feature): bool {
        return tenant()?->hasFeature($feature) ?? false;
    });
    }
}