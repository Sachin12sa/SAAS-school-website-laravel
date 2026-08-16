<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SchoolAlertNotification;
use App\Services\AI\MorningBriefingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Sends morning briefings to school admins / principals.
 *
 * Design goals:
 *   - One school may start at 06:00, another at 10:00 — every school picks their own time.
 *   - Schools with two shifts (morning + evening) can configure both slots.
 *   - The scheduler runs this every 5 minutes; per-tenant timezone math + Redis dedup
 *     ensures each school gets exactly one briefing per configured slot per day.
 *
 * Per-tenant SiteSettings keys:
 *   ai_briefing_enabled   → '1' / '0'           (default: 0)
 *   ai_briefing_time_1    → 'HH:MM' 24h          (default: '07:00')
 *   ai_briefing_time_2    → 'HH:MM' 24h or ''    (optional second shift, e.g. '13:00')
 *   ai_briefing_timezone  → TZ string             (default: 'Asia/Kathmandu')
 *   ai_briefing_recipient → 'admin' / 'all_staff' (default: 'admin')
 *
 * Redis dedup key: copilot_briefing:{tenantId}:{YYYY-MM-DD}:{slot}
 *   → set on first send, TTL = 25 hours (prevents double-send even across midnight edge cases)
 *
 * Schedule: every 5 minutes — see routes/console.php
 * Run manually: php artisan copilot:briefing [--tenant=<id>] [--dry-run]
 */
class SendMorningBriefings extends Command
{
    protected $signature = 'copilot:briefing
                            {--tenant= : Run only for a specific tenant ID}
                            {--dry-run : Show who would be notified without sending}
                            {--force   : Skip time-window check — send immediately (for testing)}';

    protected $description = 'Send AI-generated morning briefings to school admins for all active tenants.';

    /** Window: how many minutes past the configured time we will still send (handles scheduler drift). */
    private const WINDOW_MINUTES = 5;

    public function handle(): int
    {
        $isDryRun     = $this->option('dry-run');
        $isForced     = $this->option('force');
        $tenantFilter = $this->option('tenant');

        // In local/dev, allow any payment_status so you can test without a paid plan.
        // In production only 'paid' and 'trial' tenants receive briefings.
        $allowedPaymentStatuses = app()->environment('local', 'development')
            ? ['paid', 'unpaid', 'trial', 'grace']
            : ['paid', 'trial'];

        $tenants = Tenant::query()
            ->where('status', 'active')
            ->whereIn('payment_status', $allowedPaymentStatuses)
            ->when($tenantFilter, fn ($q) => $q->where('id', $tenantFilter))
            ->get();

        if ($tenants->isEmpty()) {
            $this->info('No active tenants found.');
            return self::SUCCESS;
        }

        $sent    = 0;
        $skipped = 0;

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                [$s, $sk] = $this->processForTenant($tenant, $isDryRun, $isForced);
                $sent    += $s;
                $skipped += $sk;
            } catch (\Throwable $e) {
                $this->error("  [{$tenant->id}] {$tenant->name}: ERROR — {$e->getMessage()}");
                Log::error('[MorningBriefing] Command error', [
                    'tenant_id' => $tenant->id,
                    'error'     => $e->getMessage(),
                ]);
            } finally {
                tenancy()->end();
            }
        }

        $action = $isDryRun ? 'would be sent' : 'sent';
        $this->info("Morning briefings complete. {$sent} briefing(s) {$action}, {$skipped} tenant(s) skipped.");

        return self::SUCCESS;
    }

    // ── Per-tenant processing ─────────────────────────────────────────────────

    /**
     * @return array{int, int}  [$sent, $skipped]
     */
    private function processForTenant(Tenant $tenant, bool $isDryRun, bool $isForced): array
    {
        // ── 1. Is the feature enabled for this school? ────────────────────────
        if (SiteSetting::get('ai_briefing_enabled', '0') !== '1') {
            return [0, 1];
        }

        // ── 2. What time(s) has the school configured? ────────────────────────
        $tz    = SiteSetting::get('ai_briefing_timezone', 'Asia/Kathmandu');
        $time1 = SiteSetting::get('ai_briefing_time_1', '07:00');
        $time2 = SiteSetting::get('ai_briefing_time_2', '');  // optional 2nd shift

        $slots = array_filter([$time1, $time2 ?: null]);

        // ── 3. Check which slot(s) are due right now ──────────────────────────
        $nowInTz  = Carbon::now($tz);
        $dateStr  = $nowInTz->toDateString();
        $dueSlots = [];

        foreach ($slots as $slot) {
            if (! preg_match('/^\d{2}:\d{2}$/', $slot)) {
                continue;
            }

            $dedupKey = "copilot_briefing:{$tenant->id}:{$dateStr}:{$slot}";

            // Already sent today for this slot?
            if (Cache::has($dedupKey)) {
                continue;
            }

            if ($isForced) {
                $dueSlots[$slot] = $dedupKey;
                continue;
            }

            // Is the current tenant-local time within the delivery window?
            [$h, $m]    = explode(':', $slot);
            $slotStart  = Carbon::createFromTime((int) $h, (int) $m, 0, $tz)->setDateFrom($nowInTz);
            $slotEnd    = $slotStart->copy()->addMinutes(self::WINDOW_MINUTES);

            if ($nowInTz->between($slotStart, $slotEnd)) {
                $dueSlots[$slot] = $dedupKey;
            }
        }

        if (empty($dueSlots)) {
            return [0, 1]; // no slot due yet
        }

        // ── 4. Generate the briefing ──────────────────────────────────────────
        if ($isDryRun) {
            foreach ($dueSlots as $slot => $_) {
                $this->line("  [{$tenant->id}] {$tenant->name}: [DRY] Would send briefing for slot {$slot} ({$tz})");
            }
            return [count($dueSlots), 0];
        }

        $briefing = (new MorningBriefingService())->generate();

        if (! $briefing) {
            Log::warning('[MorningBriefing] generate() returned null', ['tenant_id' => $tenant->id]);
            return [0, 1];
        }

        // ── 5. Who receives it? ───────────────────────────────────────────────
        $recipientMode = SiteSetting::get('ai_briefing_recipient', 'admin');
        $recipients    = $this->getRecipients($recipientMode);

        if ($recipients->isEmpty()) {
            return [0, 1];
        }

        // ── 6. Send via SchoolAlertNotification ───────────────────────────────
        $notification = new SchoolAlertNotification(
            category: 'ai_briefing',
            title:    $briefing['title'],
            body:     $briefing['body'],
            url:      $briefing['url'],
            icon:     'bi-sun-fill',
            tone:     'info',
            meta:     ['summary' => $briefing['summary']],
        );

        foreach ($recipients as $user) {
            $user->notify($notification);
        }

        // ── 7. Mark slots as sent (25hr TTL covers midnight edge cases) ───────
        foreach ($dueSlots as $slot => $dedupKey) {
            Cache::put($dedupKey, 1, now()->addHours(25));
        }

        $this->line(sprintf(
            '  [%s] %s: briefing sent to %d recipient(s) via slot(s): %s',
            $tenant->id,
            $tenant->name,
            $recipients->count(),
            implode(', ', array_keys($dueSlots)),
        ));

        return [count($dueSlots), 0];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Get the users who should receive the briefing.
     *
     *   'admin'     → user_type = 1 (school admins only)
     *   'all_staff' → user_type IN (1, 2) (admins + all teachers)
     */
    private function getRecipients(string $mode)
    {
        $query = User::where('is_delete', 0);

        if ($mode === 'all_staff') {
            $query->whereIn('user_type', [1, 2]);
        } else {
            $query->where('user_type', 1); // default: admins only
        }

        return $query->get();
    }
}
