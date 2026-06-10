<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class SystemHealthController extends Controller
{
    public function index()
    {
        // ── Failed jobs ────────────────────────────────────────────────────────
        $failedJobs = DB::table('failed_jobs')
                        ->orderByDesc('failed_at')
                        ->paginate(20);

        // ── Platform health metrics ────────────────────────────────────────────
        $health = [
            'total_tenants'    => Tenant::count(),
            'active_tenants'   => Tenant::where('status', 'active')->count(),
            'suspended_tenants'=> Tenant::where('status', 'suspended')->count(),
            'failed_jobs_count'=> DB::table('failed_jobs')->count(),
            'pending_jobs'     => DB::table('jobs')->count(),
            'cache_driver'     => config('cache.default'),
            'queue_driver'     => config('queue.default'),
            'db_driver'        => config('database.default'),
            'php_version'      => PHP_VERSION,
            'laravel_version'  => app()->version(),
        ];

        // ── Recent errors from failed_jobs (last 5) ───────────────────────────
        $recentFailures = DB::table('failed_jobs')
                            ->orderByDesc('failed_at')
                            ->limit(5)
                            ->get();

        return view('central.superadmin.system.health', compact('health', 'failedJobs', 'recentFailures'));
    }

    /**
     * Retry a single failed job.
     */
    public function retryJob(string $uuid)
    {
        if (! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            return back()->with('error', "No failed job found with ID {$uuid}.");
        }

        try {
            Artisan::call('queue:retry', ['id' => [$uuid]]);

            return back()->with('success', "Job {$uuid} re-queued.");
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to retry job: '.$e->getMessage());
        }
    }

    /**
     * Retry ALL failed jobs.
     */
    public function retryAll()
    {
        $count = DB::table('failed_jobs')->count();

        if ($count === 0) {
            return back()->with('success', 'There are no failed jobs to retry.');
        }

        try {
            Artisan::call('queue:retry', ['id' => ['all']]);

            return back()->with('success', "Re-queued {$count} failed job(s).");
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to retry jobs: '.$e->getMessage());
        }
    }

    /**
     * Delete a single failed job.
     */
    public function deleteJob(string $uuid)
    {
        if (! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            return back()->with('error', "No failed job found with ID {$uuid}.");
        }

        try {
            Artisan::call('queue:forget', ['id' => $uuid]);

            return back()->with('success', "Failed job {$uuid} deleted.");
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to delete job: '.$e->getMessage());
        }
    }

    /**
     * Flush ALL failed jobs.
     */
    public function flushAll()
    {
        $count = DB::table('failed_jobs')->count();

        if ($count === 0) {
            return back()->with('success', 'There are no failed jobs to flush.');
        }

        try {
            Artisan::call('queue:flush');

            return back()->with('success', "Flushed {$count} failed job(s).");
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to flush failed jobs: '.$e->getMessage());
        }
    }

    /**
     * Clear application, config, route, and view caches.
     * Useful after deploying config/env changes without SSH access.
     */
    public function clearCache()
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');

            return back()->with('success', 'Application cache cleared (cache, config, route, view).');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to clear cache: '.$e->getMessage());
        }
    }
}
