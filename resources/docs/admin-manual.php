<?php

/* Administrator Manual — transcribed from Documantation/USER/admin_user_manual.py */

return [
    'intro' => 'This manual walks a school administrator through running Shikshara day to day — from first-time setup to attendance, exams, fees and communication. No technical knowledge is needed. For AI features, see the companion <b>AI Suite User Guide</b>.',
    'sections' => [
        ['id' => 'getting-started', 'title' => 'Getting Started', 'blocks' => [
            ['p', 'Your school lives at its own web address — <b>your-school.shikshara.com</b>. Sign in there with the administrator account created when your school was registered. The dashboard is your home base: live counts, shortcuts, and anything needing attention.'],
            ['p', '<b>Who can do what</b>'],
            ['table', ['Role', 'Typical access'], [
                ['School Admin', 'Everything — full setup and all modules'],
                ['Teacher', 'Their classes: attendance, marks, homework'],
                ['Accountant', 'Fees and finance'],
                ['Librarian', 'Library module'],
                ['Parent / Student', 'View-only portal (and mobile app)'],
            ]],
            ['note', 'tip', 'Use the left sidebar to move between modules. Most lists have search, filters and an <b>Export</b> option. A bell icon (top-right) shows notifications, and the AI panel is never more than a click away.'],
        ]],
        ['id' => 'school-setup', 'title' => 'School Setup', 'blocks' => [
            ['p', 'Do these once, in order, before adding people. They form the backbone every other module relies on.'],
            ['table', ['#', 'What to set up', 'Why it matters'], [
                ['1', 'School Profile (name, logo, address, contact)', 'Branding on the panel, reports & website'],
                ['2', 'Academic Session (e.g. 2082)', 'Everything is filed under the active session'],
                ['3', 'Classes & Sections', 'Where students and timetables attach'],
                ['4', 'Subjects', 'Used by exams, marks and timetable'],
                ['5', 'Grading System', 'How marks become grades on results'],
                ['6', 'Settings (calendar, attendance, security)', 'Tunes behaviour to your school'],
            ]],
            ['note', 'info', 'Shikshara supports the <b>Bikram Sambat</b> calendar. Choose your calendar system in Settings so dates display the way your school expects.'],
        ]],
        ['id' => 'people', 'title' => 'People — Students, Staff & Parents', 'blocks' => [
            ['p', '<b>Admitting students</b>'],
            ['bullets', [
                'Add a student via <b>Admission</b> — personal details, class/section, and guardian info.',
                'Each student gets a <b>Student ID</b> they can use to sign in to the portal and mobile app.',
                'Bulk-import many students at once from a spreadsheet using the <b>Import Hub</b>.',
            ]],
            ['p', '<b>Staff & teachers</b>'],
            ['bullets', [
                'Create staff under <b>Staff / Employees</b>, assign a role (teacher, accountant, librarian…), and Shikshara grants the right access automatically.',
                'Assign teachers to classes and subjects so attendance and marks route to the right people.',
            ]],
            ['note', 'success', 'Guardians are linked to students, so a parent signing in sees exactly their own children — attendance, fees, results and notices — and nothing else.'],
        ]],
        ['id' => 'attendance', 'title' => 'Attendance', 'blocks' => [
            ['p', 'Mark attendance per class per day from the <b>Attendance</b> module, or let teachers do it for their own classes. QR-based marking is available on the mobile app for fast roll-call.'],
            ['table', ['Task', 'Where'], [
                ['Mark daily attendance', 'Attendance → select class & date'],
                ['QR attendance', 'Mobile app (scan student QR)'],
                ['Absence alerts to parents', 'Automatic — if enabled in Settings'],
                ['Monthly reports & percentages', 'Attendance → Reports'],
            ]],
            ['note', 'info', 'When enabled, a parent is notified the same day their child is marked absent — one of several ways Shikshara keeps families informed without extra work.'],
        ]],
        ['id' => 'exams', 'title' => 'Examinations & Grading', 'blocks' => [
            ['p', 'Create exams, enter marks, and publish results. Grades are computed from the grading system you configured in setup.'],
            ['steps', [
                '<b>Create an exam</b> — name it, choose the term/category and subjects.',
                '<b>Enter marks</b> — teachers or admins fill the marks register per subject.',
                '<b>Review</b> — check totals, grades and pass/fail against your rules.',
                '<b>Publish</b> — results become visible to students and parents.',
            ]],
            ['note', 'success', 'Nothing is visible to families until you <b>publish</b>. You control exactly when results go live.'],
        ]],
        ['id' => 'fees-finance', 'title' => 'Fees & Finance', 'blocks' => [
            ['p', 'Define fee structures, assign them to classes or students, collect payments, and track dues. Online payment is supported through <b>Khalti</b> (Nepal) and <b>Stripe</b> (international).'],
            ['table', ['Task', 'Where'], [
                ['Create fee heads & structures', 'Finance → Fee Structure'],
                ['Assign fees to students', 'Finance → Assign / by class'],
                ['Collect a payment', 'Finance → Collect (cash or online)'],
                ['Track overdue dues', 'Finance → Reports / Dues'],
                ['Payroll & payslips', 'Finance → Payroll'],
            ]],
            ['note', 'tip', 'Online payments reconcile automatically: when a parent pays via Khalti or Stripe, the receipt and ledger update without manual entry.'],
        ]],
        ['id' => 'timetable', 'title' => 'Timetable', 'blocks' => [
            ['p', 'Build class timetables by assigning subjects and teachers to periods. The Smart Timetable helper checks teacher availability so you avoid clashes. Students and teachers see their timetable in the portal and mobile app.'],
            ['note', 'info', 'If a teacher is absent, mark a substitution so the day\'s timetable stays accurate for everyone viewing it.'],
        ]],
        ['id' => 'communication', 'title' => 'Communication', 'blocks' => [
            ['table', ['Channel', 'Use it for', 'Reaches'], [
                ['Notices', 'Announcements, circulars, events', 'Chosen audiences (admins, staff, students, parents)'],
                ['Notifications', 'In-app bell alerts for school events', 'Staff in the panel; everyone on mobile'],
                ['Chat', 'Direct 1:1 messaging (plan feature)', 'Staff & families'],
                ['WhatsApp Bot', 'Automated replies & broadcasts (plan feature)', 'Parents on WhatsApp'],
                ['Email / SMS', 'Reminders & alerts', 'Configurable per event'],
            ]],
            ['note', 'tip', 'For AI-drafted notices, website copy and caring family messages, see the <b>AI Suite User Guide</b> — all of it follows "the AI suggests, you approve".'],
        ]],
        ['id' => 'operations', 'title' => 'Operations — Library, Transport, Hostel, Visitors', 'blocks' => [
            ['table', ['Module', 'What it manages'], [
                ['Library', 'Catalogue, issue & return books, fines, member holdings'],
                ['Transport', 'Bus routes and student assignments'],
                ['Hostel', 'Rooms, allocations and occupancy'],
                ['Visitors', 'Front-desk gate pass: check-in, purpose, check-out'],
            ]],
            ['note', 'info', 'These modules appear only if your <b>plan</b> includes them. Missing a module? It is a plan setting, not a fault — see the last section.'],
        ]],
        ['id' => 'website', 'title' => 'Website & Public Content', 'blocks' => [
            ['p', 'Shikshara can power your public school website. Manage news posts, photo galleries, page hero banners and admission enquiries from the <b>Website</b> section — and let the AI draft news and announcements for you.'],
            ['table', ['Task', 'Where'], [
                ['Publish news / events', 'Website → News'],
                ['Photo galleries', 'Website → Galleries'],
                ['Page banners', 'Website → Heroes'],
                ['AI-drafted content', 'Website → AI Website Content'],
            ]],
        ]],
        ['id' => 'settings-support', 'title' => 'Settings, Plans & Support', 'blocks' => [
            ['p', '<b>Settings worth knowing</b>'],
            ['bullets', [
                '<b>Security:</b> login attempt limits, session timeout, and two-factor authentication for admins.',
                '<b>Attendance & grading defaults</b>, calendar system, and admission defaults.',
                '<b>Profile photo and admission number rules</b> to match your school\'s conventions.',
            ]],
            ['p', '<b>Plans & features</b> — your subscription plan (Free, Lite, Pro, Max) decides which modules and AI features are available. Upgrading unlocks more — no reinstall, features simply appear.'],
            ['note', 'success', '<b>Need help?</b> From Settings you can raise a support request. With your consent, a Shikshara support agent can securely enter your panel to assist — time-limited and fully logged, so you always stay in control.'],
        ]],
    ],
];
