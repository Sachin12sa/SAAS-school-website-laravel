<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    public static function getCustomColumns(): array
    {
        return [
            'id', 'name', 'email', 'subdomain', 'plan', 'status',
            // Subscription fields
            'branch_name', 'mobile_no', 'currency', 'currency_symbol',
            'city', 'state', 'address',
            'system_logo', 'text_logo', 'printing_logo', 'report_card_logo',
            'subscription_start', 'subscription_expiry', 'payment_status',
            'website_template',
        ];
    }

    // ── Relationships ──────────────────────────────────────────────────────────
    public function users()        { return $this->hasMany(User::class); }
    public function pages()        { return $this->hasMany(Page::class); }
    public function menus()        { return $this->hasMany(Menu::class); }
    public function newsPosts()    { return $this->hasMany(NewsPost::class); }
    public function events()       { return $this->hasMany(Event::class); }
    public function teachers()     { return $this->hasMany(TeacherWebsite::class); }
    public function faqs()         { return $this->hasMany(Faq::class); }
    public function galleries()    { return $this->hasMany(Gallery::class); }
    public function testimonials() { return $this->hasMany(Testimonial::class); }
    public function admissions()   { return $this->hasMany(Admission::class); }
    public function contacts()     { return $this->hasMany(Contact::class); }
    public function settings()     { return $this->hasMany(SiteSetting::class); }

    public function subscriptionTransactions()
    {
        return $this->hasMany(SubscriptionTransaction::class, 'tenant_id', 'id');
    }

    public function customDomains()
    {
        return $this->hasMany(CustomDomain::class, 'tenant_id', 'id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────
    public function setting(string $key, mixed $set = null): mixed
    {
        if ($set !== null) {
            SiteSetting::set($key, $set);
            return $set;
        }
        return SiteSetting::get($key);
    }

    public function hasFeature(string $feature): bool
    {
        // ── Basic AI generators are free for every school ─────────────────────
        // Homework, notice board, bulk SMS, and report remarks all run on Groq,
        // which is completely free. No plan upgrade or add-on purchase needed.
        // Consent is still enforced separately by the ai.consent middleware.
        if (\App\Services\AI\AIFeatures::isBasic($feature)) {
            return true;
        }

        // 1. Plan-level features
        $plan = $this->planModel();
        if ($plan && in_array($feature, $plan->features ?? [], strict: true)) {
            return true;
        }

        // 2. Super Admin granted features (TenantFeature override)
        if (\App\Models\TenantFeature::where('tenant_id', $this->id)
                ->where('feature', $feature)
                ->active()
                ->exists()) {
            return true;
        }

        // 3. Purchased add-ons — check if any active add-on unlocks this feature
        return \App\Models\TenantAddon::forTenant($this->id)
            ->active()
            ->get()
            ->contains(function ($addon) use ($feature) {
                $catalog = $addon->catalog();
                return $catalog && in_array($feature, $catalog->features ?? [], strict: true);
            });
    }

    /** All per-tenant granted features (active only). */
    public function grantedFeatures()
    {
        return \App\Models\TenantFeature::where('tenant_id', $this->id)
            ->active()
            ->pluck('feature')
            ->toArray();
    }

    public function hasPlan(): bool
    {
        return ! empty($this->plan) && $this->planModel() !== null;
    }

    public function planModel(): ?Plan
    {
        return Plan::where('slug', $this->plan)->first();
    }

    /**
     * Subscription status: active | expired | inactive
     */
    public function subscriptionStatus(): string
    {
        if ($this->status === 'suspended') return 'inactive';
        if ($this->subscription_expiry && \Carbon\Carbon::parse($this->subscription_expiry)->isPast()) {
            return 'expired';
        }
        return 'active';
    }

    public function subscriptionStatusBadge(): array
    {
        return match ($this->subscriptionStatus()) {
            'active'   => ['label' => 'Active',   'bg' => 'rgba(0,212,160,.12)',  'color' => '#00d4a0'],
            'expired'  => ['label' => 'Expired',  'bg' => 'rgba(255,77,77,.12)',  'color' => '#ff4d4d'],
            'inactive' => ['label' => 'Inactive', 'bg' => 'rgba(107,107,128,.12)', 'color' => '#6b6b80'],
            default    => ['label' => 'Unknown',  'bg' => 'rgba(255,255,255,.06)', 'color' => '#6b6b80'],
        };
    }

    public static function centralDomain(): string
    {
        return config('tenancy.central_domains')[0] ?? parse_url((string) config('app.url'), PHP_URL_HOST) ?? 'localhost';
    }

    public function primaryDomain(): string
    {
        return $this->subdomain . '.' . self::centralDomain();
    }

    public function primaryUrl(string $path = ''): string
    {
        $appUrl = (string) config('app.url', 'http://localhost');
        $scheme = request()?->getScheme() ?: parse_url($appUrl, PHP_URL_SCHEME) ?: 'http';
        $port = parse_url($appUrl, PHP_URL_PORT);
        $url = $scheme . '://' . $this->primaryDomain();

        if ($port && ! in_array((int) $port, [80, 443], true)) {
            $url .= ':' . $port;
        }

        return rtrim($url, '/') . '/' . ltrim($path, '/');
    }

    public function syncPrimaryDomain(): void
    {
        $this->domains()->updateOrCreate(
            ['domain' => $this->primaryDomain()],
            ['domain' => $this->primaryDomain()]
        );

        $candidateDomains = collect(config('tenancy.central_domains', []))
            ->map(fn ($domain) => $this->subdomain . '.' . $domain)
            ->push($this->subdomain . '.localhost')
            ->unique()
            ->reject(fn ($domain) => $domain === $this->primaryDomain())
            ->values()
            ->all();

        if ($candidateDomains) {
            $this->domains()->whereIn('domain', $candidateDomains)->delete();
        }
    }

    /**
     * Activate subscription after a confirmed payment.
     * Called by both the Stripe webhook and the Khalti verify callback.
     *
     * Records a subscription_transaction and updates the tenant's
     * subscription_start, subscription_expiry and payment_status.
     *
     * @param  \App\Models\Plan  $plan
     * @param  string  $method        'stripe' | 'khalti' | 'offline'
     * @param  float   $amount        Amount in the plan's currency
     * @param  string  $referenceNo   Stripe session ID or Khalti transaction ID
     */
    public function activateSubscription(
        Plan   $plan,
        string $method,
        float  $amount,
        string $referenceNo,
    ): void {
        $expiry = $plan->calculateExpiry();

        // Update the tenant's subscription fields
        $this->update([
            'plan'                => $plan->slug,
            'payment_status'      => 'paid',
            'subscription_start'  => now()->toDateString(),
            'subscription_expiry' => $expiry?->toDateString(),
        ]);

        // Record the transaction (idempotent — skip if reference already recorded)
        \App\Models\SubscriptionTransaction::firstOrCreate(
            ['reference_no' => $referenceNo],
            [
                'tenant_id'      => $this->id,
                'plan_id'        => $plan->id,
                'amount'         => $amount,
                'status'         => 'approved',
                'payment_status' => 'paid',
                'payment_method' => $method,
                'approved_at'    => now(),
                'notes'          => "Activated via {$method} payment.",
            ]
        );

        \Illuminate\Support\Facades\Log::info('[Subscription] Activated', [
            'tenant_id'  => $this->id,
            'plan'       => $plan->slug,
            'method'     => $method,
            'expiry'     => $expiry?->toDateString() ?? 'lifetime',
            'ref'        => $referenceNo,
        ]);
    }
}
