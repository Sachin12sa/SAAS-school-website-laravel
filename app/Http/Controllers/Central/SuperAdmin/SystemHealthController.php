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
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        return back()->with('success', "Job {$uuid} re-queued.");
    }

    /**
     * Retry ALL failed jobs.
     */
    public function retryAll()
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        return back()->with('success', 'All failed jobs have been re-queued.');
    }

    /**
     * Delete a single failed job.
     */
    public function deleteJob(string $uuid)
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        return back()->with('success', "Failed job {$uuid} deleted.");
    }

    /**
     * Flush ALL failed jobs.
     */
    public function flushAll()
    {
        Artisan::call('queue:flush');
        return back()->with('success', 'All failed jobs have been flushed.');
    }
}
