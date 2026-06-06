<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\FeeModel;
use App\Models\FinanceApprovalRequest;
use App\Models\PayrollAdjustment;
use App\Models\ReceptionComplaint;
use App\Models\StaffLeaveApplication;
use Illuminate\Support\Facades\Route;

class ActionCenterController extends Controller
{
    public function index()
    {
        $tenant = tenant();
        $user = auth()->user();

        $queues = collect([
            [
                'group' => 'Approvals',
                'title' => 'Finance approvals',
                'description' => 'Purchases, advances, awards, loans, and fine waivers waiting for finance review.',
                'icon' => 'bi-shield-check',
                'route' => 'admin.finance.approvals.index',
                'feature_keys' => ['fee_management', 'office_accounting', 'human_resource'],
                'permissions' => ['finance_workspace'],
                'count' => FinanceApprovalRequest::pending()->count(),
                'tone' => 'green',
            ],
            [
                'group' => 'Approvals',
                'title' => 'Payroll adjustments',
                'description' => 'Pending payroll additions and deductions before they enter payslips.',
                'icon' => 'bi-plus-slash-minus',
                'route' => 'admin.payroll.adjustments.index',
                'feature_keys' => ['human_resource'],
                'permissions' => ['finance_workspace'],
                'count' => PayrollAdjustment::pending()->count(),
                'tone' => 'violet',
            ],
            [
                'group' => 'Requests',
                'title' => 'Online admissions',
                'description' => 'Website applications still awaiting first review.',
                'icon' => 'bi-person-plus-fill',
                'route' => 'admin.admission.online',
                'feature_keys' => ['sms'],
                'count' => Admission::pending()->count(),
                'tone' => 'amber',
            ],
            [
                'group' => 'Requests',
                'title' => 'Leave applications',
                'description' => 'Staff leave requests waiting for acceptance or rejection.',
                'icon' => 'bi-calendar2-week-fill',
                'route' => 'admin.payroll.leaves',
                'feature_keys' => ['human_resource'],
                'count' => StaffLeaveApplication::where('status', 'pending')->count(),
                'tone' => 'rose',
            ],
            [
                'group' => 'Exceptions',
                'title' => 'Overdue fees',
                'description' => 'Students with fee payments past the due date — need follow-up or reminder.',
                'icon' => 'bi-exclamation-triangle-fill',
                'route' => 'admin.fee.list',
                'feature_keys' => ['fee_management'],
                'permissions' => ['finance_workspace', 'student_record_report'],
                'count' => (function () {
                    try {
                        return \DB::table('fee_allocations')
                            ->where('tenant_id', tenant('id'))
                            ->where('status', 'unpaid')
                            ->whereDate('due_date', '<', now()->toDateString())
                            ->count();
                    } catch (\Throwable) { return 0; }
                })(),
                'tone' => 'amber',
            ],
            [
                'group' => 'Exceptions',
                'title' => 'Open complaints',
                'description' => 'Reception complaints not yet marked resolved.',
                'icon' => 'bi-chat-left-text-fill',
                'route' => 'admin.reception.complaints',
                'feature_keys' => ['reception'],
                'permissions' => ['reception'],
                'count' => ReceptionComplaint::where('status', '!=', 'resolved')->count(),
                'tone' => 'rose',
            ],
        ])->map(function (array $queue) use ($tenant, $user) {
            $hasFeature = empty($queue['feature_keys']) || ! $tenant || collect($queue['feature_keys'])->contains(fn ($feature) => $tenant->hasFeature($feature));
            $hasPermission = empty($queue['permissions']) || ! $user || $user->canAccessAny($queue['permissions']);
            $routeExists = Route::has($queue['route']);

            return array_merge($queue, [
                'available' => $hasFeature && $hasPermission && $routeExists,
                'url' => $routeExists ? route($queue['route']) : '#',
                'locked_reason' => ! $hasFeature ? 'Not in current plan' : (! $hasPermission ? 'No permission' : 'Unavailable'),
            ]);
        });

        $availableQueues = $queues->where('available', true)->values();
        $lockedQueues = $queues->where('available', false)->values();
        $groups = $availableQueues->groupBy('group');
        $totalOpen = $availableQueues->sum('count');

        $recentFinance = FinanceApprovalRequest::pending()->with('requester')->latest()->limit(5)->get();
        $recentAdmissions = Admission::pending()->latest()->limit(5)->get();
        $recentComplaints = ReceptionComplaint::with(['type', 'assignedUser'])
            ->where('status', '!=', 'resolved')
            ->latest()
            ->limit(5)
            ->get();

        return view('tenant.sms.admin.actions.index', compact(
            'queues',
            'availableQueues',
            'lockedQueues',
            'groups',
            'totalOpen',
            'recentFinance',
            'recentAdmissions',
            'recentComplaints',
        ));
    }
}
