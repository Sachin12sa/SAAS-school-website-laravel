<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CmsPartner extends Model
{
    use HasTenantScope;

    protected $table = 'cms_partners';

    protected $fillable = [
        'tenant_id', 'name', 'logo', 'description', 'category', 'url',
        'sort_order', 'is_published',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'sort_order'   => 'integer',
    ];

    public function programs()
    {
        return $this->belongsToMany(CmsProgram::class, 'cms_program_partner', 'partner_id', 'program_id')
            ->withPivot('sort_order');
    }

    public function scopePublished($q)
    {
        return $q->where('is_published', true);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        return Str::startsWith($this->logo, ['http://', 'https://'])
            ? $this->logo
            : url('storage/' . ltrim($this->logo, '/'));
    }

    public static function seedDefaults(?string $tenantId = null): int
    {
        $tenantId ??= (tenancy()->initialized ? tenant('id') : null);
        if (! $tenantId) {
            return 0;
        }

        $created = 0;
        foreach (self::DEFAULTS as $i => $data) {
            if (static::where('tenant_id', $tenantId)->where('name', $data['name'])->exists()) {
                continue;
            }
            static::create(array_merge($data, ['tenant_id' => $tenantId, 'sort_order' => $i + 1]));
            $created++;
        }

        return $created;
    }

    private const DEFAULTS = [
        ['name' => 'Karkhana',          'category' => 'academic',      'description' => 'STEM, robotics, innovation, and project-based learning.'],
        ['name' => 'Digi School',       'category' => 'academic',      'description' => 'Digital learning and classroom technology.'],
        ['name' => 'Inspire Education', 'category' => 'academic',      'description' => 'Academic support, learning programs, and student development.'],
        ['name' => 'VAAV',              'category' => 'academic',      'description' => 'Academic enrichment, creativity, and student exposure.'],
        ['name' => 'Play Nepal',        'category' => 'co_curricular', 'description' => 'Sports, play-based activities, teamwork, leadership, and co-curricular development.'],
    ];
}
