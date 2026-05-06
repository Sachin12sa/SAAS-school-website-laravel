<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeGroup extends Model
{
    use HasTenantScope;

    protected $table = 'fee_groups';

    protected $fillable = [
        'tenant_id',
        'academic_session_id',   // ← fees are year-scoped
        'name',
        'description',
        'status',
        'is_delete',
        'created_by',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSessionModel::class, 'academic_session_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeGroupItem::class, 'fee_group_id');
    }

    public function itemsWithType(): HasMany
    {
        return $this->hasMany(FeeGroupItem::class, 'fee_group_id')->with('feeType');
    }

    // ── Static helpers ───────────────────────────────────────────────────────

    /**
     * All fee groups, optionally scoped to an academic session.
     *
     * @param  int|null $academicSessionId  Null = current session (or all if no session set).
     */
    public static function getRecord(?int $academicSessionId = null)
    {
        return self::with('itemsWithType')
            ->where('is_delete', 0)
            ->when($academicSessionId,
                fn ($q) => $q->where('academic_session_id', $academicSessionId))
            ->orderBy('name')
            ->get();
    }

    public static function getActive(?int $academicSessionId = null)
    {
        return self::where('is_delete', 0)
            ->where('status', 1)
            ->when($academicSessionId,
                fn ($q) => $q->where('academic_session_id', $academicSessionId))
            ->orderBy('name')
            ->get();
    }

    public static function getSingle($id)
    {
        return self::with('itemsWithType')->findOrFail($id);
    }

    // ── Academic-year upgrade logic ──────────────────────────────────────────

    /**
     * Clone all fee groups (and their items) from one academic session to another.
     *
     * Usage: FeeGroup::cloneToSession($oldSessionId, $newSessionId);
     *
     * The method is idempotent — it skips groups that already exist in the
     * target session (matched by name) so it is safe to call multiple times.
     *
     * Returns the count of newly cloned groups.
     */
    public static function cloneToSession(int $fromSessionId, int $toSessionId): int
    {
        $tenantId = tenant('id');
        $cloned   = 0;

        $source = self::with('items')
            ->where('academic_session_id', $fromSessionId)
            ->where('is_delete', 0)
            ->get();

        foreach ($source as $group) {
            // Skip if a group with the same name already exists in the target session
            $exists = self::where('academic_session_id', $toSessionId)
                ->where('name', $group->name)
                ->exists();

            if ($exists) {
                continue;
            }

            $newGroup = self::create([
                'tenant_id'           => $tenantId,
                'academic_session_id' => $toSessionId,
                'name'                => $group->name,
                'description'         => $group->description,
                'status'              => $group->status,
                'is_delete'           => 0,
                'created_by'          => $group->created_by,
            ]);

            // Clone each fee-type item, preserving amounts and due-dates
            foreach ($group->items as $item) {
                FeeGroupItem::create([
                    'tenant_id'     => $tenantId,
                    'fee_group_id'  => $newGroup->id,
                    'fee_type_id'   => $item->fee_type_id,
                    'due_date'      => $item->due_date,
                    'amount'        => $item->amount,
                ]);
            }

            $cloned++;
        }

        return $cloned;
    }

    // ── Computed ─────────────────────────────────────────────────────────────

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->itemsWithType->sum('amount') ?? 0);
    }
}
