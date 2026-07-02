<?php

/* Role Guides — transcribed from Documantation/ROLES/role_guides.py */

return [
    'intro' => 'Shikshara shows each person a different portal based on their <b>role</b>. This guide has one self-contained chapter per role — share the relevant section with each group. Every role sees only their own scope: a teacher sees their classes, a parent sees their children, a student sees themselves. The School Admin (covered in the Administrator Manual) has the full picture.',
    'sections' => [
        ['id' => 'how-roles-work', 'title' => 'How Roles Work', 'blocks' => [
            ['p', 'Each account has a single role. The role decides the menu, the pages, and the data a person can reach.'],
            ['table', ['Role', 'Who they are', 'Scope'], [
                ['School Admin', 'Runs the school', 'Everything (see Admin Manual)'],
                ['Teacher / Employee', 'Teaching & office staff', 'Only what their permissions grant'],
                ['Accountant', 'Handles money', 'Fees, payments, library fines'],
                ['Parent', 'Guardian', 'Their own children only'],
                ['Student', 'Learner', 'Themselves only'],
                ['Librarian', 'Runs the library', 'Library module (see Library guide)'],
            ]],
            ['note', 'info', 'Teachers are <b>permission-driven</b>: two teachers can see different menus depending on what the admin granted them (e.g. attendance only, vs attendance + marks + fees). If a teacher cannot see something in this guide, they simply were not granted it.'],
        ]],
        ['id' => 'teacher', 'title' => 'Teacher', 'blocks' => [
            ['p', 'Teachers and office staff share the admin portal but see only the sections their <b>access role</b> permits. Common teacher capabilities:'],
            ['table', ['Area', 'What a teacher can do (if permitted)'], [
                ['Students', 'View the student list / records for their classes; add or update where allowed.'],
                ['Attendance', 'Take daily or group attendance and view attendance reports.'],
                ['Marks & Results', 'Enter exam marks and submit results for their subjects.'],
                ['Homework', 'Assign homework to a class and review submissions.'],
                ['Routine / Timetable', 'See their teaching schedule; manage sections/subjects if granted.'],
                ['Fees', 'Collect fees and view fee reports (only if given finance permission).'],
                ['Library', 'Issue/return books if granted library access.'],
                ['Communication', 'Use chat, post notices, and send SMS where permitted.'],
                ['Quiz', 'View quiz analytics when the add-on is active and assigned.'],
            ]],
            ['note', 'tip', 'A teacher\'s sidebar shows their department and how many permissions they hold. They never see another school\'s data, and only the classes/subjects tied to them.'],
        ]],
        ['id' => 'accountant', 'title' => 'Accountant', 'blocks' => [
            ['p', 'The Accountant has a focused finance portal — money in, money out, and the reports that prove it.'],
            ['table', ['Area', 'What the accountant does'], [
                ['Dashboard', 'A finance-first home screen — today\'s collections and dues.'],
                ['Fee Collection', 'Record student fee payments and issue receipts.'],
                ['Payment Report', 'See what was collected, by whom, and when.'],
                ['Library Fines', 'Collect outstanding library fines.'],
                ['Communication', 'Message families about dues where enabled.'],
            ]],
            ['note', 'info', 'For the full fee/payroll/accounting workflow the accountant supports, see the dedicated <b>Fee Management</b>, <b>Payroll</b> and <b>Office Accounting</b> guides. Posting payroll and locking fiscal years stay with the admin.'],
        ]],
        ['id' => 'parent', 'title' => 'Parent', 'blocks' => [
            ['p', 'Parents get a read-mostly portal focused on their own child or children.'],
            ['table', ['Area', 'What a parent sees'], [
                ['My Children', 'Each child linked to the parent, with a profile and quick links.'],
                ['Notice Board', 'School notices relevant to the family.'],
                ['Services', 'Their child\'s Transport, Hostel and Health details (when those apply).'],
                ['Fees', 'Each child\'s dues and receipts; pay online where Khalti is enabled.'],
                ['Messages & Notifications', 'School communication and alerts.'],
                ['Account', 'Manage their own profile and password.'],
            ]],
            ['steps', [
                '<b>Sign in</b> — use the credentials the school issued for the parent account.',
                '<b>Pick a child</b> — if you have more than one child enrolled, choose between them from My Children.',
                '<b>Check fees, notices & attendance</b> — stay on top of dues, school news and your child\'s progress.',
            ]],
            ['note', 'success', 'A parent only ever sees their <b>own</b> children — never another family\'s data. Absence alerts are emailed to parents based on notification preferences.'],
        ]],
        ['id' => 'student', 'title' => 'Student', 'blocks' => [
            ['p', 'Students get a clean, minimal portal showing only what applies to them. Their class and section appear under their name in the sidebar.'],
            ['table', ['Area', 'What a student sees'], [
                ['Dashboard & Subjects', 'Their home screen and the subjects they take.'],
                ['Timetable & Exam Timetable', 'Their weekly schedule and upcoming exams.'],
                ['Exam Results', 'Published results for their class.'],
                ['Attendance', 'Their own attendance record.'],
                ['Homework / Assignments', 'What is due, plus what they have submitted.'],
                ['Fees', 'Their dues and receipts; pay online where enabled.'],
                ['Quiz', 'Practice, Competitions, Leaderboard & Analytics (Grades 1–10, grouped under one Quiz menu) when the add-on is active.'],
                ['Library', 'My Books and Library Fines.'],
                ['Transport / Hostel / Health', 'Shown only when the student is allotted/has a record.'],
                ['Messages, Notifications, Account', 'Communication, alerts and their own profile.'],
            ]],
            ['note', 'tip', 'The student menu is deliberately minimal: modules a student is not part of (Transport, Hostel, Health) stay hidden until the admin assigns them. Students see only their own data and a simplified notification panel (App/Push/Mail).'],
        ]],
    ],
];
