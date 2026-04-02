<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;

class TenancyServiceProvider extends ServiceProvider
{
    // Events → Jobs for new tenant lifecycle
    public function events(): array
    {
        return [
            Events\TenantCreated::class => [
                JobPipeline::make([
                    // We skip CreateDatabase (single-DB mode)
                    // Jobs\CreateDatabase::class,
                    // Jobs\MigrateDatabase::class,
                    // Jobs\SeedDatabase::class,
                ])->send(fn (Events\TenantCreated $event) => $event->tenant)
                  ->shouldBeQueued(false)
                  ->toListener(),
            ],

            Events\TenantDeleted::class => [
                JobPipeline::make([
                    // Jobs\DeleteDatabase::class,
                ])->send(fn (Events\TenantDeleted $event) => $event->tenant)
                  ->shouldBeQueued(false)
                  ->toListener(),
            ],
        ];
    }

    public function register(): void {}

    public function boot(): void
    {
        $this->bootEvents();
        $this->mapRoutes();
    }

    protected function bootEvents(): void
    {
        foreach ($this->events() as $event => $listeners) {
            foreach (array_unique($listeners) as $listener) {
                if ($listener instanceof JobPipeline) {
                    Event::listen($event, $listener);
                } else {
                    Event::listen($event, $listener);
                }
            }
        }
    }

    protected function mapRoutes(): void
    {
        Route::middleware([
            'web',
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ])->group(base_path('routes/tenant.php'));
    }
}
