<?php

namespace App\Support;

class PermissionList
{
    public static function groups(): array
    {
        return [
            'Student' => [
                'student_profile_detail' => 'Student Profile Detail',
                'students_records' => 'Student Records',
                'student_add_update' => 'Add / Update Students',
                'student_delete' => 'Delete Students',
                'student_detail_qr' => 'Student QR / Barcode',
                'student_password_view' => 'View Student Password/Login',
                'student_reset_password' => 'Reset Student Password',
                'assign_siblings' => 'Assign Siblings / Parents',
            ],
            'Staff' => [
                'staff_assigned' => 'Staff (Assigned)',
                'all_staffs' => 'All Staff',
                'staff_view_only' => 'Staff (View Only)',
                'create_user' => 'Create / Manage Staff',
                'staff_password_view' => 'View Staff Password/Login',
                'staff_contracts' => 'Staff Contracts',
                'staff_availability' => 'Staff Availability',
                'staff_duties' => 'Staff Duties',
            ],
            'Admissions' => [
                'admission_request' => 'Admission Requests',
                'student_pre_registration' => 'Student Pre-Registration',
            ],
            'Academics' => [
                'class_manage' => 'Classes',
                'section' => 'Sections',
                'subjects' => 'Subjects',
                'subject_manage' => 'Add / Edit Subjects',
                'assign_subject_manage' => 'Assign Subjects',
                'routine' => 'Routine / Timetable',
                'calendar' => 'Calendar',
                'class_evaluation' => 'Class Evaluation',
                'smart_timetable' => 'Smart Timetable Setup',
                'schedule_substitution' => 'Substitution Management',
                'schedule_exchange' => 'Schedule Exchange',
                'teacher_workload' => 'Teacher Workload Reports',
                'online_class' => 'Online Classes',
            ],
            'Attendance' => [
                'daily_attendance' => 'Student Attendance',
                'manual_attendance' => 'Manual Attendance',
                'group_attendance' => 'Group Attendance',
                'attendance_summary' => 'Attendance Reports',
                'staff_absent_note' => 'Staff Attendance Reports',
            ],
            'Assignments & Homework' => [
                'homework' => 'Homework',
                'assignment_notes' => 'Assignments / Notes',
                'assignment_analytics' => 'Assignment Analytics',
            ],
            // The examination engine's own permissions.
            //
            // The engine used to gate its decisions on user_type and staff_role
            // instead of on anything a school could grant: verifying, approving
            // and publishing were "admin or principal", full stop. A school that
            // wanted its exam coordinator to verify results had to make them an
            // administrator of the whole system, which is not a trade any school
            // should be asked to make.
            //
            // These are additive. An administrator still has everything, and a
            // principal keeps the authority they had; these let that authority
            // be DELEGATED without handing over the rest of the school.
            'Examination' => [
                'assessment_view'        => 'Open the exam module',
                'assessment_marks'       => 'Enter and edit marks',
                'assessment_schedule'    => 'Build exam routines',
                // Deliberately separate from entering marks: the point of the
                // verify → approve → publish chain is that the person who
                // checks the figures is not the person who typed them.
                'assessment_verify'      => 'Verify and approve results',
                'assessment_publish'     => 'Publish results to families',
                'assessment_correct'     => 'Review correction requests',
                'assessment_evaluation'  => 'CAS / continuous evaluation',
                'assessment_setup'       => 'Result rules, grading and types',
            ],

            // V1's Exam Master. Left exactly as it was — schools still have
            // staff carrying these, and the legacy screens still read them.
            // It goes when Exam Master does, not before.
            'Examination (Legacy)' => [
                'exams' => 'Exams',
                'result' => 'Results',
                'cms_marks' => 'Marks Entry',
                'cms_detail' => 'Report Card Detail',
                'general_evaluation' => 'General Evaluation',
                'specific_remarks_result' => 'Specific Result Remarks',
                'selection_remarks_result' => 'Selection Result Remarks',
            ],
            'Reports' => [
                'student_record_report' => 'Student Record Report',
                'daily_report' => 'Reports Center',
                'analytics' => 'Analytics',
            ],
            'Communication' => [
                'notice_board' => 'Notice Board',
                'notification' => 'Send Email / Notifications',
                'send_sms' => 'Send SMS',
            ],
            'Finance' => [
                'finance_workspace' => 'Finance Workspace',
                'fee_collection' => 'Fee Collection',
                'fee_report' => 'Fee Reports',
                'fee_type_manage' => 'Fee Types',
                'fee_group_manage' => 'Fee Groups',
                'office_accounting' => 'Office Accounting',
                'payroll' => 'Payroll',
            ],
            'Library' => [
                'library' => 'Library Workspace',
                'library_manage' => 'Books Add / Edit / Delete',
                'library_issue_manage' => 'Issue / Return / Fines',
            ],
            'Hostel' => [
                'hostel' => 'Hostel Workspace',
                'hostel_rooms' => 'Hostels & Rooms',
                'hostel_allotments' => 'Student Allotments',
                'hostel_attendance' => 'Hostel Attendance',
                'hostel_gate_passes' => 'Gate Passes',
                'hostel_violations' => 'Violations',
                'hostel_finance' => 'Hostel Finance',
                'hostel_rules' => 'Hostel Rules',
                'hostel_maintenance' => 'Hostel Maintenance',
            ],
            'Transport' => [
                'transport' => 'Transport Workspace',
                'transport_buses' => 'Buses',
                'transport_routes' => 'Routes & Stops',
                'transport_allotments' => 'Student Allotments',
                'transport_attendance' => 'Transport Attendance',
                'transport_finance' => 'Transport Finance',
                'transport_maintenance' => 'Transport Maintenance',
            ],
            'Documents & Builders' => [
                'certificate_print' => 'Certificates',
                'card_print' => 'ID Cards',
                'students_id_card_builder' => 'Student ID Card Builder',
                'staff_id_card_builder' => 'Staff ID Card Builder',
                'table_builder' => 'Form / Table Builder',
            ],
            'School Operations' => [
                'reception' => 'Reception',
                'inventory' => 'Inventory',
                'health' => 'Health Records',
            ],
            'Website' => [
                'website' => 'CMS Website Workspace',
            ],
            'Mobile App' => [
                'mobile_app_login' => 'Mobile App Login',
            ],
            'Settings' => [
                'setup_configuration' => 'Configuration',
                'setup_color' => 'Color / Theme',
                'setup_about' => 'About School',
                'setup_bank_detail' => 'Bank Details',
                'setup_home' => 'Home Page Setup',
            ],
        ];
    }

    public static function all(): array
    {
        return array_merge(...array_values(static::groups()));
    }
}
