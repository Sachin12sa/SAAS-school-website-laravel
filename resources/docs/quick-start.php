<?php

/* Quick-Start & Onboarding — transcribed from Documantation/USER/quick_start_guide.py */

return [
    'intro' => 'New to Shikshara? This guide takes you from a fresh account to a running school in a single sitting. Follow the steps in order — each builds on the last. For the full detail on any module, see the <b>Administrator Manual</b>.',
    'sections' => [
        ['id' => 'before-you-start', 'title' => 'Before You Start', 'blocks' => [
            ['p', 'Sign in at your school\'s own address — <b>your-school.shikshara.com</b> — with the administrator account from registration. Keep these handy and the rest is quick:'],
            ['table', ['Have ready', 'Why'], [
                ['School logo + contact details', 'Branding on the panel, reports and website'],
                ['Your class/grade structure', 'To create classes and sections'],
                ['Subject list', 'For exams, marks and the timetable'],
                ['A student list (spreadsheet)', 'For one-click bulk import'],
                ['Staff names + roles', 'To invite teachers, accountant, librarian'],
            ]],
            ['note', 'tip', 'The whole core setup takes about <b>15 to 30 minutes</b>. You can always come back and refine — nothing here is permanent.'],
        ]],
        ['id' => 'school-profile', 'title' => 'Step 1 — School Profile & Branding', 'blocks' => [
            ['bullets', [
                'Open <b>Settings → School Profile</b> and enter your school name, address, phone and email.',
                'Upload your <b>logo</b> — it appears across the panel, on reports, and on your website.',
                'Set your <b>calendar system</b> (Bikram Sambat or Gregorian) so dates display the way your school expects.',
            ]],
            ['note', 'success', 'This information flows everywhere automatically — set it once and every report, receipt and page picks it up.'],
        ]],
        ['id' => 'sessions-classes', 'title' => 'Step 2 — Sessions, Classes & Subjects', 'blocks' => [
            ['p', 'Create these in order — they are the backbone everything attaches to.'],
            ['table', ['#', 'Create', 'Where'], [
                ['1', 'Academic Session (e.g. 2082)', 'Settings → Academic Session'],
                ['2', 'Classes & Sections', 'Academics → Classes'],
                ['3', 'Subjects', 'Academics → Subjects'],
            ]],
            ['note', 'warning', 'Make sure the new session is set as <b>current</b> — everything (admissions, attendance, fees, exams) is filed under the active session.'],
        ]],
        ['id' => 'grading-settings', 'title' => 'Step 3 — Grading & Key Settings', 'blocks' => [
            ['bullets', [
                '<b>Grading system:</b> choose how marks become grades on results (Settings → Grading).',
                '<b>Attendance:</b> pick whether parents are alerted on absence and how attendance is counted.',
                '<b>Security:</b> set the login attempt limit, session timeout, and — recommended — require two-factor sign-in for admins.',
                '<b>Admission defaults:</b> admission-number format and the default student password pattern.',
            ]],
        ]],
        ['id' => 'add-people', 'title' => 'Step 4 — Add Your People', 'blocks' => [
            ['p', '<b>Students</b>'],
            ['bullets', [
                '<b>Bulk import</b> from your spreadsheet via the <b>Import Hub</b> — the fastest way to add a whole school.',
                'Or add students one at a time under <b>Admission</b> (details, class/section, guardian).',
                'Each student gets a <b>Student ID</b> for signing in to the portal and mobile app.',
            ]],
            ['p', '<b>Staff</b>'],
            ['bullets', [
                'Add staff under <b>Staff / Employees</b> and assign a role — Shikshara grants the right access automatically.',
                'Assign teachers to their classes and subjects so attendance and marks route correctly.',
            ]],
            ['note', 'tip', 'Importing is the big time-saver. Get your spreadsheet columns close to the template and the Import Hub maps the rest for you.'],
        ]],
        ['id' => 'go-live', 'title' => 'Step 5 — Go Live', 'blocks' => [
            ['table', ['Do this', 'Result'], [
                ['Create fee structures & assign them', 'Start collecting fees (cash or online: Khalti / Stripe)'],
                ['Build the timetable', 'Students & teachers see their schedule'],
                ['Post a welcome notice', 'Families see it in the portal / app'],
                ['Share the mobile app + Student IDs', 'Parents and students get connected'],
            ]],
            ['note', 'success', 'You are now operational. Attendance, exams, fees and communication are all ready to use day to day.'],
        ]],
        ['id' => 'switch-on-ai', 'title' => 'Switch On AI (Optional)', 'blocks' => [
            ['p', 'On Pro and Max plans, give consent once (<b>Settings → AI</b>) to unlock the AI Copilot, Knowledge Base, Website Content generator and Smart Triggers. Remember the golden rule: <b>the AI suggests, you approve</b> — nothing is ever sent or published on its own. Full detail is in the <b>AI Suite User Guide</b>.'],
        ]],
        ['id' => 'first-week-checklist', 'title' => 'Your First-Week Checklist', 'blocks' => [
            ['steps', [
                'School profile, logo and calendar set.',
                'Current academic session, classes, sections and subjects created.',
                'Grading, attendance and security settings reviewed.',
                'Students imported; staff invited and assigned to classes.',
                'Fee structures created; first payment tested.',
                'Timetable built; first notice posted.',
                'Mobile app shared with families; a few logins confirmed.',
                '(Optional) AI consent given and a Knowledge Base entry added.',
            ]],
            ['note', 'info', '<b>Need a hand?</b> Raise a support request from Settings. With your consent, a Shikshara agent can securely and temporarily enter your panel to help — always time-limited and logged.'],
        ]],
    ],
];
