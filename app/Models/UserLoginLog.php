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

    public static function record(User $user, Request $request): void
    {
        $agent = (string) $request->userAgent();

        static::create([
            'tenant_id' => function_exists('tenant') ? tenant('id') : $user->tenant_id,
            'user_id' => $user->id,
            'user_type' => $user->user_type,
            'role_label' => static::roleLabel((int) $user->user_type),
            'user_name' => trim($user->name . ' ' . ($user->last_name ?? '')),
            'email' => $user->email,
            'username' => $user->username,
            'ip_address' => $request->ip(),
            'browser' => static::browserName($agent),
            'platform' => static::platformName($agent),
            'user_agent' => $agent,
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
