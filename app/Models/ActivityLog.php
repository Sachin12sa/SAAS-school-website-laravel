<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Request;

/**
 * ActivityLog — tracks sensitive operations for data security auditing.
 *
 * Usage (anywhere in a controller):
 *   ActivityLog::record('export', 'students', description: "Exported 142 students as Excel");
 *   ActivityLog::record('print', 'id_card', extra: ['count' => 30, 'template' => 'Default']);
 *   ActivityLog::record('view_sensitive', 'students', description: "Viewed bulk login credentials");
 */
class ActivityLog extends Model
{
    use HasTenantScope;

    public $timestamps = false;    // we manage created_at ourselves as dateTime
    protected $table   = 'activity_logs';

    protected $fillable = [
        'tenant_id', 'user_id', 'user_type', 'role_label', 'user_name',
        'action', 'subject_type', 'subject_id', 'description',
        'ip_address', 'user_agent', 'method', 'url', 'extra', 'created_at',
    ];

    protected $casts = [
        'extra'      => 'array',
        'created_at' => 'datetime',
    ];

    // ── Action constants ──────────────────────────────────────────────────────

    const ACTION_EXPORT         = 'export';
    const ACTION_DOWNLOAD       = 'download';
    const ACTION_PRINT          = 'print';
    const ACTION_VIEW_SENSITIVE = 'view_sensitive';
    const ACTION_BULK_DELETE    = 'bulk_delete';
    const ACTION_IMPORT         = 'import';

    const ACTION_LABELS = [
        'export'         => ['label' => 'Export',         'color' => 'primary'],
        'download'       => ['label' => 'Download',       'color' => 'info'],
        'print'          => ['label' => 'Print',          'color' => 'secondary'],
        'view_sensitive' => ['label' => 'View Sensitive', 'color' => 'warning'],
        'bulk_delete'    => ['label' => 'Bulk Delete',    'color' => 'danger'],
        'import'         => ['label' => 'Import',         'color' => 'success'],
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ── Static Record Helper ──────────────────────────────────────────────────

    /**
     * Record a single activity. Call this from any controller method.
     *
     * @param  string       $action       One of the ACTION_* constants
     * @param  string|null  $subjectType  e.g. 'students', 'employees', 'attendance'
     * @param  int|null     $subjectId    Specific record ID (null for bulk)
     * @param  string|null  $description  Human-readable summary
     * @param  array        $extra        Structured metadata (format, row count, filters)
     */
    public static function record(
        string  $action,
        ?string $subjectType = null,
        ?int    $subjectId   = null,
        ?string $description = null,
        array   $extra       = []
    ): void {
        try {
            $user = auth()->user();

            static::create([
                'tenant_id'    => tenant('id'),
                'user_id'      => $user?->id,
                'user_type'    => $user?->user_type,
                'role_label'   => static::resolveRoleLabel($user),
                'user_name'    => $user ? trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')) : 'System',
                'action'       => $action,
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'description'  => $description,
                'ip_address'   => Request::ip(),
                'user_agent'   => substr(Request::userAgent() ?? '', 0, 500),
                'method'       => Request::method(),
                'url'          => substr(Request::fullUrl(), 0, 500),
                'extra'        => $extra ?: null,
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let audit logging crash the real operation
            \Log::warning('ActivityLog::record failed: ' . $e->getMessage());
        }
    }

    private static function resolveRoleLabel(?User $user): ?string
    {
        if (! $user) return null;
        return match ((int) $user->user_type) {
            1 => 'Admin',
            2 => 'Employee',
            3 => 'Student',
            4 => 'Parent',
            5 => 'Accountant',
            6 => 'Librarian',
            default => 'User',
        };
    }
}
