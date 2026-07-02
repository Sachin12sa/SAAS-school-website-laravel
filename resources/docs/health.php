<?php

/* Health Module — transcribed from Documantation/MODULES/health_user_guide.py */

return [
    'intro' => 'The Health module is the school clinic\'s record system: walk-in clinic visits, each student\'s and staff member\'s health record, and a vaccination schedule. It is enabled by the <b>Health</b> add-on. This guide covers the clinic/admin side and the student\'s <b>My Health</b> view.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview', 'blocks' => [
            ['p', 'Open <b>Health</b> from the admin menu. The dashboard summarises recent clinic activity and upcoming vaccinations. The module has four areas: clinic visits, student records, staff records, and the vaccination schedule.'],
            ['note', 'info', 'A student sees <b>My Health</b> only when they have a health <b>record</b>. Students with no record do not see the menu.'],
        ]],
        ['id' => 'clinic-visits', 'title' => 'Clinic Visits', 'blocks' => [
            ['steps', [
                '<b>Log a visit</b> — Health → Clinic. Record who came in, the complaint, treatment given and any medicine.',
                '<b>Update</b> — edit an open visit as treatment progresses.',
                '<b>Discharge</b> — mark the visit <b>discharged</b> when the student/staff member leaves the clinic, closing the record.',
            ]],
            ['note', 'tip', '<b>A running clinic log:</b> every visit is dated and attributed, giving the school a complete clinic history — useful for recurring conditions and for informing parents.'],
        ]],
        ['id' => 'student-records', 'title' => 'Student Health Records', 'blocks' => [
            ['steps', [
                '<b>Open the records list</b> — Health → Students.',
                '<b>Edit a record</b> — record blood group, allergies, chronic conditions, emergency contact and notes.',
                '<b>Save</b> — the record now backs that student\'s My Health page and is on hand during a clinic visit.',
            ]],
            ['note', 'tip', 'Creating a student health record is also what makes <b>My Health</b> appear for that student — keep records current for the children who need them.'],
        ]],
        ['id' => 'staff-records', 'title' => 'Staff Health Records', 'blocks' => [
            ['p', 'Health → <b>Staff</b> keeps the same kind of record for employees — blood group, conditions and emergency contacts — so the clinic can respond appropriately for staff as well as students.'],
        ]],
        ['id' => 'vaccinations', 'title' => 'Vaccinations', 'blocks' => [
            ['steps', [
                '<b>Schedule a vaccine</b> — Health → Vaccinations. Add a vaccination drive/record for the relevant students.',
                '<b>Mark given</b> — when administered, mark each record <b>given</b> with the date.',
                '<b>Skip with reason</b> — if a student does not receive it, mark it <b>skipped</b> so the record is honest and complete.',
            ]],
        ]],
        ['id' => 'student-view', 'title' => 'What the Student Sees', 'blocks' => [
            ['p', 'A student with a health record sees <b>My Health</b> showing their own health information and clinic history. Students without a record do not see the menu.'],
        ]],
        ['id' => 'privacy', 'title' => 'Privacy Notes', 'blocks' => [
            ['note', 'warning', 'Health information is sensitive. Only admins and clinic/health staff manage records; a student sees only their own. Treat the data accordingly and keep emergency contacts accurate — they matter most when something goes wrong.'],
        ]],
    ],
];
