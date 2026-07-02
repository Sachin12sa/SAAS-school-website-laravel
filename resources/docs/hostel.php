<?php

/* Hostel Module — transcribed from Documantation/MODULES/hostel_user_guide.py */

return [
    'intro' => 'The Hostel module manages residential buildings, rooms, which student stays where, in/out gate passes, attendance, discipline violations with fines, and hostel rules. It is enabled by the <b>Hostel</b> add-on. This guide covers the admin/warden side and the student\'s <b>My Hostel</b> view.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview & Setup Order', 'blocks' => [
            ['steps', [
                '<b>Create hostels</b> — add each residential building (boys/girls, capacity, warden).',
                '<b>Add rooms</b> — define rooms with their bed capacity.',
                '<b>Allot residents</b> — place each boarding student into a room.',
                '<b>Run it daily</b> — mark attendance, issue gate passes, log violations, publish rules.',
            ]],
            ['note', 'info', 'A student sees <b>My Hostel</b> only when they have an <b>Active</b> allotment. Vacated/never-allotted students never see the menu.'],
        ]],
        ['id' => 'hostels-rooms', 'title' => 'Hostels & Rooms', 'blocks' => [
            ['steps', [
                '<b>Hostels</b> — Hostel → Hostels. Add each building with its type and capacity.',
                '<b>Rooms</b> — Hostel → Rooms. Add rooms under a hostel with the number of beds — capacity drives occupancy tracking and the occupancy report.',
            ]],
            ['note', 'tip', '<b>Occupancy at a glance:</b> room capacity lets the dashboard and the Hostel Occupancy report show free vs filled beds, so you never over-allot a room.'],
        ]],
        ['id' => 'allotment', 'title' => 'Allotment, Vacate & Transfer', 'blocks' => [
            ['steps', [
                '<b>Allot a room</b> — Hostel → Allotments → allot a student to a room. The allotment becomes <b>Active</b> and the student sees My Hostel.',
                '<b>Transfer</b> — move a resident to a different room without losing their history.',
                '<b>Vacate</b> — when a student leaves, vacate the allotment: the bed frees up and their My Hostel page disappears.',
            ]],
        ]],
        ['id' => 'attendance', 'title' => 'Hostel Attendance', 'blocks' => [
            ['p', 'Hostel → <b>Attendance</b> records nightly roll-call for residents, so the warden has a dated record of who was present in the hostel.'],
        ]],
        ['id' => 'gate-passes', 'title' => 'Gate Passes', 'blocks' => [
            ['steps', [
                '<b>Issue a gate pass</b> — Hostel → Gate Passes. Record a resident leaving the premises: reason, time out, expected return.',
                '<b>Mark return</b> — when they come back, mark the pass <b>returned</b>. Open passes show who is currently out.',
            ]],
            ['note', 'tip', 'Gate passes give you an auditable in/out log — important for student safety and for answering parent queries about when their child left and returned.'],
        ]],
        ['id' => 'violations', 'title' => 'Violations & Fines', 'blocks' => [
            ['steps', [
                '<b>Log a violation</b> — Hostel → Violations. Record a rule breach with an optional fine.',
                '<b>Collect the fine</b> — collect the fine against the student; it posts like other collections.',
                '<b>Waive if appropriate</b> — request a fine <b>waiver</b> instead of collecting, where the warden decides it should be excused.',
            ]],
        ]],
        ['id' => 'rules', 'title' => 'Rules', 'blocks' => [
            ['p', 'Hostel → <b>Rules</b> lets you publish the hostel rulebook residents are expected to follow, keeping expectations clear and consistent.'],
        ]],
        ['id' => 'student-view', 'title' => 'What the Student Sees', 'blocks' => [
            ['p', 'A resident with an active allotment sees <b>My Hostel</b> showing their hostel and room. Students without an allotment do not see the menu at all.'],
            ['note', 'success', 'Like Transport, the Hostel menu is hidden for students who are not allotted — the student portal only shows modules they actually belong to.'],
        ]],
    ],
];
