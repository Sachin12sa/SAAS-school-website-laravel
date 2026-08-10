<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * A named grade scale "set" — owns its grade bands (marks_grades).
 * An exam grades against one scale; null on the exam = the tenant default.
 */
class GradeScale extends Model
{
    use HasTenantScope;

    protected $table = 'grade_scales';

    /** GPA aggregation methodologies the builder offers. */
    public const METHODOLOGIES = [
        'simple' => [
            'label'   => 'Simple Average',
            'formula' => 'GPA = Σ Grade Points of all subjects ÷ Total No. of Subjects',
            'hint'    => 'Every subject counts equally — no credit weighting.',
        ],
        'credit_weighted' => [
            'label'   => 'NEB Credit Weighted',
            'formula' => 'GPA = Σ (GP × (Th Credit + Pr Credit)) ÷ Σ (Th Credit + Pr Credit)',
            'hint'    => 'NEB style — subjects with more theory + practical credit hours weigh more.',
        ],
        'cgpa' => [
            'label'   => 'CGPA (Total Credit)',
            'formula' => 'GPA = Σ (Total Credit × Final GP) ÷ Σ Total Credit',
            'hint'    => 'Weighted by each subject\'s total credit hour.',
        ],
    ];

    /** Lifecycle of a grading system version. */
    public const STATUS_DRAFT    = 'draft';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'methodology',
        'is_default',
        'created_by',
        'version',
        'status',
        'parent_scale_id',
        'locked_at',
    ];

    protected $attributes = [
        'version' => 1,
        'status'  => self::STATUS_ACTIVE,
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'version'    => 'integer',
        'locked_at'  => 'datetime',
    ];

    public function bands(): HasMany
    {
        return $this->hasMany(MarksGradeModel::class, 'grade_scale_id');
    }

    /** The tenant's default scale (falls back to the first one). */
    public static function defaultScale(): ?self
    {
        return static::where('is_default', true)->first() ?? static::orderBy('id')->first();
    }

    /** Guarantee a default scale exists for this tenant, returning it. */
    public static function ensureDefault(): self
    {
        if ($scale = static::where('is_default', true)->first()) {
            return $scale;
        }
        if ($any = static::orderBy('id')->first()) {
            $any->update(['is_default' => true]);
            return $any;
        }
        return static::create([
            'name'       => 'Default Scale',
            'is_default' => true,
            'created_by' => Auth::id(),
        ]);
    }

    /** Make this the one and only default scale for the tenant. */
    public function makeDefault(): void
    {
        static::where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }

    // ── Versioning & immutability (V2 spec §10 + §7 determinism) ─────────────

    /**
     * A scale becomes locked the moment it has produced a finalized result.
     * From then on its bands are academic history: editing them would silently
     * re-grade students who already hold a marksheet.
     */
    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    /** Called when the first finalized result is produced against this scale. */
    public function lock(): void
    {
        if (! $this->isLocked()) {
            $this->forceFill(['locked_at' => now()])->save();
        }
    }

    /**
     * Editing a locked scale is not an error to be reported in the UI — it is
     * prevented at the model. The supported path is a NEW VERSION, which leaves
     * every previously issued result reproducible.
     */
    public function newVersion(array $overrides = []): self
    {
        $copy = static::create(array_merge([
            'name'            => $this->name,
            'description'     => $this->description,
            'methodology'     => $this->methodology,
            'is_default'      => false,
            'created_by'      => Auth::id(),
            'version'         => $this->version + 1,
            'status'          => self::STATUS_DRAFT,
            'parent_scale_id' => $this->id,
        ], $overrides));

        // Carry the bands over so the new version starts from the old one.
        foreach ($this->bands as $band) {
            $attrs = collect($band->getAttributes())
                ->except(['id', 'grade_scale_id', 'created_at', 'updated_at'])
                ->all();
            $attrs['grade_scale_id'] = $copy->id;
            MarksGradeModel::create($attrs);
        }

        return $copy;
    }

    /** Version chain helpers. */
    public function parentScale(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_scale_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_scale_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    protected static function booted(): void
    {
        // Hard guard: a locked scale may only ever change its status, default
        // flag or lock timestamp — never anything that alters how it grades.
        static::updating(function (self $scale) {
            if (! $scale->getOriginal('locked_at')) {
                return;
            }

            $mutable = ['status', 'is_default', 'locked_at', 'updated_at'];
            $changed = array_diff(array_keys($scale->getDirty()), $mutable);

            if ($changed !== []) {
                throw new \RuntimeException(
                    'This grading system has already produced finalized results and cannot be '
                    .'edited (changed: '.implode(', ', $changed).'). Create a new version instead.'
                );
            }
        });
    }
}
