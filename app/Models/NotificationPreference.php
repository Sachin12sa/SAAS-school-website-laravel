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

    /**
     * The delivery channels, keyed by the column they map to.
     * The view renders only the channels returned by visibleChannelsFor().
     */
    public const CHANNELS = [
        'database_enabled' => ['label' => 'App',    'icon' => 'bi-bell-fill',       'title' => 'In-app bell notifications'],
        'push_enabled'     => ['label' => 'Push',   'icon' => 'bi-phone-fill',      'title' => 'Mobile & browser push'],
        'mail_enabled'     => ['label' => 'Mail',   'icon' => 'bi-envelope-fill',   'title' => 'Email'],
        'sms_enabled'      => ['label' => 'SMS',    'icon' => 'bi-chat-dots-fill',  'title' => 'SMS text message'],
        'digest_enabled'   => ['label' => 'Digest', 'icon' => 'bi-collection-fill', 'title' => 'Daily digest summary'],
    ];

    /**
     * Which channels a given user_type may manage.
     *
     * Admins and staff (1, 2) get the full matrix (App / Push / Mail / SMS / Digest).
     * Everyone else gets a simple App + Push + Mail set — SMS costs the school money and
     * Digest is an admin-facing roll-up, so those are not exposed to students/parents.
     */
    public static function visibleChannelsFor(int $userType): array
    {
        if (in_array($userType, [1, 2], true)) {
            return array_keys(self::CHANNELS);
        }

        return ['database_enabled', 'push_enabled', 'mail_enabled'];
    }

    /**
     * Which notification categories are relevant to a given user_type.
     * Keeps each role's preferences panel scoped to alerts they can actually receive.
     */
    public static function visibleCategoriesFor(int $userType): array
    {
        $keys = match ($userType) {
            1, 2    => array_keys(self::CATEGORIES),                                                      // admin / staff: everything
            3       => ['general', 'attendance', 'homework', 'assignment', 'exam', 'fee', 'notice', 'emergency'], // student
            4       => ['general', 'attendance', 'exam', 'fee', 'notice', 'emergency'],                   // parent
            5       => ['general', 'fee', 'notice', 'emergency'],                                         // accountant
            6       => ['general', 'notice', 'emergency'],                                                // librarian
            default => ['general', 'notice', 'emergency'],
        };

        return array_intersect_key(self::CATEGORIES, array_flip($keys));
    }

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
