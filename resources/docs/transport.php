<?php

/* Transport Module — transcribed from Documantation/MODULES/transport_user_guide.py */

return [
    'intro' => 'The Transport module manages your school buses, the routes and stops they serve, which students ride which bus, daily bus attendance, transport fees, and vehicle maintenance. It is enabled by the <b>Transport</b> feature. This guide covers the admin side and what a student sees in <b>My Transport</b>.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview & Setup Order', 'blocks' => [
            ['p', 'Open <b>Transport</b> from the admin menu. Build it top-down:'],
            ['steps', [
                '<b>Add buses</b> — register each vehicle (number plate, capacity, driver).',
                '<b>Create routes & stops</b> — define each route and the stops along it with pick-up times.',
                '<b>Allot students</b> — assign each travelling student to a bus, route and stop.',
                '<b>Run it daily</b> — take bus attendance, collect transport fees, and log maintenance.',
            ]],
            ['note', 'info', 'A student only sees <b>My Transport</b> once they have an <b>active allotment</b>. No allotment = the menu item stays hidden for them.'],
        ]],
        ['id' => 'buses', 'title' => 'Buses', 'blocks' => [
            ['p', 'Transport → <b>Buses</b>. Add, edit or remove each vehicle. A bus record holds its identity (plate, capacity) and its driver, and is what routes and allotments attach to.'],
            ['note', 'tip', '<b>Capacity matters:</b> set each bus\'s capacity so you can see at a glance whether a route is over-subscribed before you allot more students to it.'],
        ]],
        ['id' => 'routes-stops', 'title' => 'Routes & Stops', 'blocks' => [
            ['steps', [
                '<b>Create a route</b> — Transport → Routes. Name the route and link the bus that serves it.',
                '<b>Add stops</b> — add each stop on the route with its location and pick-up/drop time. Stops are what students are allotted to.',
                '<b>Edit / reorder</b> — update or remove stops as the route changes through the year.',
            ]],
        ]],
        ['id' => 'allotments', 'title' => 'Allotting Students', 'blocks' => [
            ['p', 'Transport → <b>Allotments</b> is the link between a student and the bus they ride.'],
            ['steps', [
                '<b>Pick the student</b> — search and select a travelling student.',
                '<b>Choose bus, route & stop</b> — assign which bus, on which route, boarding at which stop.',
                '<b>Save</b> — the allotment is now active: the student immediately sees My Transport, and transport fees can be billed for them.',
                '<b>Remove when needed</b> — delete the allotment when a student stops using the bus; their My Transport page then disappears.',
            ]],
            ['note', 'tip', 'Allotment is what drives everything downstream — attendance lists, fee generation, and the student portal view all key off an <b>active</b> allotment.'],
        ]],
        ['id' => 'bus-attendance', 'title' => 'Bus Attendance', 'blocks' => [
            ['p', 'Transport → <b>Attendance</b> lets you mark who boarded the bus, so a parent knows their child got on safely. Pick the bus/route and mark each allotted student present or absent, then save.'],
        ]],
        ['id' => 'transport-fees', 'title' => 'Transport Fees', 'blocks' => [
            ['steps', [
                '<b>Generate invoices</b> — Transport → Finance → <b>Generate</b> creates transport fee invoices for allotted students.',
                '<b>Collect</b> — record payments against each student\'s transport fee; receipts work like the main fee system.',
                '<b>Report</b> — the transport-finance report (Reports → Transport Finance) shows collection vs outstanding for the module.',
            ]],
            ['note', 'info', 'Transport fees can also be collected from the central fee screen (Fee → Other → Transport). Either way they flow into the same finance reports.'],
        ]],
        ['id' => 'maintenance', 'title' => 'Maintenance', 'blocks' => [
            ['p', 'Transport → <b>Maintenance</b> logs servicing and repair for each bus — date, cost and notes — so you have a running vehicle history and the cost feeds your expense picture.'],
        ]],
        ['id' => 'student-view', 'title' => 'What the Student Sees', 'blocks' => [
            ['p', 'A student with an active allotment sees <b>My Transport</b> in their portal, showing their assigned bus, route and boarding stop with pick-up time.'],
            ['note', 'success', 'No active allotment? The student has no My Transport menu at all — Shikshara keeps the student sidebar minimal by hiding modules they are not part of.'],
        ]],
    ],
];
