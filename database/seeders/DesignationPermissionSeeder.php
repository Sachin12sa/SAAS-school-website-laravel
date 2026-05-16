<?php

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Seeds sensible default permissions for every Designation in every tenant.
 *
 * Run:  php artisan db:seed --class=DesignationPermissionSeeder
 *
 * Safe to re-run — it overwrites existing permissions for each designation
 * using the role map below. Designations whose names don't match any key
 * in ROLE_MAP are left untouched.
 */
class DesignationPermissionSeeder extends Seeder
{
    // ── Permission sets per designation name (case-insensitive match) ────────
    private const ROLE_MAP = [

        // ── Admin / Principal ─────────────────────────────────────────────────
        'admin' => self::ALL_PERMS,

        'principal' => self::PRINCIPAL_PERMS,
        'principle' => self::PRINCIPAL_PERMS,   // common spelling variant
        'vice-principal' => self::VICE_PRINCIPAL_PERMS,
        'vice-principle' => self::VICE_PRINCIPAL_PERMS,
        'vice principal' => self::VICE_PRINCIPAL_PERMS,

        // ── Teaching staff ────────────────────────────────────────────────────
        'teacher' => self::TEACHER_PERMS,
        'class teacher' => self::TEACHER_PERMS,
        'head teacher' => self::TEACHER_PERMS,

        // ── Finance ───────────────────────────────────────────────────────────
        'accountant' => self::ACCOUNTANT_PERMS,
        'senior accountant' => self::ACCOUNTANT_PERMS,

        // ── Library ───────────────────────────────────────────────────────────
        'librarian' => self::LIBRARIAN_PERMS,
        'head librarian' => self::LIBRARIAN_PERMS,
    ];

    // ── Full access (Admin / School Admin) ────────────────────────────────────
    private const ALL_PERMS = [
        // Survey
        'create_survey', 'view_survey_responses',
        // Student
        'student_add_update', 'student_detail_qr', 'student_profile_update_verification',
        'student_enrollment_report', 'student_download_image', 'student_group',
        'students_previous_record', 'students_records', 'student_pickup_information',
        'assign_siblings', 'student_reset_password', 'student_profile_detail',
        'student_record_category', 'admission_payment', 'optional_subject_enrollment',
        'left_pass_out_students', 'student_password_view', 'student_record_report', 'table_builder',
        // Staff
        'staff_assigned', 'all_staffs', 'staff_contracts', 'staff_availability', 'staff_duties',
        'online_class', 'create_user', 'staff_view_only',
        'supervise', 'admission_data_edit', 'monitor_supervisor', 'student_pre_registration',
        // Reception
        'reception',
        // Setup
        'setup_color', 'setup_configuration', 'setup_about', 'setup_bank_detail',
        'setup_home', 'splash_screen',
        // Result
        'result', 'cms_marks', 'selection_remarks_result', 'import_result', 'cms_detail',
        'merit', 'nrc', 'manual_attendance', 'selective_exam_result', 'remarks_attendance',
        'specific_remarks_result', 'exam_ledger',
        // Report
        'daily_report', 'assignment_analytics', 'trs', 'e_payment_transactions',
        'daily_report_feedback', 'analytics',
        // Library
        'library',
        // Lesson Plan
        'course_plan', 'lesson_plan',
        // Information
        'gallery', 'downloads', 'events', 'visitors_record', 'calendar', 'blog', 'videos',
        // Group
        'create_group',
        // General Evaluation and IC
        'exam_details', 'marks_bulk_delete', 'add_edit_objectives', 'ge_import_result',
        'add_edit_marks', 'ledger',
        // Exam
        'exams', 'e_classroom_exam_detail', 'grading_system_builder', 'general_evaluation',
        'chapter', 'selective_exam_setup', 'student_exam_details_room_allocation',
        'e_classroom', 'exam_updated_logs',
        // Document
        'card_print', 'students_id_card_builder', 'certificate_print',
        'document_upload', 'staff_id_card_builder',
        // Communication
        'notification', 'fee_notification', 'notification_to_students',
        'send_sms', 'complaint_feedback', 'view_sms',
        // Canteen
        'lunch_attendance',
        // Transport — full access
        'transport', 'transport_buses', 'transport_routes', 'transport_allotments', 'transport_attendance', 'transport_finance',
        // Hostel — full access
        'hostel', 'hostel_rooms', 'hostel_allotments', 'hostel_attendance', 'hostel_rules', 'hostel_gate_passes', 'hostel_violations', 'hostel_finance',
        // Attendance
        'absent_note', 'group_attendance', 'daily_attendance',
        'absent_note_view_only', 'staff_absent_note', 'attendance_summary',
        // Assignment & Homework
        'homework', 'assignment_notes',
        // Academic
        'routine', 'smart_timetable', 'timetable_conflict_manage', 'schedule_substitution',
        'schedule_exchange', 'teacher_workload', 'admission_request', 'section', 'subjects', 'class_evaluation',
        // Fee Management
        'fee_collection', 'fee_report', 'fee_type_manage', 'fee_group_manage',
        'fee_discount', 'fee_fine', 'fee_carry_forward',
    ];

    // ── Principal — everything except system setup ─────────────────────────────
    private const PRINCIPAL_PERMS = [
        // Survey
        'create_survey', 'view_survey_responses',
        // Student — full control
        'student_add_update', 'student_detail_qr', 'student_profile_update_verification',
        'student_enrollment_report', 'student_download_image', 'student_group',
        'students_previous_record', 'students_records', 'student_pickup_information',
        'assign_siblings', 'student_reset_password', 'student_profile_detail',
        'student_record_category', 'admission_payment', 'optional_subject_enrollment',
        'left_pass_out_students', 'student_password_view', 'student_record_report', 'table_builder',
        // Staff — full control
        'staff_assigned', 'all_staffs', 'staff_contracts', 'staff_availability', 'staff_duties',
        'online_class', 'create_user', 'staff_view_only',
        'supervise', 'admission_data_edit', 'monitor_supervisor', 'student_pre_registration',
        // Reception
        'reception',
        // Result
        'result', 'cms_marks', 'selection_remarks_result', 'import_result', 'cms_detail',
        'merit', 'nrc', 'manual_attendance', 'selective_exam_result', 'remarks_attendance',
        'specific_remarks_result', 'exam_ledger',
        // Report
        'daily_report', 'assignment_analytics', 'trs', 'e_payment_transactions',
        'daily_report_feedback', 'analytics',
        // Library
        'library',
        // Lesson Plan
        'course_plan', 'lesson_plan',
        // Information
        'gallery', 'downloads', 'events', 'visitors_record', 'calendar', 'blog', 'videos',
        // Group
        'create_group',
        // General Evaluation
        'exam_details', 'marks_bulk_delete', 'add_edit_objectives', 'ge_import_result',
        'add_edit_marks', 'ledger',
        // Exam
        'exams', 'e_classroom_exam_detail', 'grading_system_builder', 'general_evaluation',
        'chapter', 'selective_exam_setup', 'student_exam_details_room_allocation',
        'e_classroom', 'exam_updated_logs',
        // Document
        'card_print', 'students_id_card_builder', 'certificate_print',
        'document_upload', 'staff_id_card_builder',
        // Communication
        'notification', 'fee_notification', 'notification_to_students',
        'send_sms', 'complaint_feedback', 'view_sms',
        // Canteen
        'lunch_attendance',
        // Transport — full access
        'transport', 'transport_buses', 'transport_routes', 'transport_allotments', 'transport_attendance', 'transport_finance',
        // Hostel — full access
        'hostel', 'hostel_rooms', 'hostel_allotments', 'hostel_attendance', 'hostel_rules', 'hostel_gate_passes', 'hostel_violations', 'hostel_finance',
        // Attendance
        'absent_note', 'group_attendance', 'daily_attendance',
        'absent_note_view_only', 'staff_absent_note', 'attendance_summary',
        // Assignment & Homework
        'homework', 'assignment_notes',
        // Academic
        'routine', 'smart_timetable', 'timetable_conflict_manage', 'schedule_substitution',
        'schedule_exchange', 'teacher_workload', 'admission_request', 'section', 'subjects', 'class_evaluation',
        // Fee — read + collection (not type/group management)
        'fee_collection', 'fee_report', 'fee_discount', 'fee_fine', 'fee_carry_forward',
    ];

    // ── Vice-Principal — operational access, no HR/setup/fee config ───────────
    private const VICE_PRINCIPAL_PERMS = [
        // Student
        'student_add_update', 'student_detail_qr', 'students_records', 'student_profile_detail',
        'student_group', 'student_enrollment_report', 'student_download_image',
        'students_previous_record', 'student_pickup_information', 'assign_siblings',
        'student_reset_password', 'student_record_category', 'admission_payment',
        'optional_subject_enrollment', 'left_pass_out_students', 'student_record_report',
        // Staff — view only
        'staff_assigned', 'all_staffs', 'staff_view_only', 'supervise', 'admission_data_edit',
        'student_pre_registration',
        // Reception
        'reception',
        // Result
        'result', 'cms_marks', 'selection_remarks_result', 'merit', 'nrc',
        'manual_attendance', 'selective_exam_result', 'remarks_attendance',
        'specific_remarks_result', 'exam_ledger',
        // Report
        'daily_report', 'assignment_analytics', 'daily_report_feedback', 'analytics',
        // Library
        'library',
        // Lesson Plan
        'course_plan', 'lesson_plan',
        // Information
        'gallery', 'downloads', 'events', 'visitors_record', 'calendar', 'blog', 'videos',
        // General Evaluation
        'exam_details', 'add_edit_objectives', 'add_edit_marks', 'ledger',
        // Exam
        'exams', 'e_classroom_exam_detail', 'general_evaluation', 'chapter',
        'student_exam_details_room_allocation', 'e_classroom',
        // Document
        'card_print', 'students_id_card_builder', 'certificate_print', 'document_upload',
        // Communication
        'notification', 'notification_to_students', 'complaint_feedback', 'view_sms',
        // Attendance
        'absent_note', 'group_attendance', 'daily_attendance',
        'absent_note_view_only', 'staff_absent_note', 'attendance_summary',
        // Assignment & Homework
        'homework', 'assignment_notes',
        // Academic
        'routine', 'smart_timetable', 'timetable_conflict_manage', 'teacher_workload',
        'admission_request', 'section', 'subjects', 'class_evaluation',
        // Fee — view only
        'fee_report',
    ];

    // ── Teacher — classroom-focused ───────────────────────────────────────────
    private const TEACHER_PERMS = [
        // Student — view + basic
        'student_detail_qr', 'students_records', 'student_profile_detail',
        'student_group', 'student_pickup_information', 'student_enrollment_report',
        // Staff
        'staff_assigned', 'staff_view_only',
        // Result
        'result', 'manual_attendance', 'exam_ledger',
        // Report
        'daily_report', 'daily_report_feedback',
        // Lesson Plan
        'course_plan', 'lesson_plan',
        // Information
        'downloads', 'events', 'calendar',
        // General Evaluation
        'exam_details', 'add_edit_marks', 'ledger',
        // Exam
        'exams', 'e_classroom_exam_detail', 'general_evaluation',
        'chapter', 'e_classroom',
        // Communication
        'notification', 'notification_to_students', 'complaint_feedback',
        // Attendance
        'absent_note', 'daily_attendance', 'absent_note_view_only', 'attendance_summary',
        // Assignment & Homework
        'homework', 'assignment_notes',
        // Academic
        'routine', 'schedule_exchange', 'subjects', 'class_evaluation', 'admission_request',
    ];

    // ── Accountant — finance-focused ──────────────────────────────────────────
    private const ACCOUNTANT_PERMS = [
        // Student — view only (needed to find students for fee collection)
        'students_records', 'student_profile_detail', 'student_detail_qr',
        // Report
        'daily_report', 'e_payment_transactions', 'analytics',
        // Communication
        'fee_notification', 'notification_to_students',
        // Document
        'card_print', 'certificate_print',
        // Fee Management — full access
        'fee_collection', 'fee_report', 'fee_type_manage', 'fee_group_manage',
        'fee_discount', 'fee_fine', 'fee_carry_forward',
    ];

    // ── Librarian — library-focused ───────────────────────────────────────────
    private const LIBRARIAN_PERMS = [
        // Student — view only (needed to issue books)
        'students_records', 'student_profile_detail', 'student_detail_qr',
        // Staff view
        'staff_view_only',
        // Library — full access
        'library',
        // Report
        'daily_report',
        // Communication
        'notification',
        // Document
        'card_print',
    ];

    // ─────────────────────────────────────────────────────────────────────────

    public function run(): void
    {
        $tenants = Tenant::all();

        if ($tenants->isEmpty()) {
            // Central/single-tenant run — update all designations directly
            $this->seedDesignations();

            return;
        }

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);
            $this->seedDesignations($tenant->id);
            tenancy()->end();
        }
    }

    private function seedDesignations(?string $tenantId = null): void
    {
        $query = Designation::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $designations = $query->get();
        $updated = 0;

        foreach ($designations as $designation) {
            $key = strtolower(trim($designation->name));

            if (! isset(self::ROLE_MAP[$key])) {
                $this->command?->line("  <comment>SKIP</comment>  {$designation->name} (no matching role map)");

                continue;
            }

            $perms = self::ROLE_MAP[$key];

            $designation->update(['permissions' => $perms]);
            $updated++;

            $label = $perms === self::ALL_PERMS ? 'ALL ('.count($perms).')' : count($perms).' permissions';
            $this->command?->line("  <info>SEEDED</info> {$designation->name} → {$label}");
        }

        $this->command?->info("  Updated {$updated} / {$designations->count()} designations".($tenantId ? " for tenant {$tenantId}" : ''));
    }
}
