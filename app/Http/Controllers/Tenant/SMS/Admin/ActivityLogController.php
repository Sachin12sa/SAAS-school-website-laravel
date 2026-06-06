<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $action      = $request->get('action');
        $subjectType = $request->get('subject_type');
        $userId      = $request->get('user_id');
        $dateFrom    = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo      = $request->get('date_to',   now()->toDateString());
        $search      = $request->get('search');

        $query = ActivityLog::query()
            ->when($action,      fn ($q) => $q->where('action', $action))
            ->when($subjectType, fn ($q) => $q->where('subject_type', $subjectType))
            ->when($userId,      fn ($q) => $q->where('user_id', $userId))
            ->when($search,      fn ($q) => $q->where('description', 'like', "%{$search}%")
                                              ->orWhere('user_name',  'like', "%{$search}%"))
            ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->orderByDesc('created_at');

        // Summary counts for tabs
        $summary = DB::table('activity_logs')
            ->where('tenant_id', tenant('id'))
            ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->selectRaw('action, COUNT(*) as cnt')
            ->groupBy('action')
            ->pluck('cnt', 'action');

        // Top users by action count
        $topUsers = DB::table('activity_logs')
            ->where('tenant_id', tenant('id'))
            ->whereBetween('created_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->selectRaw('user_id, user_name, role_label, COUNT(*) as total')
            ->groupBy('user_id', 'user_name', 'role_label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return view('tenant.sms.admin.settings.activity_logs', [
            'logs'        => $query->paginate(25)->withQueryString(),
            'summary'     => $summary,
            'topUsers'    => $topUsers,
            'actionLabels'=> ActivityLog::ACTION_LABELS,
            'action'      => $action,
            'subjectType' => $subjectType,
            'dateFrom'    => $dateFrom,
            'dateTo'      => $dateTo,
            'search'      => $search,
        ]);
    }

    public function clear(Request $request)
    {
        $request->validate(['before_date' => 'required|date|before:today']);

        $deleted = ActivityLog::where('created_at', '<', $request->before_date)->delete();

        return back()->with('success', "Cleared {$deleted} log entries before {$request->before_date}.");
    }
}
