<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ClearAll extends Command
{
    protected $signature   = 'clear:all';
    protected $description = 'Clear cache, views, routes, config and sessions in one shot';

    public function handle(): void
    {
        $this->call('cache:clear');
        $this->call('view:clear');
        $this->call('route:clear');
        $this->call('config:clear');

        // Also wipe the file session storage
        $sessionPath = storage_path('framework/sessions');
        if (is_dir($sessionPath)) {
            array_map('unlink', glob($sessionPath . '/*'));
        }

        $this->info('Everything cleared.');
    }
}