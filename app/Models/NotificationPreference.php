<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    use HasTenantScope;

    public const CATEGORIES = [
        'general' => 'General',
        'attendance' => 'Attendance',
        'homework' => 'Homework',
        'assignment' => 'Assignments',
        'exam' => 'Exams & Results',
        'fee' => 'Fees',
        'notice' => 'Notices',
        'emergency' => 'Emergency',
    ];

    protected $fillable = [
        'tenant_id',
        'user_id',
        'category',
        'database_enabled',
        'mail_enabled',
        'sms_enabled',
        'digest_enabled',
    ];

    protected function casts(): array
    {
        return [
            'database_enabled' => 'boolean',
            'mail_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
            'digest_enabled' => 'boolean',
        ];
    }

    public static function defaultsFor(string $category): array
    {
        return match ($category) {
            'attendance', 'emergency' => [
                'database_enabled' => true,
                'mail_enabled' => true,
                'sms_enabled' => false,
                'digest_enabled' => false,
            ],
            'fee', 'exam' => [
                'database_enabled' => true,
                'mail_enabled' => true,
                'sms_enabled' => false,
                'digest_enabled' => false,
            ],
            'homework', 'assignment', 'notice' => [
                'database_enabled' => true,
                'mail_enabled' => false,
                'sms_enabled' => false,
                'digest_enabled' => true,
            ],
            default => [
                'database_enabled' => true,
                'mail_enabled' => false,
                'sms_enabled' => false,
                'digest_enabled' => false,
            ],
        };
    }

    public static function forUser(User $user, string $category): self
    {
        $tenantId = function_exists('tenant') ? tenant('id') : ($user->tenant_id ?? null);

        return static::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'user_id' => $user->id,
                'category' => $category,
            ],
            static::defaultsFor($category)
        );
    }

    public function enabledChannels(): array
    {
        $channels = [];

        if ($this->database_enabled) {
            $channels[] = 'database';
        }

        if ($this->mail_enabled && app()->environment('production')) {
            $channels[] = 'mail';
        }

        return $channels ?: ['database'];
    }
}
