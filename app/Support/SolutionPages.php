<?php

namespace App\Support;

/**
 * SolutionPages — SEO cornerstone content for query-targeted marketing pages
 * (/solutions/{slug}). Each entry targets a distinct search cluster that
 * schools in Nepal actually type into Google, with genuine, substantial copy
 * (Google ranks helpful, distinct content — not thin or duplicated pages).
 *
 * Rendered by central.landing_solution with full SEO meta + FAQ structured
 * data, and enumerated in the sitemap so Google can discover every page.
 */
class SolutionPages
{
    /**
     * @return array<string, array> keyed by slug
     */
    public static function all(): array
    {
        return [
            'school-management-software-nepal' => [
                'keyword'     => 'School Management Software in Nepal',
                'title'       => 'School Management Software in Nepal | Shikshara',
                'meta'        => 'Shikshara is a complete, AI-assisted school management software built for schools in Nepal — attendance, fees, exams, NEB results, payroll, notices and a free school website in one system.',
                'h1'          => 'School Management Software Built for Nepal',
                'intro'       => 'Shikshara is a complete, cloud-based school management software made for schools in Nepal. From admissions and attendance to fees, exams, NEB results, payroll and parent communication, every part of your school runs from one connected system — with AI woven into daily work and a free public school website included.',
                'sections'    => [
                    ['Everything your school runs on, in one place', 'Stop juggling separate registers, spreadsheets and apps. Shikshara brings student records, attendance, fee collection, exams and results, staff payroll, notices and your school website into a single connected platform. Data flows automatically between modules — mark attendance once and it shows on the parent app, the report card and the analytics dashboard.'],
                    ['Made for the Nepali school context', 'Shikshara speaks your context: Bikram Sambat (B.S.) dates everywhere, NEB and SEE grading with GPA and letter grades, the CDC 2083 continuous assessment system for classes 1–5, Khalti and eSewa-friendly fee collection, and SMS in Nepali. It fits community, private and institutional schools alike.'],
                    ['Fees, without the leakage', 'Generate invoices, collect online or at the desk, apply discounts and late fees, and see exactly who has paid and who is overdue — in real time. Parents get automatic reminders; you get a clean ledger and daily collection reports instead of a pile of receipts.'],
                    ['Exams and results the way boards expect', 'Build exams, enter marks with live grading, generate SEE-style grade sheets and printable marksheets, rank students, and publish results to the parent and student portals — all following the NEB grading your school uses.'],
                    ['AI that saves your staff hours', 'Draft notices, generate report-card remarks, answer parent questions and surface at-risk students — the built-in AI copilot helps your office and teachers do more in less time, without extra software.'],
                ],
                'benefits'    => ['Attendance with QR + parent alerts', 'Online fee collection + reminders', 'NEB / SEE results + marksheets', 'CDC 2083 continuous assessment', 'Staff payroll + HR', 'Free public school website', 'Parent & student mobile app', 'Bikram Sambat dates throughout'],
                'faqs'        => [
                    ['Is Shikshara suitable for schools in Nepal?', 'Yes. Shikshara is purpose-built for Nepal — Bikram Sambat dates, NEB/SEE grading, the CDC 2083 continuous assessment system, Nepali SMS, and local payment options are all built in.'],
                    ['Do we need to install anything?', 'No. Shikshara is cloud-based — you use it from any browser, and parents and students use the mobile app. There is nothing to install or maintain on a server at your school.'],
                    ['Can we try it before paying?', 'Yes. You can register your school and start on a free plan, or request a live demo. You only move to a paid plan when you are ready.'],
                    ['Does it work for small schools?', 'Yes. Whether you have 80 students or 8,000, Shikshara scales with you, and you only enable the modules you need.'],
                ],
            ],

            'school-fee-management-software-nepal' => [
                'keyword'     => 'School Fee Management Software Nepal',
                'title'       => 'School Fee Management & Online Fee Collection — Nepal | Shikshara',
                'meta'        => 'Collect school fees online and at the desk, send automatic reminders, track dues in real time and get clean ledgers. Fee management software built for schools in Nepal.',
                'h1'          => 'School Fee Management & Online Fee Collection for Nepal',
                'intro'       => 'Shikshara’s fee management makes school collections simple and transparent. Generate invoices, collect online or at the front desk, apply discounts and late fees, send automatic reminders, and always know exactly who owes what — no more lost receipts or guesswork at month-end.',
                'sections'    => [
                    ['Invoice, collect, reconcile — in one flow', 'Create fee structures per class, generate invoices in bulk, and collect payments online or at the desk. Every payment updates the student ledger instantly, so your accounts are always reconciled.'],
                    ['Automatic reminders that actually get paid', 'Overdue fees trigger automatic SMS and app reminders to parents, so you spend less time chasing and more time teaching. You can see overdue totals and per-student dues at a glance.'],
                    ['Discounts, scholarships and late fees', 'Apply sibling discounts, scholarships or one-off concessions, and set late-fee rules that apply automatically after the due date — all recorded with reasons for a clean audit trail.'],
                    ['Reports your accountant will love', 'Daily collection, outstanding dues, class-wise and period-wise reports export in a click. Board meetings and audits become a matter of pulling a report, not rebuilding a spreadsheet.'],
                ],
                'benefits'    => ['Online + desk collection', 'Automatic overdue reminders', 'Sibling & scholarship discounts', 'Late-fee automation', 'Real-time dues tracking', 'Daily collection reports', 'Per-student fee ledger', 'Parent app receipts'],
                'faqs'        => [
                    ['Can parents pay fees online?', 'Yes. Parents can pay from the app or a payment link, and the payment reflects instantly in the school ledger with a receipt.'],
                    ['Can we still collect cash at the desk?', 'Absolutely. Desk collection is fully supported and recorded the same way, so your ledger stays complete whether payment is online or in person.'],
                    ['Does it handle discounts and late fees?', 'Yes — sibling discounts, scholarships, concessions and automatic late fees are all supported with reasons recorded for audit.'],
                    ['Can we see who has not paid?', 'Yes. Overdue students and total outstanding amounts are shown in real time, and reminders can be sent automatically.'],
                ],
            ],

            'student-attendance-system-nepal' => [
                'keyword'     => 'Student Attendance System Nepal',
                'title'       => 'Student Attendance System with QR & Parent Alerts — Nepal | Shikshara',
                'meta'        => 'Take daily and subject-wise student attendance in seconds, notify parents automatically, and see attendance trends. Attendance system built for schools in Nepal.',
                'h1'          => 'Student Attendance System with Parent Alerts',
                'intro'       => 'Shikshara makes attendance fast and trustworthy. Mark daily or subject-wise attendance in seconds, and parents are notified automatically when their child is absent — building trust and safety without extra work for your staff.',
                'sections'    => [
                    ['Attendance in seconds, not minutes', 'Teachers mark a whole class in one screen — present, absent, late or half-day — from any device. QR-based attendance is available for faster, tamper-resistant marking.'],
                    ['Parents notified automatically', 'When a student is marked absent, parents get an automatic alert on the app or by SMS. No phone calls, no uncertainty — just immediate, reliable communication.'],
                    ['Daily and subject-wise', 'Track homeroom attendance and, where you need it, subject-wise attendance for higher classes — all rolling up into clean monthly summaries and percentages.'],
                    ['Trends you can act on', 'Attendance percentages, chronic-absence flags and class comparisons are calculated for you, so you can spot problems early and support students before they fall behind.'],
                ],
                'benefits'    => ['One-screen class marking', 'QR attendance option', 'Automatic parent alerts', 'Daily + subject-wise', 'Monthly % summaries', 'Chronic-absence flags', 'Works on any device', 'Nepali SMS support'],
                'faqs'        => [
                    ['How are parents notified of absence?', 'Automatically — by app notification and/or SMS the moment a student is marked absent, in Nepali or English.'],
                    ['Is QR attendance supported?', 'Yes. QR-based attendance is available for faster and tamper-resistant marking, in addition to the standard one-screen method.'],
                    ['Can we track subject-wise attendance?', 'Yes. Higher classes can use subject-wise attendance while lower classes use daily homeroom attendance — both roll up into the same reports.'],
                    ['Does it calculate attendance percentages?', 'Yes. Monthly percentages, summaries and low-attendance flags are calculated automatically for every student and class.'],
                ],
            ],

            'neb-see-result-marksheet-software' => [
                'keyword'     => 'NEB SEE Result & Marksheet Software',
                'title'       => 'NEB / SEE Result & Marksheet Software for Schools | Shikshara',
                'meta'        => 'Build exams, enter marks with live grading, generate SEE-style grade sheets and NEB marksheets, rank students and publish results to parents. Result software for schools in Nepal.',
                'h1'          => 'NEB / SEE Result & Marksheet Software',
                'intro'       => 'Shikshara handles the whole exam cycle the way Nepali boards expect — build exams, enter marks with live grading, generate SEE-style grade sheets and printable NEB marksheets, rank the class, and publish results to the parent and student portals.',
                'sections'    => [
                    ['Your grading system, exactly', 'Set full marks and pass marks per subject with theory and practical splits, choose your NEB letter-grade scale and GPA method, and Shikshara grades every student consistently — including a custom grading-system builder if your school uses its own scale.'],
                    ['Marks entry that catches mistakes', 'Enter marks in a fast grid with live grade preview, out-of-range warnings and lock-after-submit. Pull continuous-assessment (CAS) marks in automatically where you use them.'],
                    ['Grade sheets, marksheets and ledgers', 'Generate SEE-style grade sheets, printable marksheets, class result ledgers, top-10 lists, failure lists and result analysis — the documents your school actually prints and pins to the board.'],
                    ['Publish results to parents instantly', 'When you are ready, publish results and parents and students see their grades, GPA and rank on the app the same moment — no printing queue required.'],
                ],
                'benefits'    => ['NEB letter grades + GPA', 'Theory / practical full & pass marks', 'Live grading marks entry', 'SEE-style grade sheets', 'Printable marksheets', 'Class ledger + top-10 + failures', 'CDC 2083 continuous assessment', 'Publish results to parents'],
                'faqs'        => [
                    ['Does it follow NEB / SEE grading?', 'Yes. NEB letter grades (A+ to NG), grade points and GPA are built in, and you can configure your own grading system if needed.'],
                    ['Can it produce printable marksheets?', 'Yes. SEE-style grade sheets and printable marksheets, along with class ledgers, top-10 and failure lists, are all generated for you.'],
                    ['Does it support continuous assessment (CAS)?', 'Yes. The CDC 2083 continuous assessment system for classes 1–5 is supported, and CAS marks can feed into exam results where you use them.'],
                    ['Can parents see results online?', 'Yes. Once you publish, parents and students see grades, GPA and rank instantly on the mobile app.'],
                ],
            ],
        ];
    }

    public static function find(string $slug): ?array
    {
        $page = self::all()[$slug] ?? null;

        return $page ? $page + ['slug' => $slug] : null;
    }

    /** All slugs — for the sitemap + internal links. */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    /** Compact list (slug + keyword) for nav/footer link blocks. */
    public static function index(): array
    {
        return array_map(
            fn ($slug, $page) => ['slug' => $slug, 'keyword' => $page['keyword']],
            array_keys(self::all()),
            array_values(self::all()),
        );
    }
}
