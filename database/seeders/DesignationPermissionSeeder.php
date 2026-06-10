<?php

namespace Database\Seeders;

use App\Models\Designation;
use App\Models\Tenant;
use App\Support\StaffRoleCatalog;
use Illuminate\Database\Seeder;

/**
 * Seeds sensible default permissions for every Designation in every tenant.
 *
 * Run:  php artisan db:seed --class=DesignationPermissionSeeder
 *
 * The built-in role permission sets live in App\Support\StaffRoleCatalog
 * (single source of truth) so this seeder, the per-tenant auto-seeding in
 * Designation::seedDefaults(), and the permission grid never drift apart.
 *
 * Safe to re-run — it overwrites existing permissions for each designation
 * whose name matches the role map below. Designations whose names don't match
 * are left untouched.
 */
class DesignationPermissionSeeder extends Seeder
{
    // ── Full access — used for an "Admin" designation ─────────────────────────
    //    (School admins bypass permission checks anyway; this is for completeness.)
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

    /**
     * Free-text designation name (lower-cased) => permission set.
     * Built-in role permissions come from StaffRoleCatalog.
     */
    private function roleMap(): array
    {
        return [
            'admin' => self::ALL_PERMS,

            'principal'      => StaffRoleCatalog::permissionsFor('principal'),
            'principle'      => StaffRoleCatalog::permissionsFor('principal'),
            'vice-principal' => StaffRoleCatalog::permissionsFor('vice_principal'),
            'vice-principle' => StaffRoleCatalog::permissionsFor('vice_principal'),
            'vice principal' => StaffRoleCatalog::permissionsFor('vice_principal'),

            'teacher'       => StaffRoleCatalog::permissionsFor('teacher'),
            'class teacher' => StaffRoleCatalog::permissionsFor('teacher'),
            'head teacher'  => StaffRoleCatalog::permissionsFor('teacher'),

            'accountant'        => StaffRoleCatalog::permissionsFor('accountant'),
            'senior accountant' => StaffRoleCatalog::permissionsFor('accountant'),

            'librarian'      => StaffRoleCatalog::permissionsFor('librarian'),
            'head librarian' => StaffRoleCatalog::permissionsFor('librarian'),

            'receptionist'  => StaffRoleCatalog::permissionsFor('receptionist'),
            'cooking staff' => StaffRoleCatalog::permissionsFor('cooking_staff'),
        ];
    }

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
        $roleMap = $this->roleMap();

        $query = Designation::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $designations = $query->get();
        $updated = 0;

        foreach ($designations as $designation) {
            $key = strtolower(trim($designation->name));

            if (! isset($roleMap[$key])) {
                $this->command?->line("  <comment>SKIP</comment>  {$designation->name} (no matching role map)");

                continue;
            }

            $perms = $roleMap[$key];

            $designation->update(['permissions' => $perms]);
            $updated++;

            $label = $perms === self::ALL_PERMS ? 'ALL ('.count($perms).')' : count($perms).' permissions';
            $this->command?->line("  <info>SEEDED</info> {$designation->name} → {$label}");
        }

        $this->command?->info("  Updated {$updated} / {$designations->count()} designations".($tenantId ? " for tenant {$tenantId}" : ''));
    }
}
