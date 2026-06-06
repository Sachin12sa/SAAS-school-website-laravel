<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Middleware;

class TenancyServiceProvider extends ServiceProvider
{
    public function events(): array
    {
        return [
            Events\TenantCreated::class => [
                JobPipeline::make([])
                    ->send(fn (Events\TenantCreated $event) => $event->tenant)
                    ->shouldBeQueued(false)
                    ->toListener(),
            ],
            Events\TenantDeleted::class => [
                JobPipeline::make([])
                    ->send(fn (Events\TenantDeleted $event) => $event->tenant)
                    ->shouldBeQueued(false)
                    ->toListener(),
            ],
        ];
    }

    public function register(): void {}

    public function boot(): void
    {
        $this->bootEvents();
        // ← mapRoutes() REMOVED (Handled in bootstrap/app.php for Laravel 11+)
        // ← makeTenancyMiddlewareHighestPriority() REMOVED
        // Laravel 12 has no Http\Kernel — it crashes on boot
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

        // Auto-seed finance defaults for every newly created tenant
        Event::listen(Events\TenantCreated::class, function (Events\TenantCreated $event) {
            try {
                tenancy()->initialize($event->tenant);
                (new \Database\Seeders\ChartOfAccountsSeeder)->run();
                app(\App\Services\Finance\FeeConfigService::class)->seedDefaults();
                tenancy()->end();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('[TenancyServiceProvider] Finance seed failed for tenant '
                    . $event->tenant->id . ': ' . $e->getMessage());
            }
        });
    }
}