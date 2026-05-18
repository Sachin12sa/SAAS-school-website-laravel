<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    use HasTenantScope;

    public const CATEGORIES = [
        'general'    => 'General',
        'attendance' => 'Attendance',
        'homework'   => 'Homework',
        'assignment' => 'Assignments',
        'exam'       => 'Exams & Results',
        'fee'        => 'Fees',
        'notice'     => 'Notices',
        'emergency'  => 'Emergency',
    ];

    protected $fillable = [
        'tenant_id',
        'user_id',
        'category',
        'database_enabled',
        'mail_enabled',
        'sms_enabled',
        'push_enabled',
        'digest_enabled',
    ];

    protected function casts(): array
    {
        return [
            'database_enabled' => 'boolean',
            'mail_enabled'     => 'boolean',
            'sms_enabled'      => 'boolean',
            'push_enabled'     => 'boolean',
            'digest_enabled'   => 'boolean',
        ];
    }

    public static function defaultsFor(string $category): array
    {
        return match ($category) {
            // High-urgency: push + email on by default
            'attendance', 'emergency' => [
                'database_enabled' => true,
                'mail_enabled'     => true,
                'sms_enabled'      => false,
                'push_enabled'     => true,   // ← push on for time-sensitive alerts
                'digest_enabled'   => false,
            ],
            // Important but not urgent: email + in-app
            'fee', 'exam' => [
                'database_enabled' => true,
                'mail_enabled'     => true,
                'sms_enabled'      => false,
                'push_enabled'     => true,
                'digest_enabled'   => false,
            ],
            // Low-urgency: digest + in-app only
            'homework', 'assignment', 'notice' => [
                'database_enabled' => true,
                'mail_enabled'     => false,
                'sms_enabled'      => false,
                'push_enabled'     => false,
                'digest_enabled'   => true,
            ],
            default => [
                'database_enabled' => true,
                'mail_enabled'     => false,
                'sms_enabled'      => false,
                'push_enabled'     => false,
                'digest_enabled'   => false,
            ],
        };
    }

    public static function forUser(User $user, string $category): self
    {
        $tenantId = function_exists('tenant') ? tenant('id') : ($user->tenant_id ?? null);

        return static::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'user_id'   => $user->id,
                'category'  => $category,
            ],
            static::defaultsFor($category)
        );
    }

    /**
     * Returns the list of Laravel notification channels that are enabled.
     * The 'fcm' channel is only included when push is enabled AND the user
     * has a registered FCM token (checked in FcmChannel::send()).
     */
    public function enabledChannels(): array
    {
        $channels = [];

        if ($this->database_enabled) {
            $channels[] = 'database';
        }

        if ($this->mail_enabled && app()->environment('production')) {
            $channels[] = 'mail';
        }

        if ($this->push_enabled) {
            $channels[] = 'fcm';
        }

        return $channels ?: ['database'];
    }
}
