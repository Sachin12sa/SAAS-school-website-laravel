<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CustomDomain extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'origin_url', 'custom_domain',
        'verification_token', 'domain_type', 'status',
        'verified_at', 'approved_at', 'approved_by',
        'rejection_reason',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (CustomDomain $domain) {
            if (empty($domain->verification_token)) {
                $domain->verification_token = Str::random(40);
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    // ── DNS setup the school must complete ───────────────────────────────────

    /** The TXT record host for ownership verification. */
    public function verificationHost(): string
    {
        return '_shikshara-verify.' . $this->custom_domain;
    }

    /** The TXT record value for ownership verification. */
    public function verificationValue(): string
    {
        return 'shikshara-verify=' . $this->verification_token;
    }

    /** The CNAME target the school points their domain at (so traffic reaches us). */
    public function cnameTarget(): ?string
    {
        return $this->tenant?->primaryDomain();
    }

    /**
     * Check DNS for the ownership TXT record. Returns true when the school has
     * added the record. Network/DNS failures return false (treated as unverified).
     */
    public function checkOwnershipDns(): bool
    {
        $records = @dns_get_record($this->verificationHost(), DNS_TXT) ?: [];

        foreach ($records as $record) {
            $txt = trim($record['txt'] ?? '');
            if ($txt !== '' && hash_equals($this->verificationValue(), $txt)) {
                return true;
            }
        }

        return false;
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'approved' => ['bg' => 'rgba(0,212,160,.12)',  'color' => '#00d4a0'],
            'rejected' => ['bg' => 'rgba(255,77,77,.12)',  'color' => '#ff4d4d'],
            default    => ['bg' => 'rgba(245,166,35,.12)', 'color' => '#f5a623'],
        };
    }
}
