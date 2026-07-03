<?php

namespace App\Support;

class PlanFeatureCatalog
{
    /**
     * Subscription feature catalog.
     *
     * The array key is the stable feature slug stored in plans.features JSON.
     * Keep old slugs stable even when labels change, otherwise existing plans
     * can silently lose access after a plan edit.
     */
    public const GROUPS = [
        'Core Modules' => [
            'sms' => ['School Management System', 'Admin, teacher, student and parent SMS portals', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            'higher_education' => ['Higher Education', 'Bachelors / Masters programs, GPA, semester enrollment and credit-hour management', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
            'attendance' => ['Attendance', 'Daily student and staff attendance with reports', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            'fee_management' => ['Fee Management', 'Fee types, allocation, payments, receipts and reports', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
            'examination' => ['Exam Master & Results', 'Exam setup, schedules, marks entry and report cards', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            'communication' => ['Notice & Communication', 'Notice board, email, chat and notification tools', 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
        ],
        'Academic' => [
            'homework' => ['Homework & Assignments', 'Homework, assignments, submissions and grading reports', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
            'course_planning' => ['Course & Lesson Planning', 'Annual course plans, daily lesson plans, coordinator approval workflow and progress tracking', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
            'smart_timetable' => ['Smart Timetable', 'Classrooms, operating days, reusable periods and improved timetable setup', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            'timetable_conflicts' => ['Timetable Conflict Detection', 'Prevent teacher, room and class overlaps while scheduling', 'M12 9v2m0 4h.01M4.93 19h14.14a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.19 16a2 2 0 001.74 3z'],
            'schedule_substitution' => ['Substitution Management', 'Teacher leave impact, free teacher suggestions and replacement classes', 'M17 20h5v-2a3 3 0 00-5.356-1.857M9 20H4v-2a3 3 0 015.356-1.857M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            'schedule_exchange' => ['Schedule Exchange', 'Temporary and permanent class exchange workflow', 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15'],
            'workload_payroll' => ['Workload Payroll Integration', 'Teaching load, substitution pay and leave deduction inputs for payroll', 'M9 17v-2a4 4 0 014-4h4M7 7h10M7 11h4m-7 8h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            'live_class' => ['Live Class Rooms', 'Zoom and Google Meet class scheduling with attendance hooks', 'M15 10l4.553-2.276A1 1 0 0121 8.724v6.552a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
            'advanced_reports' => ['Advanced Reports', 'Cross-module analytics and downloadable reports', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            'online_exam' => ['Online Exam', 'Reserved for online MCQ and subjective exam delivery', 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ],
        'Operations' => [
            'library' => ['Library', 'Book inventory, issue returns, fines and reports', 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z'],
            'reception' => ['Reception', 'Admission enquiries, visitors, calls, postal and complaints', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            'office_accounting' => ['Finance / Office Accounting', 'Income, expenses, accounts, vouchers, payroll and reports', 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
            'human_resource' => ['Human Resource', 'Staff records, payroll, leaves, departments and designations', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            'staff_contracts' => ['Staff Contracts & Availability', 'Employment rules, staff availability, duty workload and payroll adjustment bridge', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            'transport' => ['Transport / Bus', 'Bus routes, stops, student allotments and daily attendance tracking', 'M8 17H5a2 2 0 01-2-2V9a2 2 0 012-2h12a2 2 0 012 2v6a2 2 0 01-2 2h-3m-8 0v2m8-2v2M3 11h18'],
            'certificate' => ['Certificate', 'Certificate templates and student/staff certificate printing', 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
            'id_cards' => ['ID Card Generation', 'Student and staff ID card templates and printing', 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2'],
            'chat' => ['Chat / Messaging', 'Internal messaging between staff, students and parents', 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
            'smart_triggers' => ['Smart Triggers', 'Auto-draft personalised parent messages when absence, fee, or attendance thresholds are breached', 'M13 10V3L4 14h7v7l9-11h-7z'],
            'whatsapp_bot'   => ['WhatsApp Bot', 'Shikshara AI assistant on WhatsApp — parents get answers without opening the portal', 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
        ],
        'Upcoming Features' => [
            'qr_attendance' => ['QR Attendance', 'Future QR scan flow for contactless attendance', 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z'],
            'custom_domain' => ['Custom Domain', 'Use a school-owned domain for the website', 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            'bulk_sms_email' => ['Bulk SMS & Email', 'Mass parent/student messaging package', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            'two_factor_auth' => ['Two Factor Auth', 'Reserved extra login security for staff accounts', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
            'alumni' => ['Alumni Network', 'Future alumni directory and contact management', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
            'multi_class' => ['Multi Class', 'Allow students to be enrolled in multiple classes', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
        ],

        // ── AI Features ─────────────────────────────────────────────────────────
        // These are bundled into the Pro and Max plans.
        // On lower plans (Silver/Gold/Premium) they must be purchased as add-ons.
        // Including them here prevents PlanController from stripping them when
        // a Super Admin edits a Pro/Max plan via the UI (validation uses flat()).
        'AI Features' => [
            'ai_generators'         => ['AI Generators',          'Auto-write notices, SMS, homework, report remarks, website copy and staff leave reasons', 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z'],
            'ai_attendance_insight' => ['AI Attendance Insight',  'Surface attendance trends, chronic absentees and risk patterns',         'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            'ai_fee_insight'        => ['AI Fee Insight',         'Predict fee defaults, flag overdue accounts and model revenue',          'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
            'ai_exam_insight'       => ['AI Exam Insight',        'Analyse exam performance, detect learning gaps and track improvement',   'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            'ai_copilot'            => ['AI Copilot',             'Conversational AI assistant for admin queries and decisions',            'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z'],
            'ai_risk_analysis'      => ['AI Risk Analysis',       'Early-warning system for student dropout, fee risk and staff burnout',   'M12 9v2m0 4h.01M4.93 19h14.14a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.19 16a2 2 0 001.74 3z'],
            'ai_knowledge_base'     => ['AI Knowledge Base',      'School-specific Q&A bot trained on your own policies and documents',     'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        ],
    ];

    /**
     * Longer, human descriptions per feature slug — used on the public
     * Modules page detail popup. The catalog tuple's short one-liner is the
     * card blurb; this is the fuller "what it does and why" paragraph.
     * Any slug without an entry gracefully falls back to the short one-liner.
     */
    public const DETAILS = [
        // Core Modules
        'sms' => 'The heart of Shikshara: separate, role-aware portals for admins, teachers, students and parents. Everyone signs in to the same school but sees only what belongs to them — one connected system instead of scattered registers and spreadsheets.',
        'higher_education' => 'Run a college or +2 alongside (or instead of) school classes. Organise students into faculties, programs, semesters and batches, take subject-wise attendance, and compute credit-weighted GPA and CGPA the way campuses actually work.',
        'attendance' => 'Mark daily class attendance in seconds, or let teachers do it for their own classes. Absences can alert parents the same day, and monthly reports give you clean attendance percentages per student and class.',
        'fee_management' => 'A complete fee engine: build a fee-structure matrix per class, generate invoices in bulk, collect cash or online payments, apply discounts and scholarships, and read live dues and collection reports — with a correct double-entry ledger kept for you.',
        'examination' => 'Create exams, enter marks, and publish results computed from your own grading scale. Nothing is visible to families until you publish, so you control exactly when report cards and marksheets go live.',
        'communication' => 'Reach the right people through the notice board, email, in-app chat and notifications. Target notices to specific audiences — all staff, one class, or every parent — and keep a record of what went out.',

        // Academic
        'homework' => 'Assign homework and assignments to a class, collect submissions, and review them in one place. Students and parents see what is due and what has been handed in from their portals.',
        'course_planning' => 'Plan the year properly: annual course plans break into daily lesson plans, coordinators approve them in a review workflow, and progress is tracked so teaching stays on schedule.',
        'smart_timetable' => 'Build clash-free timetables fast using reusable period templates, defined classrooms and operating days. Load a template instead of typing times, and shape each class\'s week in minutes.',
        'timetable_conflicts' => 'The safety net for scheduling: a double-booked teacher, an occupied room or a class with two periods at once is caught before you can save, with a message naming the exact class, day and period.',
        'schedule_substitution' => 'When a teacher is away, instantly see who is genuinely free that period and assign a substitute — no manual cross-checking of every other class\'s timetable.',
        'schedule_exchange' => 'Let two teachers swap periods, temporarily or permanently, through a clean exchange workflow that keeps the timetable and records correct for everyone.',
        'workload_payroll' => 'Bridge teaching into pay: periods taught, substitution duty and leave feed straight into payroll as adjustment inputs, so period-based salaries reflect real workload.',
        'live_class' => 'Schedule online classes on Zoom or Google Meet tied to your timetable, with attendance hooks so virtual sessions are tracked like any other class.',
        'advanced_reports' => 'Cross-module analytics that pull from attendance, fees, exams and more into downloadable reports — the numbers school leaders need for decisions and board reviews.',
        'online_exam' => 'Reserved for delivering MCQ and subjective exams online, so assessments can move to the screen when your school is ready.',

        // Operations
        'library' => 'Run the library end to end: catalogue books and copies, issue and return, renew loans, and raise late-return fines automatically — with each member\'s full borrowing history on hand.',
        'reception' => 'The front desk, digitised: log admission enquiries, visitors, phone calls, postal dispatch and complaints so nothing at the entrance gets lost.',
        'office_accounting' => 'General school bookkeeping beyond fees and salaries — income, expenses, vouchers, cash and bank position — that consolidates automatically with fees and payroll into real financial statements.',
        'human_resource' => 'Staff records in one place: departments, designations, documents, leaves and payroll, with the right access role granted to each employee automatically.',
        'staff_contracts' => 'Define employment terms and staff availability, then let duty workload and leave flow through as payroll adjustments — the bridge between HR rules and what people are actually paid.',
        'transport' => 'Manage buses, routes and stops, allot students to a bus and boarding point, take daily bus attendance so parents know their child boarded, and bill transport fees.',
        'certificate' => 'Design certificate templates once, then generate and print certificates for students or staff in bulk whenever you need them.',
        'id_cards' => 'Create student and staff ID card templates in your school\'s style and print them individually or in batches.',
        'chat' => 'Built-in messaging so staff, students and parents can have direct conversations inside the system, without swapping personal phone numbers.',
        'smart_triggers' => 'Set a rule once — an absence streak, an overdue fee, low attendance — and the AI drafts a warm, personalised message to each affected family, waiting in your inbox for a human to approve.',
        'whatsapp_bot' => 'Parents ask about fees, attendance or notices right inside WhatsApp and get answers drawn from your school\'s own data — no app to install, no portal to log into.',

        // Upcoming Features
        'qr_attendance' => 'A contactless flow where students scan a QR code to mark attendance in seconds — ideal for fast morning roll-call on the mobile app.',
        'custom_domain' => 'Run your public school website on your own domain (e.g. www.yourschool.edu.np) instead of a Shikshara subdomain, so the site lives at your real web address.',
        'bulk_sms_email' => 'Send mass SMS and email campaigns to a class or the whole school in one go — the packaged way to reach every parent at once.',
        'two_factor_auth' => 'Extra login security for staff accounts: a second verification step so a leaked password alone cannot open the panel.',
        'alumni' => 'A future alumni directory and contact manager to keep past students connected to the school community.',
        'multi_class' => 'Allow a student to be enrolled in more than one class at a time, for schools whose structure needs overlapping groups.',

        // AI Features
        'ai_generators' => 'One-click drafting across the school: notices, SMS, homework, per-student report remarks, website copy and staff leave reasons — all written from your real data, and always reviewed before they go out.',
        'ai_attendance_insight' => 'Daily AI reading of attendance that surfaces trends, chronic absentees and risk patterns early — while there is still time to act.',
        'ai_fee_insight' => 'AI that predicts likely fee defaults, flags overdue accounts and models revenue, so reminders go out early and cash flow holds no surprises.',
        'ai_exam_insight' => 'AI analysis of exam performance that detects learning gaps and tracks improvement, pointing to the students and subjects that need attention.',
        'ai_copilot' => 'A conversational assistant that answers questions about your live school data in plain language — and turns an answer into a ready-to-approve action, without digging through reports.',
        'ai_risk_analysis' => 'An early-warning system that connects the signals — falling attendance, dropping marks, overdue fees — to flag students at risk of dropping out before it grows.',
        'ai_knowledge_base' => 'Upload your policies and handbook, and the AI answers staff and parent questions strictly from your own documents — the same correct answer, in your school\'s own words.',
    ];

    /** Longer public description for a feature, or null to fall back to the short blurb. */
    public static function detail(string $feature): ?string
    {
        return self::DETAILS[$feature] ?? null;
    }

    /**
     * Feature bundles — one catalog slug that unlocks several legacy feature keys.
     * A plan storing the bundle key grants every member (resolved in Tenant::hasFeature).
     */
    public const BUNDLES = [
        'ai_generators' => [
            'ai_notices', 'ai_sms', 'ai_homework',
            'ai_report_remarks', 'ai_website_content', 'ai_leave_application',
        ],
    ];

    /**
     * Expand a feature key to every key that satisfies a check for it:
     * the key itself, the bundle that contains it, and (if it is a bundle) its members.
     */
    public static function expand(string $feature): array
    {
        $keys = [$feature];

        foreach (self::BUNDLES as $bundle => $members) {
            if ($feature === $bundle) {
                $keys = array_merge($keys, $members);
            } elseif (in_array($feature, $members, true)) {
                $keys[] = $bundle;
            }
        }

        return array_values(array_unique($keys));
    }

    public static function groups(): array
    {
        return self::GROUPS;
    }

    public static function flat(): array
    {
        $flat = [];

        foreach (self::GROUPS as $items) {
            foreach ($items as $key => [$label]) {
                $flat[$key] = $label;
            }
        }

        return $flat;
    }

    public static function meta(string $feature): array
    {
        foreach (self::GROUPS as $items) {
            if (isset($items[$feature])) {
                return $items[$feature];
            }
        }

        return [ucwords(str_replace('_', ' ', $feature)), 'Subscription module', 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'];
    }
}
