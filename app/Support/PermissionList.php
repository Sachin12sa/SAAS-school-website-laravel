<?php

namespace App\Support;

class PermissionList
{
    public static function groups(): array
    {
        return [
            'Survey' => [
                'create_survey'         => 'Create Survey',
                'view_survey_responses' => 'View Survey Responses',
            ],
            'Student' => [
                'student_add_update'                  => 'Student Add/Update',
                'student_detail_qr'                   => 'Student Detail QR',
                'student_profile_update_verification' => 'Student Profile Update Verification',
                'student_enrollment_report'           => 'Student Enrollment Report',
                'student_download_image'              => 'Student Download Image',
                'student_group'                       => 'Student Group',
                'students_previous_record'            => 'Students Previous Record',
                'students_records'                    => 'Students Records',
                'student_pickup_information'          => 'Student Pick Up Information',
                'assign_siblings'                     => 'Assign Siblings',
                'student_reset_password'              => 'Student Reset Password',
                'student_profile_detail'              => 'Student Profile Detail',
                'student_record_category'             => 'Student Record Category',
                'admission_payment'                   => 'Admission Payment',
                'optional_subject_enrollment'         => 'Optional Subject Enrollment',
                'left_pass_out_students'              => 'Left / Pass-out Students',
                'student_password_view'               => 'Student Password View',
                'student_record_report'               => 'Student Record Report',
                'table_builder'                       => 'Table Builder',
            ],
            'Staff' => [
                'staff_assigned'           => 'Staff (Assigned)',
                'all_staffs'               => 'All Staffs',
                'online_class'             => 'Online Class',
                'create_user'              => 'Create User',
                'staff_view_only'          => 'Staff(View only)',
                'supervise'                => 'Supervise',
                'admission_data_edit'      => 'Admission Data Edit',
                'monitor_supervisor'       => 'Monitor Supervisor',
                'student_pre_registration' => 'Student Pre-Registration',
            ],
            'Reception' => [
                'reception' => 'Reception Workspace',
            ],
            'Setup' => [
                'setup_color'         => 'Color',
                'setup_configuration' => 'Configuration',
                'setup_about'         => 'About',
                'setup_bank_detail'   => 'Bank Detail',
                'setup_home'          => 'Home',
                'splash_screen'       => 'Splash Screen',
            ],
            'Result' => [
                'result'                   => 'Result',
                'cms_marks'                => 'CMS Marks',
                'selection_remarks_result' => 'Selection Remarks(Result)',
                'import_result'            => 'Import Result',
                'cms_detail'               => 'CMS Detail',
                'merit'                    => 'Merit',
                'nrc'                      => 'NRC',
                'manual_attendance'        => 'Manual Attendance',
                'selective_exam_result'    => 'Selective Exam Result',
                'remarks_attendance'       => 'Remarks-attendance',
                'specific_remarks_result'  => 'Specific Remarks(Result)',
                'exam_ledger'              => 'Exam Ledger',
            ],
            'Report' => [
                'daily_report'           => 'Daily Report',
                'assignment_analytics'   => 'Assignment Analytics',
                'trs'                    => 'TRS',
                'e_payment_transactions' => 'E Payment Transactions',
                'daily_report_feedback'  => 'Daily Report-feedback',
                'analytics'              => 'Analytics',
            ],
            'Library' => [
                'library' => 'Library',
            ],
            'Lesson Plan' => [
                'course_plan' => 'Course Plan',
                'lesson_plan' => 'Lesson Plan',
            ],
            'Information' => [
                'gallery'         => 'Gallery',
                'downloads'       => 'Downloads',
                'events'          => 'Events',
                'visitors_record' => 'Visitors Record',
                'calendar'        => 'Calendar',
                'blog'            => 'Blog',
                'videos'          => 'Videos',
            ],
            'Group' => [
                'create_group' => 'Create Group',
            ],
            'General Evaluation and IC' => [
                'exam_details'        => 'Exam Details',
                'marks_bulk_delete'   => 'Marks Bulk Delete',
                'add_edit_objectives' => 'Add/Edit Objectives',
                'ge_import_result'    => 'GE Import Result',
                'add_edit_marks'      => 'Add/Edit Marks',
                'ledger'              => 'Ledger',
            ],
            'Exam' => [
                'exams'                                => 'Exams',
                'e_classroom_exam_detail'              => 'E-Classroom Exam Detail',
                'grading_system_builder'               => 'Grading System Builder',
                'general_evaluation'                   => 'General Evaluation',
                'chapter'                              => 'Chapter',
                'selective_exam_setup'                 => 'Selective Exam Setup',
                'student_exam_details_room_allocation' => 'Student Exam Details and Room Allocation',
                'e_classroom'                          => 'E-Classroom',
                'exam_updated_logs'                    => 'Exam Updated Logs',
            ],
            'Document' => [
                'card_print'               => 'Card Print',
                'students_id_card_builder' => 'Students ID Card Builder',
                'certificate_print'        => 'Certificate Print',
                'document_upload'          => 'Document Upload',
                'staff_id_card_builder'    => 'Staff Id Card Builder',
            ],
            'Communication' => [
                'notification'             => 'Notification',
                'fee_notification'         => 'Fee Notification',
                'notification_to_students' => 'Notification-to-Students',
                'send_sms'                 => 'Send SMS',
                'complaint_feedback'       => 'Complaint Feedback',
                'view_sms'                 => 'View SMS',
            ],
            'Canteen' => [
                'lunch_attendance' => 'Lunch Attendance',
            ],
            'Bus' => [
                'bus_route'           => 'Bus Route',
                'bus_students'        => 'Bus Students',
                'bus_tracking'        => 'Bus Tracking',
                'remove_bus_students' => 'Remove Bus Students',
                'bus_locations'       => 'Bus Locations',
                'fill_node_access'    => 'Fill Node Access',
                'bus_attendance'      => 'Bus Attendance',
            ],
            'Attendance' => [
                'absent_note'           => 'Absent Note',
                'group_attendance'      => 'Group Attendance',
                'daily_attendance'      => 'Daily - Attendance',
                'absent_note_view_only' => 'Absent Note View Only',
                'staff_absent_note'     => 'Staff Absent Note',
                'attendance_summary'    => 'Attendance Summary',
            ],
            'Assignment & Homework' => [
                'homework'         => 'Homework(s)',
                'assignment_notes' => 'Assignment Notes',
            ],
            'Academic' => [
                'routine'           => 'Routine',
                'admission_request' => 'Admission Request',
                'section'           => 'Section',
                'subjects'          => 'Subjects',
                'class_evaluation'  => 'Class Evaluation',
            ],
            'Fee Management' => [
                'fee_collection'    => 'Fee Collection',
                'fee_report'        => 'Fee Report',
                'fee_type_manage'   => 'Fee Type Management',
                'fee_group_manage'  => 'Fee Group Management',
                'fee_discount'      => 'Fee Discount',
                'fee_fine'          => 'Fee Fine',
                'fee_carry_forward' => 'Fee Carry Forward',
            ],
        ];
    }

    public static function all(): array
    {
        return collect(static::groups())->flatMap(fn($perms) => $perms)->all();
    }
}
