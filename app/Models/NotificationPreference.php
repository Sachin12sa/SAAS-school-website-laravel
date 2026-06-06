<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    use HasTenantScope;

    public const CATEGORIES = [
        'general'     => 'General',
        'attendance'  => 'Attendance',
        'homework'    => 'Homework',
        'assignment'  => 'Assignments',
        'exam'        => 'Exams & Results',
        'fee'         => 'Fees',
        'notice'      => 'Notices',
        'emergency'   => 'Emergency',
        'ai_briefing' => 'AI Morning Briefing',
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
            // AI briefing: in-app + push on (it's a daily digest for admins)
            'ai_briefing' => [
                'database_enabled' => true,
                'mail_enabled'     => false,
                'sms_enabled'      => false,
                'push_enabled'     => true,
                'digest_enabled'   => false,
            ],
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
            // Notices: push on — parents check their phones more than the portal
            'notice' => [
                'database_enabled' => true,
                'mail_enabled'     => false,
                'sms_enabled'      => false,
                'push_enabled'     => true,   // mobile parents & students should get notice pushes
                'digest_enabled'   => true,
            ],
            // Low-urgency: digest + in-app only (no push for these)
            'homework', 'assignment' => [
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
     *
     * Channels:
     *  - 'database'                         → in-app bell notifications
     *  - 'mail'                             → email (production only)
     *  - \App\Channels\SmsChannel::class    → SMS via Sparrow/Aakash
     *  - 'fcm'                              → Firebase mobile push (FcmChannel)
     *  - \App\Channels\WebPushChannel::class → browser push (VAPID)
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

        if ($this->sms_enabled && config('services.sms.driver') !== 'log') {
            $channels[] = \App\Channels\SmsChannel::class;
        }

        if ($this->push_enabled) {
            // Mobile push via Firebase
            $channels[] = 'fcm';
            // Browser push via VAPID (only when VAPID keys are configured)
            if (config('services.webpush.public_key')) {
                $channels[] = \App\Channels\WebPushChannel::class;
            }
        }

        return $channels ?: ['database'];
    }
}
