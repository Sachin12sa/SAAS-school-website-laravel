<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EnforceAdminRoutePermissions
{
    private const SHARED_ROUTE_PATTERNS = [
        'admin.account',
        'admin.account.update',
        'admin.password',
        'admin.password.update',
        'admin.chat.*',
        'admin.notifications.*',
        'admin.push.*',
        // Students & parents can view their own attendance portal
        'admin.attendance.student-portal',
        'admin.attendance.calendar-data',
        'admin.attendance.he-subject-summary',
    ];

    private const ADMIN_ONLY_PATHS = [
        'admin/support-access*',
        'admin/admins*',
        'admin/onboarding*',
        // Mass-imports users/books/classes across modules — admin only
        'admin/import-hub*',
    ];

    private const PERMISSION_PATHS = [
        'admin/dashboard' => ['*assigned'],
        'admin/actions*' => ['*assigned'],
        'admin/global-search' => ['*assigned'],

        'admin/students/create' => ['student_add_update'],
        'admin/students/*/edit' => ['student_add_update'],
        'admin/students/*/identity/*' => ['student_detail_qr', 'student_profile_detail'],
        'admin/students/login-deactivate*' => ['student_reset_password', 'student_password_view'],
        'admin/students/services*' => ['student_add_update', 'student_profile_detail'],
        'admin/students*' => [
            'student_profile_detail',
            'students_records',
            'student_record_report',
            'student_add_update',
            'student_delete',
            'student_password_view',
            'student_reset_password',
        ],
        'admin/parents*' => ['assign_siblings', 'student_add_update', 'student_profile_detail'],
        'admin/teachers*' => ['staff_assigned', 'all_staffs', 'staff_view_only', 'create_user'],
        'admin/employees/permissions*' => ['create_user'],
        'admin/employees/department*' => ['create_user'],
        'admin/employees/designation*' => ['create_user'],
        'admin/employees/login-deactivate*' => ['staff_password_view', 'create_user'],
        'admin/employees*' => ['staff_assigned', 'all_staffs', 'staff_view_only', 'create_user'],

        // People-directory bulk remarks (students + staff)
        'admin/people/remarks*' => ['merit', 'student_record_report', 'staff_view_only'],

        'admin/admission*' => ['admission_request', 'student_pre_registration', 'student_add_update'],
        'admin/classes*' => ['class_manage'],
        'admin/sections*' => ['section'],
        'admin/subjects*' => ['subjects', 'subject_manage'],
        'admin/assign_subject*' => ['assign_subject_manage', 'subjects'],
        'admin/assign_class_teacher*' => ['class_manage', 'routine'],
        'admin/class_timetable*' => ['routine'],
        'admin/class_timetables*' => ['routine'],
        'admin/academic-sessions*' => ['setup_configuration', 'class_manage'],
        'admin/academic*' => ['class_evaluation', 'routine', 'class_manage'],
        'admin/smart-timetable/substitutions*' => ['schedule_substitution', 'smart_timetable', 'routine'],
        'admin/smart-timetable/exchanges*' => ['schedule_exchange', 'smart_timetable', 'routine'],
        'admin/smart-timetable/workload*' => ['teacher_workload', 'smart_timetable', 'routine'],
        'admin/smart-timetable*' => ['smart_timetable', 'routine'],
        'admin/higher-ed*' => ['class_manage', 'subjects', 'routine'],

        'admin/attendance*' => ['daily_attendance', 'manual_attendance', 'attendance_summary', 'group_attendance'],
        'admin/homework*' => ['homework'],
        'admin/tasks*' => ['homework', 'assignment_notes'],
        'admin/assignments*' => ['assignment_notes', 'homework'],
        'admin/assignments-report*' => ['assignment_notes', 'homework'],
        'admin/examination*' => ['exams', 'result', 'cms_marks', 'general_evaluation'],
        // CAS (निरन्तर मूल्याङ्कन) — same permission family as exams
        'admin/cas*' => ['exams', 'result', 'cms_marks', 'general_evaluation'],
        // Assessment Engine V2 — same permission family. Per-action rights
        // (calculate/verify/approve/publish/correct) are enforced separately by
        // AssessmentPolicy; this map only decides who reaches the section.
        // The engine's own keys FIRST, with the legacy ones kept alongside so
        // staff carrying only those do not lose the module the day this ships.
        // The middleware only decides who may open the module at all — which
        // decision they may then take is AssessmentPolicy's job, per action.
        'admin/assessment*' => [
            'assessment_view', 'assessment_marks', 'assessment_schedule',
            'assessment_verify', 'assessment_publish', 'assessment_correct',
            'assessment_evaluation', 'assessment_setup',
            'exams', 'result', 'cms_marks', 'general_evaluation',
        ],
        'admin/report-card*' => ['result', 'cms_detail'],
        'admin/report-remarks*' => ['specific_remarks_result', 'selection_remarks_result', 'result'],

        'admin/fee_type*' => ['finance_workspace', 'fee_type_manage'],
        'admin/fee_group*' => ['finance_workspace', 'fee_group_manage'],
        'admin/fee*' => ['finance_workspace', 'fee_collection', 'fee_report'],
        'admin/finance*' => ['finance_workspace'],
        'admin/finance-report*' => ['finance_workspace', 'fee_report'],
        'admin/office-accounting*' => ['office_accounting', 'finance_workspace'],
        'admin/payroll*' => ['payroll', 'finance_workspace'],
        'admin/staff-payslips*' => ['payroll', 'finance_workspace'],
        'admin/staff/loans*' => ['payroll', 'finance_workspace'],
        'admin/staff/contracts/availability*' => ['staff_availability', 'staff_contracts', 'payroll'],
        'admin/staff/contracts/duty*' => ['staff_duties', 'staff_contracts', 'payroll'],
        'admin/staff/contracts*' => ['staff_contracts', 'payroll'],

        'admin/library/book*' => ['library', 'library_manage'],
        'admin/library/issue*' => ['library', 'library_issue_manage'],
        'admin/library/fine*' => ['library', 'library_issue_manage', 'finance_workspace'],
        'admin/library*' => ['library'],

        'admin/reception*' => ['reception'],
        'admin/communicate/notice_board*' => ['notice_board'],
        'admin/communicate/send_email*' => ['notification'],
        'admin/communicate/send-sms*' => ['send_sms'],
        'admin/communicate/sms*' => ['send_sms'],

        'admin/certificate*' => ['certificate_print'],
        'admin/id_card*' => ['card_print', 'students_id_card_builder', 'staff_id_card_builder'],
        'admin/form-builder*' => ['table_builder'],
        'admin/timetable-patterns*' => ['smart_timetable', 'routine'],
        'admin/workflows*' => ['table_builder'],
        'admin/builders*' => ['table_builder', 'smart_timetable'],

        'admin/calendar*' => ['calendar'],
        'admin/settings*' => ['setup_configuration', 'setup_color', 'setup_about', 'setup_bank_detail', 'setup_home'],
        'admin/user-login-logs*' => ['setup_configuration', 'create_user'],
        'admin/reports/student-records*' => ['student_record_report', 'students_records'],
        'admin/reports/inventory-stock*' => ['inventory'],
        'admin/reports/hostel-occupancy*' => ['hostel'],
        'admin/reports/transport-finance*' => ['transport_finance', 'transport', 'finance_workspace'],
        'admin/reports*' => ['daily_report', 'analytics', 'student_record_report', 'fee_report', 'finance_workspace'],

        'admin/live-classes*' => ['online_class'],
        'admin/inventory*' => ['inventory'],
        'admin/hostel/finance*' => ['hostel_finance', 'finance_workspace'],
        'admin/hostel/violations/*/collect' => ['finance_workspace'],
        'admin/hostel/violations*' => ['hostel_violations', 'hostel'],
        'admin/hostel/gate-passes*' => ['hostel_gate_passes', 'hostel'],
        'admin/hostel/attendance*' => ['hostel_attendance', 'hostel'],
        'admin/hostel/allotments*' => ['hostel_allotments', 'hostel'],
        'admin/hostel/rooms*' => ['hostel_rooms', 'hostel'],
        'admin/hostel/rules*' => ['hostel_rules', 'hostel'],
        'admin/hostel/maintenance*' => ['hostel_maintenance', 'hostel'],
        'admin/hostel*' => ['hostel'],
        'admin/transport/finance*' => ['transport_finance', 'finance_workspace'],
        'admin/transport/allotments*' => ['transport_allotments', 'transport'],
        'admin/transport/attendance*' => ['transport_attendance', 'transport'],
        'admin/transport/routes*' => ['transport_routes', 'transport'],
        'admin/transport/buses*' => ['transport_buses', 'transport'],
        'admin/transport/maintenance/approvals' => ['finance_workspace'],
        'admin/transport/maintenance/*/approve' => ['finance_workspace'],
        'admin/transport/maintenance/*/reject' => ['finance_workspace'],
        'admin/transport/maintenance*' => ['transport_maintenance', 'transport'],
        'admin/transport*' => ['transport'],
        'admin/frontend*' => ['website'],
        'admin/health*' => ['health'],
        'admin/ai*' => ['*assigned'],
    ];

    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('tenant.login');
        }

        if ((int) $user->user_type === 1) {
            return $next($request);
        }

        $routeName = (string) optional($request->route())->getName();

        if ($this->routeNameMatches($routeName, self::SHARED_ROUTE_PATTERNS)) {
            return $next($request);
        }

        if (in_array((int) $user->user_type, [3, 4], true)) {
            return $this->deny($request);
        }

        foreach (self::ADMIN_ONLY_PATHS as $path) {
            if ($request->is($path)) {
                return $this->deny($request);
            }
        }

        foreach (self::PERMISSION_PATHS as $path => $permissions) {
            if (! $request->is($path)) {
                continue;
            }

            if (in_array('*assigned', $permissions, true) && count($user->effectivePermissions()) > 0) {
                return $next($request);
            }

            if ($user->canAccessAny(array_values(array_filter($permissions, fn ($permission) => $permission !== '*assigned')))) {
                return $next($request);
            }

            return $this->deny($request);
        }

        return $this->deny($request);
    }

    private function routeNameMatches(string $routeName, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }

        return false;
    }

    private function deny(Request $request): mixed
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => 'Forbidden - insufficient permissions.'], 403);
        }

        return response()->view('tenant.sms.errors.access-denied', [
            'message' => 'You do not have permission to access this section.',
        ], 403);
    }
}
