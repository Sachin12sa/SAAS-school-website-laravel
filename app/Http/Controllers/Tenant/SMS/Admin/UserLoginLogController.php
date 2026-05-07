<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserLoginLog;
use Illuminate\Http\Request;

class UserLoginLogController extends Controller
{
    /** Role tab definitions (key → display label). */
    private const ROLES = [
        'all'        => 'All Users',
        'admin'      => 'Admin',
        'staff'      => 'Staff',
        'student'    => 'Student',
        'parent'     => 'Parent',
        'accountant' => 'Accountant',
        'librarian'  => 'Librarian',
    ];

    /** Access-channel filter definitions. */
    private const CHANNELS = [
        'all'        => 'All Channels',
        'website'    => 'Website',
        'mobile_web' => 'Mobile Web',
        'mobile_app' => 'Mobile App',
    ];

    /** role key → user_type integer */
    private const TYPE_MAP = [
        'admin'      => 1,
        'staff'      => 2,
        'student'    => 3,
        'parent'     => 4,
        'accountant' => 5,
        'librarian'  => 6,
    ];

    public function index(Request $request)
    {
        $activeRole    = in_array($request->input('role'), array_keys(self::ROLES))
            ? $request->input('role', 'all')
            : 'all';

        $activeChannel = in_array($request->input('channel'), array_keys(self::CHANNELS))
            ? $request->input('channel', 'all')
            : 'all';

        $search   = $request->input('search');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        $query = UserLoginLog::query()->orderByDesc('login_at');

        // ── Role filter ────────────────────────────────────────────────────────
        if ($activeRole !== 'all' && isset(self::TYPE_MAP[$activeRole])) {
            $query->where('user_type', self::TYPE_MAP[$activeRole]);
        }

        // ── Channel filter ─────────────────────────────────────────────────────
        if ($activeChannel !== 'all') {
            $query->where(function ($q) use ($activeChannel) {
                match ($activeChannel) {
                    'mobile_app' => $q->where(function ($q) {
                        $q->where('browser', 'like', 'Mobile App%')
                          ->orWhere('user_agent', 'like', '%vidyasetu-app%')
                          ->orWhere('user_agent', 'like', '%school-app%');
                    }),
                    'mobile_web' => $q->where(function ($q) {
                        $q->where('browser', 'not like', 'Mobile App%')
                          ->where(function ($q) {
                              $q->where('user_agent', 'like', '%mobile%')
                                ->orWhere('user_agent', 'like', '%android%')
                                ->orWhere('user_agent', 'like', '%iphone%');
                          });
                    }),
                    'website' => $q->where('browser', 'not like', 'Mobile App%')
                                   ->where('user_agent', 'not like', '%mobile%')
                                   ->where('user_agent', 'not like', '%android%')
                                   ->where('user_agent', 'not like', '%iphone%'),
                    default => null,
                };
            });
        }

        // ── Search ─────────────────────────────────────────────────────────────
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('user_name',   'like', "%{$search}%")
                  ->orWhere('email',      'like', "%{$search}%")
                  ->orWhere('username',   'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('browser',    'like', "%{$search}%")
                  ->orWhere('platform',   'like', "%{$search}%");
            });
        }

        // ── Date range ─────────────────────────────────────────────────────────
        if ($dateFrom) {
            $query->whereDate('login_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('login_at', '<=', $dateTo);
        }

        $logs = $query->paginate(30)->withQueryString();

        // ── Counts per role tab ────────────────────────────────────────────────
        $counts = ['all' => UserLoginLog::count()];
        foreach (self::TYPE_MAP as $key => $type) {
            $counts[$key] = UserLoginLog::where('user_type', $type)->count();
        }

        // ── Counts per channel ─────────────────────────────────────────────────
        $allLogs = UserLoginLog::all();
        $channelCounts = [
            'all'        => $allLogs->count(),
            'website'    => $allLogs->filter(fn ($l) => $l->access_channel === 'Website')->count(),
            'mobile_web' => $allLogs->filter(fn ($l) => $l->access_channel === 'Mobile Web')->count(),
            'mobile_app' => $allLogs->filter(fn ($l) => $l->access_channel === 'Mobile App')->count(),
        ];

        return view('tenant.sms.admin.settings.login_logs', [
            'logs'          => $logs,
            'roles'         => self::ROLES,
            'channels'      => self::CHANNELS,
            'activeRole'    => $activeRole,
            'activeChannel' => $activeChannel,
            'counts'        => $counts,
            'channelCounts' => $channelCounts,
        ]);
    }

    public function clear(Request $request)
    {
        $role = $request->input('role', 'all');

        if ($role !== 'all' && isset(self::TYPE_MAP[$role])) {
            UserLoginLog::where('user_type', self::TYPE_MAP[$role])->delete();
        } else {
            UserLoginLog::query()->delete();
        }

        return back()->with('success', 'Login log cleared successfully.');
    }
}
