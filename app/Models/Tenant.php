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
        return ['id', 'name', 'email', 'subdomain', 'plan', 'status'];
    }

    // All relationships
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

    /**
     * Shortcut to get/set a site setting — use anywhere.
     * Usage: tenant()->setting('school_name')
     *        tenant()->setting('school_name', 'New Name')
     */
    public function setting(string $key, mixed $set = null): mixed
    {
        if ($set !== null) {
            SiteSetting::set($key, $set);
            return $set;
        }
        return SiteSetting::get($key);
    }

    /**
     * Check if this tenant's plan includes a specific feature.
     *
     * Features are stored as a JSON array on the Plan model, e.g.:
     *   ["sms", "library", "fee_management", "advanced_reports"]
     *
     * Usage:  tenant()->hasFeature('sms')
     *         @canFeature('sms')
     */
    public function hasFeature(string $feature): bool
    {
        // Look up the plan by slug — plans have a 'features' JSON column
        $plan = Plan::where('slug', $this->plan)->first();

        if (! $plan) {
            return false;
        }

        $features = $plan->features ?? [];

        return in_array($feature, $features, strict: true);
    }

    /**
     * Get the Plan model for this tenant.
     */
    public function planModel(): ?Plan
    {
        return Plan::where('slug', $this->plan)->first();
    }
}