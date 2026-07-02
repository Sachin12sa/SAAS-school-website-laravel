<?php

/* Higher Education Mode — transcribed from Documantation/USER/higher_education_guide.py */

return [
    'intro' => 'Shikshara runs <b>two academic models</b> from one platform. A school organises students into <b>classes and sections</b>. A college or campus organises them into <b>programs, levels/semesters and batches</b>. This guide explains Higher Education (HE) mode: how to build your academic structure, enrol students, take subject-wise attendance, compute GPA, bill HE fees, and promote batches — and the one structural difference every HE admin must understand.',
    'sections' => [
        ['id' => 'school-vs-he', 'title' => 'School Mode vs Higher Education Mode', 'blocks' => [
            ['p', 'HE mode is enabled by the <b>Higher Education</b> feature on your plan. When on, an extra <b>Higher Education</b> area appears in the admin menu, and HE-specific screens (attendance, exam schedule, fee structure, promotion) become available.'],
            ['table', ['School mode', 'Higher Education mode'], [
                ['Class → Section', 'Faculty → Program → Level/Semester → Batch → Section'],
                ['Student has a class & section', 'Student has a program enrolment & level, not a class'],
                ['Subjects assigned per class', 'Subjects assigned per program level'],
                ['Daily/class attendance', 'Subject-wise attendance'],
                ['Marks & grades', 'Marks, credit hours & GPA'],
            ]],
            ['note', 'warning', '<b>The key difference:</b> HE students have <b>no class</b>. They belong to a program and level instead. This is by design — but it means HE students do not appear in class-based screens. Use the HE screens for them (see the FAQ section).'],
        ]],
        ['id' => 'academic-structure', 'title' => 'Building Your Academic Structure', 'blocks' => [
            ['p', 'Open <b>Higher Education</b> in the admin menu and build top-down:'],
            ['steps', [
                '<b>Faculties</b> — Higher Education → Faculties. Create your faculties (e.g. Management, Science, Humanities). A faculty groups related programs.',
                '<b>Programs</b> — Higher Education → Programs. Add each program (e.g. BBS, BSc CSIT, +2 Science) under a faculty, with its duration and structure.',
                '<b>Levels / Semesters</b> — inside a program, define its <b>levels</b> (years) or <b>semesters</b>. Use <b>Regenerate Levels</b> to auto-create them from the program duration, then fine-tune.',
                '<b>Batches</b> — Higher Education → Batches. A batch is an intake cohort (e.g. <i>2024 Entry</i>) moving through the program together.',
                '<b>Sections</b> — split a large batch into sections if needed (managed via the HE section screens).',
            ]],
            ['note', 'tip', '<b>Why this hierarchy?</b> It mirrors how Nepali colleges actually run: a student is admitted to a program in a batch, studies a set of subjects each semester/level, and is promoted level by level until graduation.'],
        ]],
        ['id' => 'subjects', 'title' => 'Subjects & the Subject Library', 'blocks' => [
            ['p', 'Open <b>Higher Education → Subjects</b>. Subjects in HE are tied to a program level and carry credit hours.'],
            ['steps', [
                '<b>Add subjects</b> — create subjects for a level, or use <b>Assign from Library</b> to pull standard subjects from the shared subject library instead of typing each one.',
                '<b>Attach to a program</b> — from a program, open its Subjects tab to choose which subjects belong to each level; this defines the curriculum students study.',
                '<b>Filter by level</b> — use the by-level view to confirm each semester\'s subject list is complete before classes begin.',
            ]],
        ]],
        ['id' => 'enrolling', 'title' => 'Enrolling Students', 'blocks' => [
            ['p', 'Enrolment connects a student to a program, batch and level. Open <b>Higher Education → Enrollments</b>.'],
            ['steps', [
                '<b>Create a program enrolment</b> — choose the student, program and batch. This is the student\'s home in HE mode (replacing class+section).',
                '<b>Set the current level</b> — open the enrolment\'s <b>Levels</b> to record which level/semester the student is currently in, and their status.',
                '<b>Mass update</b> — use <b>Mass Update</b> to move or update many enrolments at once; handy at admission or session rollover.',
                '<b>Subject enrolment</b> — students are enrolled into the subjects of their level, which drives their attendance, exams and GPA.',
            ]],
            ['note', 'tip', 'A student must have an active program enrolment + current level to appear in HE attendance, exams and fee screens. An admitted student with no enrolment will look "missing" — enrol them first.'],
        ]],
        ['id' => 'subject-attendance', 'title' => 'Subject-wise Attendance', 'blocks' => [
            ['p', 'HE attendance is taken <b>per subject</b>, not once per day — because students attend different subjects in different periods. Open <b>Attendance → HE Subject</b>.'],
            ['steps', [
                '<b>Pick program, level, batch & subject</b> — the filter row narrows to exactly the class sitting that subject.',
                '<b>Mark attendance</b> — mark each enrolled student present/absent/late for that subject session, then save.',
                '<b>Review the summary</b> — the HE subject summary shows each student\'s attendance percentage per subject, used for exam eligibility.',
            ]],
            ['note', 'success', 'Subject-wise attendance is what makes "75% attendance to sit the exam" rules enforceable — the summary gives you the per-subject percentage automatically.'],
        ]],
        ['id' => 'exams-gpa', 'title' => 'Exams, Results & GPA', 'blocks' => [
            ['p', 'HE exams are scheduled per program level. Open <b>Examination → HE Exam Schedule</b> to set up exams, then enter marks as usual. Because HE subjects carry <b>credit hours</b>, Shikshara computes a credit-weighted <b>GPA</b> rather than a simple percentage.'],
            ['note', 'info', '<b>GPA, not just marks:</b> each subject\'s grade is weighted by its credit hours to produce the semester/level GPA and an overall CGPA — the standard college result format.'],
        ]],
        ['id' => 'he-fees', 'title' => 'Higher Education Fees', 'blocks' => [
            ['p', 'HE billing uses its own structure because amounts depend on program and level, not school class. Open <b>Finance → HE Fee Structure</b>.'],
            ['steps', [
                '<b>Set amounts per Program + Level</b> — enter what each level of each program is charged, then save.',
                '<b>Open the Invoice Hub</b> — HE Fee Structure → Invoice Hub to preview who will be billed.',
                '<b>Bulk generate invoices</b> — generate invoices for a program/level/batch in one click; collection, receipts and reports then work exactly like school fees.',
            ]],
            ['note', 'info', 'Everything downstream of the invoice (payments, receipts, discounts, reports, online Khalti payment) is shared with the main fee system — only the <b>structure</b> differs. See the Fee Management guide.'],
        ]],
        ['id' => 'promotion', 'title' => 'Promoting Students (Level Progression)', 'blocks' => [
            ['p', 'At the end of a semester/level, move students up. Open <b>Academic → HE Promotion</b>.'],
            ['steps', [
                '<b>Preview</b> — choose the program/batch and preview who is eligible to move to the next level.',
                '<b>Run promotion</b> — confirm to advance the selected students\' current level in bulk; the HE equivalent of class promotion.',
                '<b>Repeat per batch</b> — promote each batch as its level completes; the system keeps each student\'s progression consistent.',
            ]],
            ['note', 'tip', 'Promotion changes a student\'s <b>current level</b>, not their program/batch. A graduating batch is completed rather than promoted further.'],
        ]],
        ['id' => 'faq-gotchas', 'title' => 'FAQ & Common Gotchas', 'blocks' => [
            ['p', '<b>Q: My HE students do not show up in the class lists / class attendance.</b>'],
            ['note', 'warning', 'Correct — HE students have <b>no class</b>. They live under Program → Level, so use the <b>Higher Education</b> and <b>HE Subject Attendance</b> screens for them, not the school class screens.'],
            ['p', '<b>Q: A student is admitted but missing from HE attendance/exams.</b>'],
            ['note', 'info', 'They need an active <b>program enrolment with a current level</b>. Create the enrolment (Higher Education → Enrollments) and set the level, then they appear.'],
            ['p', '<b>Q: Why is there a separate HE fee structure?</b>'],
            ['note', 'info', 'HE fees depend on program + level, not school class. Set amounts in Finance → HE Fee Structure; invoices and payments then behave like normal fees.'],
            ['p', '<b>Q: Can I run school classes and HE programs in the same school?</b>'],
            ['note', 'success', 'Yes — if both features are enabled, school classes and HE programs coexist. Each student belongs to one model (a class, or a program), and the right screens light up for each.'],
            ['p', '<b>Q: How is the result different from school?</b>'],
            ['note', 'info', 'HE shows a credit-weighted <b>GPA/CGPA</b> because subjects carry credit hours, whereas school results are percentage/grade based.'],
        ]],
    ],
];
