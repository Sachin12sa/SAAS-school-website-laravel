<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class UserLoginLog extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'user_type',
        'role_label',
        'user_name',
        'email',
        'username',
        'ip_address',
        'browser',
        'platform',
        'user_agent',
        'login_at',
    ];

    protected function casts(): array
    {
        return [
            'login_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(User $user, Request $request, array $context = []): void
    {
        $agent = (string) $request->userAgent();
        $source = (string) ($context['source'] ?? 'website');
        $deviceName = trim((string) ($context['device_name'] ?? ''));

        static::create([
            'tenant_id' => function_exists('tenant') ? tenant('id') : $user->tenant_id,
            'user_id' => $user->id,
            'user_type' => $user->user_type,
            'role_label' => static::roleLabel((int) $user->user_type),
            'user_name' => trim($user->name . ' ' . ($user->last_name ?? '')),
            'email' => $user->email,
            'username' => $user->username,
            'ip_address' => $request->ip(),
            'browser' => $source === 'mobile_app'
                ? trim('Mobile App' . ($deviceName ? ' - ' . $deviceName : ''))
                : static::browserName($agent),
            'platform' => $context['platform'] ?? static::platformName($agent),
            'user_agent' => $agent ?: ($source === 'mobile_app' ? 'Mobile App' : ''),
            'login_at' => now(),
        ]);
    }

    public static function roleLabel(int $type): string
    {
        return match ($type) {
            1 => 'Admin',
            2 => 'Staff',
            3 => 'Student',
            4 => 'Parent',
            5 => 'Accountant',
            6 => 'Librarian',
            default => 'User',
        };
    }

    public function getAccessChannelAttribute(): string
    {
        $agent = strtolower((string) $this->user_agent);
        $browser = strtolower((string) $this->browser);

        if (str_contains($browser, 'mobile app') || str_contains($agent, 'vidyasetu-app') || str_contains($agent, 'school-app')) {
            return 'Mobile App';
        }

        if (str_contains($agent, 'wv') || str_contains($agent, 'webview')) {
            return 'App WebView';
        }

        if ($this->isMobileAgent()) {
            return 'Mobile Web';
        }

        return 'Website';
    }

    public function getDeviceTypeAttribute(): string
    {
        $agent = strtolower((string) $this->user_agent);
        $browser = strtolower((string) $this->browser);

        if (str_contains($browser, 'mobile app')) {
            return 'App Device';
        }

        if (str_contains($agent, 'ipad') || str_contains($agent, 'tablet')) {
            return 'Tablet';
        }

        if ($this->isMobileAgent()) {
            return 'Mobile';
        }

        return 'Desktop';
    }

    public function getAccessIconAttribute(): string
    {
        return match ($this->access_channel) {
            'Mobile App' => 'bi-phone-fill',
            'App WebView' => 'bi-window-stack',
            'Mobile Web' => 'bi-phone',
            default => 'bi-globe2',
        };
    }

    private function isMobileAgent(): bool
    {
        $agent = strtolower((string) $this->user_agent);

        return str_contains($agent, 'mobile')
            || str_contains($agent, 'android')
            || str_contains($agent, 'iphone')
            || str_contains($agent, 'ipad');
    }

    private static function browserName(string $agent): string
    {
        $checks = [
            'Edg/' => 'Edge',
            'OPR/' => 'Opera',
            'Chrome/' => 'Chrome',
            'Firefox/' => 'Firefox',
            'Safari/' => 'Safari',
        ];

        foreach ($checks as $needle => $name) {
            if (str_contains($agent, $needle)) {
                preg_match('/' . preg_quote($needle, '/') . '([0-9.]+)/', $agent, $match);
                return trim($name . ' ' . ($match[1] ?? ''));
            }
        }

        return 'Unknown';
    }

    private static function platformName(string $agent): string
    {
        return match (true) {
            str_contains($agent, 'Windows NT 10.0') => 'Windows 10 / 11',
            str_contains($agent, 'Mac OS X') => 'Mac OS X',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Unknown',
        };
    }
}
