<?php

namespace App\Support;

/**
 * StaffRoleCatalog — the canonical list of built-in staff roles.
 *
 * These are the standard roles every school gets out of the box
 * (Principal, Vice-Principal, Teacher, Librarian, Accountant, …). Each role
 * has a stable `code` (matching the users.staff_role column that drives the
 * mobile-app dashboard), a display name, a default permission set, and a
 * `mobile` flag (whether the role gets mobile-app access by default).
 *
 * This is the single source of truth for role → default permissions. The
 * Designation model seeds these per tenant, and DesignationPermissionSeeder
 * reads its permission sets from here so the two never drift.
 */
class StaffRoleCatalog
{
    /**
     * Built-in roles, in display order.
     * code => [name, description, mobile, permissions]
     */
    public static function roles(): array
    {
        $append = fn (array $perms, bool $mobile) => $mobile
            ? array_values(array_unique([...$perms, 'mobile_app_login']))
            : array_values($perms);

        return [
            'principal' => [
                'name'        => 'Principal',
                'description' => 'Full school oversight — students, staff, academics, exams and reports.',
                'mobile'      => true,
                'permissions' => $append(self::PRINCIPAL_PERMS, true),
            ],
            'vice_principal' => [
                'name'        => 'Vice Principal',
                'description' => 'Day-to-day academic operations — no HR, fee config or system setup.',
                'mobile'      => true,
                'permissions' => $append(self::VICE_PRINCIPAL_PERMS, true),
            ],
            'teacher' => [
                'name'        => 'Teacher',
                'description' => 'Classroom-focused — attendance, homework, marks, lesson plans and routine.',
                'mobile'      => true,
                'permissions' => $append(self::TEACHER_PERMS, true),
            ],
            'accountant' => [
                'name'        => 'Accountant',
                'description' => 'Finance-focused — fee collection, reports and fee configuration.',
                'mobile'      => true,
                'permissions' => $append(self::ACCOUNTANT_PERMS, true),
            ],
            'librarian' => [
                'name'        => 'Librarian',
                'description' => 'Library-focused — books, issue/return and fines.',
                'mobile'      => true,
                'permissions' => $append(self::LIBRARIAN_PERMS, true),
            ],
            'receptionist' => [
                'name'        => 'Receptionist',
                'description' => 'Front desk — reception, visitor records, enquiries and notices.',
                'mobile'      => true,
                'permissions' => $append(self::RECEPTIONIST_PERMS, true),
            ],
            'cooking_staff' => [
                'name'        => 'Cooking Staff',
                'description' => 'Canteen / kitchen — lunch attendance and personal self-service.',
                'mobile'      => true,
                'permissions' => $append(self::SUPPORT_STAFF_PERMS, true),
            ],
            'other_staff' => [
                'name'        => 'Other Staff',
                'description' => 'General support staff — calendar, downloads and personal self-service.',
                'mobile'      => true,
                'permissions' => $append(self::SUPPORT_STAFF_PERMS, true),
            ],
        ];
    }

    /** All built-in role codes. */
    public static function codes(): array
    {
        return array_keys(self::roles());
    }

    /** A single role definition, or null. */
    public static function find(string $code): ?array
    {
        return self::roles()[$code] ?? null;
    }

    /** Display label for a role code. */
    public static function labelFor(string $code): string
    {
        return self::roles()[$code]['name'] ?? 'Staff';
    }

    /** Default permission keys for a role code (empty if unknown). */
    public static function permissionsFor(string $code): array
    {
        return self::roles()[$code]['permissions'] ?? [];
    }

    /** Whether a role code gets mobile-app access by default. */
    public static function hasMobile(string $code): bool
    {
        return (bool) (self::roles()[$code]['mobile'] ?? false);
    }

    /**
     * Resolve a free-text designation name to a built-in role code.
     * Mirrors User/UserResource::inferStaffRole() so web and mobile agree.
     * Returns null when the name isn't a recognised built-in role.
     */
    public static function codeForName(?string $name): ?string
    {
        $name = strtolower(trim((string) $name));
        if ($name === '') {
            return null;
        }

        if (str_contains($name, 'vice') && (str_contains($name, 'principal') || str_contains($name, 'principle'))) {
            return 'vice_principal';
        }
        if (str_contains($name, 'principal') || str_contains($name, 'principle')) {
            return 'principal';
        }
        if (str_contains($name, 'librarian') || str_contains($name, 'library')) {
            return 'librarian';
        }
        if (str_contains($name, 'accountant') || str_contains($name, 'account')) {
            return 'accountant';
        }
        if (str_contains($name, 'receptionist') || str_contains($name, 'reception')) {
            return 'receptionist';
        }
        if (str_contains($name, 'cook') || str_contains($name, 'canteen') || str_contains($name, 'kitchen')) {
            return 'cooking_staff';
        }
        if (str_contains($name, 'teacher') || str_contains($name, 'instructor') || str_contains($name, 'lecturer')) {
            return 'teacher';
        }

        return null;
    }

    /** True when a designation name corresponds to a built-in role. */
    public static function isBuiltInName(?string $name): bool
    {
        return self::codeForName($name) !== null;
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  Default permission sets per role (single source of truth).
    //  `mobile_app_login` is appended automatically for mobile roles in roles().
    // ═══════════════════════════════════════════════════════════════════════

    /** Principal — everything except system setup. */
    private const PRINCIPAL_PERMS = [
        'create_survey', 'view_survey_responses',
        'student_add_update', 'student_detail_qr', 'student_profile_update_verification',
        'student_enrollment_report', 'student_download_image', 'student_group',
        'students_previous_record', 'students_records', 'student_pickup_information',
        'assign_siblings', 'student_reset_password', 'student_profile_detail',
        'student_record_category', 'admission_payment', 'optional_subject_enrollment',
        'left_pass_out_students', 'student_password_view', 'student_record_report', 'table_builder',
        'staff_assigned', 'all_staffs', 'staff_contracts', 'staff_availability', 'staff_duties',
        'online_class', 'create_user', 'staff_view_only',
        'supervise', 'admission_data_edit', 'monitor_supervisor', 'student_pre_registration',
        'reception',
        'result', 'cms_marks', 'selection_remarks_result', 'import_result', 'cms_detail',
        'merit', 'nrc', 'manual_attendance', 'selective_exam_result', 'remarks_attendance',
        'specific_remarks_result', 'exam_ledger',
        'daily_report', 'assignment_analytics', 'trs', 'e_payment_transactions',
        'daily_report_feedback', 'analytics',
        'library',
        'course_plan', 'lesson_plan',
        'gallery', 'downloads', 'events', 'visitors_record', 'calendar', 'blog', 'videos',
        'create_group',
        'exam_details', 'marks_bulk_delete', 'add_edit_objectives', 'ge_import_result',
        'add_edit_marks', 'ledger',
        'exams', 'e_classroom_exam_detail', 'grading_system_builder', 'general_evaluation',
        'chapter', 'selective_exam_setup', 'student_exam_details_room_allocation',
        'e_classroom', 'exam_updated_logs',
        'card_print', 'students_id_card_builder', 'certificate_print',
        'document_upload', 'staff_id_card_builder',
        'notification', 'fee_notification', 'notification_to_students',
        'send_sms', 'complaint_feedback', 'view_sms',
        'lunch_attendance',
        'transport', 'transport_buses', 'transport_routes', 'transport_allotments', 'transport_attendance', 'transport_finance',
        'hostel', 'hostel_rooms', 'hostel_allotments', 'hostel_attendance', 'hostel_rules', 'hostel_gate_passes', 'hostel_violations', 'hostel_finance',
        'absent_note', 'group_attendance', 'daily_attendance',
        'absent_note_view_only', 'staff_absent_note', 'attendance_summary',
        'homework', 'assignment_notes',
        'routine', 'smart_timetable', 'timetable_conflict_manage', 'schedule_substitution',
        'schedule_exchange', 'teacher_workload', 'admission_request', 'section', 'subjects', 'class_evaluation',
        'fee_collection', 'fee_report', 'fee_discount', 'fee_fine', 'fee_carry_forward',
    ];

    /** Vice-Principal — operational access, no HR/setup/fee config. */
    private const VICE_PRINCIPAL_PERMS = [
        'student_add_update', 'student_detail_qr', 'students_records', 'student_profile_detail',
        'student_group', 'student_enrollment_report', 'student_download_image',
        'students_previous_record', 'student_pickup_information', 'assign_siblings',
        'student_reset_password', 'student_record_category', 'admission_payment',
        'optional_subject_enrollment', 'left_pass_out_students', 'student_record_report',
        'staff_assigned', 'all_staffs', 'staff_view_only', 'supervise', 'admission_data_edit',
        'student_pre_registration',
        'reception',
        'result', 'cms_marks', 'selection_remarks_result', 'merit', 'nrc',
        'manual_attendance', 'selective_exam_result', 'remarks_attendance',
        'specific_remarks_result', 'exam_ledger',
        'daily_report', 'assignment_analytics', 'daily_report_feedback', 'analytics',
        'library',
        'course_plan', 'lesson_plan',
        'gallery', 'downloads', 'events', 'visitors_record', 'calendar', 'blog', 'videos',
        'exam_details', 'add_edit_objectives', 'add_edit_marks', 'ledger',
        'exams', 'e_classroom_exam_detail', 'general_evaluation', 'chapter',
        'student_exam_details_room_allocation', 'e_classroom',
        'card_print', 'students_id_card_builder', 'certificate_print', 'document_upload',
        'notification', 'notification_to_students', 'complaint_feedback', 'view_sms',
        'absent_note', 'group_attendance', 'daily_attendance',
        'absent_note_view_only', 'staff_absent_note', 'attendance_summary',
        'homework', 'assignment_notes',
        'routine', 'smart_timetable', 'timetable_conflict_manage', 'teacher_workload',
        'admission_request', 'section', 'subjects', 'class_evaluation',
        'fee_report',
    ];

    /** Teacher — classroom-focused. */
    private const TEACHER_PERMS = [
        'student_detail_qr', 'students_records', 'student_profile_detail',
        'student_group', 'student_pickup_information', 'student_enrollment_report',
        'staff_assigned', 'staff_view_only',
        'result', 'manual_attendance', 'exam_ledger',
        'daily_report', 'daily_report_feedback',
        'course_plan', 'lesson_plan',
        'downloads', 'events', 'calendar',
        'exam_details', 'add_edit_marks', 'ledger',
        'exams', 'e_classroom_exam_detail', 'general_evaluation',
        'chapter', 'e_classroom',
        'notification', 'notification_to_students', 'complaint_feedback',
        'absent_note', 'daily_attendance', 'absent_note_view_only', 'attendance_summary',
        'homework', 'assignment_notes',
        'routine', 'schedule_exchange', 'subjects', 'class_evaluation', 'admission_request',
    ];

    /** Accountant — finance-focused. */
    private const ACCOUNTANT_PERMS = [
        'students_records', 'student_profile_detail', 'student_detail_qr',
        'daily_report', 'e_payment_transactions', 'analytics',
        'fee_notification', 'notification_to_students',
        'card_print', 'certificate_print',
        'fee_collection', 'fee_report', 'fee_type_manage', 'fee_group_manage',
        'fee_discount', 'fee_fine', 'fee_carry_forward',
    ];

    /** Librarian — library-focused. */
    private const LIBRARIAN_PERMS = [
        'students_records', 'student_profile_detail', 'student_detail_qr',
        'staff_view_only',
        'library',
        'daily_report',
        'notification',
        'card_print',
    ];

    /** Receptionist — front desk. */
    private const RECEPTIONIST_PERMS = [
        'reception',
        'students_records', 'student_profile_detail', 'student_detail_qr',
        'student_pickup_information',
        'visitors_record', 'calendar', 'events', 'downloads',
        'admission_request', 'student_pre_registration',
        'notification', 'notification_to_students', 'complaint_feedback',
        'daily_report',
    ];

    /** Cooking / general support staff — minimal, mostly personal self-service. */
    private const SUPPORT_STAFF_PERMS = [
        'lunch_attendance',
        'calendar', 'downloads', 'events',
    ];
}
