<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserLoginLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserLoginLogController extends Controller
{
    private const ROLE_FILTERS = [
        'all' => null,
        'admin' => [1],
        'staff' => [2, 5, 6],
        'student' => [3],
        'parent' => [4],
    ];

    public function index(Request $request): View
    {
        $activeRole = array_key_exists($request->query('role', 'all'), self::ROLE_FILTERS)
            ? $request->query('role', 'all')
            : 'all';

        $query = UserLoginLog::query()
            ->when(self::ROLE_FILTERS[$activeRole], fn ($q, $types) => $q->whereIn('user_type', $types))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%' . trim((string) $request->query('search')) . '%';
                $q->where(function ($inner) use ($search) {
                    $inner->where('user_name', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhere('username', 'like', $search)
                        ->orWhere('ip_address', 'like', $search)
                        ->orWhere('browser', 'like', $search)
                        ->orWhere('platform', 'like', $search);
                });
            })
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('login_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('login_at', '<=', $request->query('date_to')))
            ->latest('login_at');

        $counts = collect(self::ROLE_FILTERS)->mapWithKeys(function ($types, $role) {
            return [$role => UserLoginLog::query()
                ->when($types, fn ($q) => $q->whereIn('user_type', $types))
                ->count()];
        })->all();

        return view('tenant.sms.admin.settings.login_logs', [
            'header_title' => 'User Login Log',
            'logs' => $query->paginate(25)->withQueryString(),
            'counts' => $counts,
            'activeRole' => $activeRole,
            'roles' => [
                'all' => 'All',
                'admin' => 'Admin',
                'staff' => 'Staff',
                'student' => 'Student',
                'parent' => 'Parent',
            ],
        ]);
    }

    public function clear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['nullable', 'in:all,admin,staff,student,parent'],
        ]);

        $role = $data['role'] ?? 'all';

        UserLoginLog::query()
            ->when(self::ROLE_FILTERS[$role] ?? null, fn ($q, $types) => $q->whereIn('user_type', $types))
            ->delete();

        return back()->with('success', 'User login logs cleared successfully.');
    }
}
