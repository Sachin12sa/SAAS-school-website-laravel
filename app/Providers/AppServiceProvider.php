<?php

namespace App\Providers;

use App\Http\ViewComposers\TenantComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Apply composer to all tenant views
        View::composer('tenant.*', TenantComposer::class);
    }
}