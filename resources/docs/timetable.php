<?php

/* Timetable & Conflict Detection — transcribed from Documantation/USER/timetable_guide.py */

return [
    'intro' => 'This guide is for school administrators. It explains how to build class timetables, how to copy a day\'s schedule across the week, how the <b>Smart Timetable</b> setup speeds everything up, and — most importantly — <b>what every conflict message means and how to fix it</b>. Shikshara checks each timetable for clashes before it saves, so one teacher is never double-booked and one room is never used twice at once.',
    'sections' => [
        ['id' => 'before-you-build', 'title' => 'Before You Build a Timetable', 'blocks' => [
            ['p', 'The timetable screen places <b>subjects into time periods</b> for one class on one day. For it to work, these must already exist:'],
            ['table', ['You need', 'Where to set it up'], [
                ['Classes & sections', 'Academic → Classes / Sections'],
                ['Subjects assigned to the class', 'Academic → Class Subjects'],
                ['Teachers (active staff)', 'Human Resource → Staff'],
                ['(Optional) Period template & rooms', 'Smart Timetable → Setup'],
                ['(Optional) Teacher availability', 'Smart Timetable → Setup / Staff Availability'],
            ]],
            ['note', 'tip', '<b>You do NOT need to fill in teacher availability.</b> If a teacher has no availability set for a day, the system assumes they are <b>free</b>. Availability is only a restriction <i>when you choose to set one</i>.'],
        ]],
        ['id' => 'building-a-day', 'title' => 'Building a Day, Step by Step', 'blocks' => [
            ['steps', [
                '<b>Open Class Timetable</b> — pick the <b>Class</b>, <b>Section</b> and <b>Week day</b> at the top; the rows appear only after class and day are chosen.',
                '<b>Add periods</b> — three ways: <b>Load Period Template</b> (from Smart Setup — fastest); <b>Add More / Add Break</b> by hand; or <b>Set Parameters</b> (start + duration + interval) then Apply to auto-fill times.',
                '<b>Fill each teaching row</b> — choose a <b>Subject</b>, a <b>Teacher</b>, and the <b>Start/End time</b>. Room is optional.',
                '<b>Add recess rows</b> — tick <b>Break</b> and give it a title (e.g. "Tiffin"). Breaks need no subject or teacher.',
                '<b>Save</b> — saving <b>replaces</b> all existing periods for that class + section + day; a clean overwrite, not an append.',
            ]],
        ]],
        ['id' => 'copy-a-day', 'title' => 'Copy a Day Across the Week', 'blocks' => [
            ['p', 'Most days run the same schedule, so you do not rebuild each one.'],
            ['steps', [
                '<b>Build one day</b> — create the schedule for, say, Sunday for the selected class + section.',
                '<b>Turn on "copy to other days"</b> — flip the switch <b>"Also copy this day\'s schedule to other days"</b> (off by default — you opt in each time).',
                '<b>Choose the days</b> — a popup lists every other day, all ticked. <b>Untick any day that differs</b> (e.g. Friday), then Confirm. Use Select all / Clear to toggle quickly.',
                '<b>Save</b> — the schedule saves to the current day and every day you picked. The confirmation says how many days were copied.',
            ]],
            ['note', 'warning', 'Copying <b>replaces</b> whatever was on those other days for this class + section, and copies to the <b>same section</b> only. Press Cancel or click outside the popup to back out without copying.'],
        ]],
        ['id' => 'smart-setup', 'title' => 'Smart Timetable Setup', 'blocks' => [
            ['p', 'The <b>Smart Timetable</b> module makes building faster and clash-checking smarter. Open <b>Smart Timetable → Setup</b>.'],
            ['table', ['Setup item', 'What it gives you'], [
                ['Operating Days', 'Which days your school runs — the timetable only offers those.'],
                ['Time Slots', 'A reusable period pattern (Period 1, Break, Period 2…). <b>Generate</b> creates slots from a start time + duration automatically.'],
                ['Classrooms', 'Physical rooms, so the system can detect room double-booking.'],
                ['Staff Availability', 'Optional per-teacher off-days, time windows and a daily period cap.'],
            ]],
            ['note', 'tip', '<b>Why bother with Smart Setup?</b> With time slots and rooms defined, you "Load Period Template" instead of typing times, and Shikshara can warn you when a room or teacher is already booked elsewhere — the cross-class conflict checks.'],
        ]],
        ['id' => 'how-conflicts-work', 'title' => 'How Conflict Detection Works', 'blocks' => [
            ['p', 'When you save, Shikshara validates the whole grid before writing anything. A red box appears at the top of the Add Schedule card and the affected rows are outlined in red. Each message names the period by its <b>time range</b> so you can find it. Checking happens in three layers:'],
            ['steps', [
                '<b>Row checks</b> — each row must have valid times (end after start) and — for teaching rows — a subject and teacher; breaks need a title.',
                '<b>Within-grid clashes</b> — no two overlapping periods in <i>this</i> grid may share a teacher or a room, and the class cannot have two periods at once.',
                '<b>Cross-class & availability</b> — the teacher/room must be free in <i>other</i> classes\' saved timetables at that time, and within any availability window you set.',
            ]],
            ['note', 'info', 'Cross-class clash checks (against <i>other</i> classes and rooms) run when your plan includes the <b>Timetable Conflicts</b> feature. Without it, only the basic row checks apply.'],
        ]],
        ['id' => 'conflict-messages', 'title' => 'Every Conflict Message & Its Fix', 'blocks' => [
            ['p', '<b>Form / row errors (caught before saving)</b>'],
            ['table', ['Message', 'Fix'], [
                ['Add at least one period before saving.', 'Add a row or load a template.'],
                ['Row N: start and end time are required.', 'Fill both time fields.'],
                ['Row N: end time must be after start time.', 'Correct the times (end after start).'],
                ['Row N: subject is required.', 'Pick a subject, or tick Break.'],
                ['Row N: teacher is required.', 'Pick a teacher.'],
                ['Row N: break title is required.', 'Type a title (e.g. "Lunch").'],
                ['Nothing was saved…', 'Each teaching row needs subject + start + end; breaks need a title.'],
            ]],
            ['p', '<b>Clashes — same teacher / room / class used twice</b>'],
            ['table', ['Message', 'Fix'], [
                ['Period A and Period B overlap and are given to the same teacher.', 'Change the teacher in one, or fix the times so they do not overlap.'],
                ['Period A and Period B overlap and use the same classroom/room.', 'Use a different room, or fix the overlapping times.'],
                ['Period A and Period B overlap in time.', 'The class has two periods at once — fix the overlapping times.'],
                ['&lt;Period&gt;: &lt;Teacher&gt; is already teaching &lt;class&gt; from HH:MM to HH:MM.', 'Teacher is busy in another class — pick a free teacher or change the time.'],
                ['&lt;Period&gt;: &lt;Room&gt; is already used by &lt;class&gt; from HH:MM to HH:MM.', 'Room is booked by another class — use another room or change the time.'],
            ]],
            ['p', '<b>Teacher availability (only when you configured it)</b>'],
            ['table', ['Message', 'Fix'], [
                ['… is marked unavailable on &lt;day&gt; in Staff Availability.', 'Pick another teacher, or edit their availability in Smart Timetable → Setup.'],
                ['… is only available from HH:MM on &lt;day&gt;, but this period starts earlier.', 'Move the period later, or widen their availability window.'],
                ['… is only available until HH:MM on &lt;day&gt;, but this period ends later.', 'Move the period earlier, or widen their availability window.'],
                ['… would have X periods on &lt;day&gt;, over their daily limit of Y.', 'Raise the limit in Staff Availability, or give a period to another teacher.'],
            ]],
            ['p', '<b>System errors</b>'],
            ['table', ['Message', 'Fix'], [
                ['Could not save the timetable: &lt;reason&gt;.', 'Read the reason shown; if unclear, share it with support.'],
                ['Could not reach the server (…).', 'Check your internet and click Save again.'],
            ]],
        ]],
        ['id' => 'teacher-availability', 'title' => 'Teacher Availability', 'blocks' => [
            ['p', 'Availability is <b>optional</b> and only ever <i>restricts</i> — it never auto-assigns. Set it under Smart Timetable → Setup / Staff Availability when a teacher has fixed off-days or hours.'],
            ['table', ['You can set', 'Effect'], [
                ['Off day', 'The teacher cannot be placed on that weekday — "marked unavailable" message.'],
                ['Available-from / until time', 'Periods outside that window are rejected with a clear reason.'],
                ['Daily period limit', 'Placing more periods than the cap triggers the "over daily limit" message.'],
            ]],
            ['note', 'tip', '<b>Remember:</b> a teacher with <b>no</b> availability set is treated as fully free. "Off day" only appears for restrictions <i>you</i> created — so if a teacher shows as off unexpectedly, check their availability.'],
        ]],
        ['id' => 'substitutions', 'title' => 'Substitutions, Exchanges & Workload', 'blocks' => [
            ['p', 'Smart Timetable also handles day-to-day disruptions and load balancing.'],
            ['table', ['Tool', 'Use it when'], [
                ['Substitutions', 'A teacher is absent. Smart Timetable → Substitutions finds <b>free teachers</b> for that slot so you can cover the class.'],
                ['Exchanges', 'Two teachers swap periods. Record the exchange so the timetable and records stay correct.'],
                ['Workload', 'Review how many periods each teacher carries and make adjustments to balance the load fairly.'],
            ]],
            ['note', 'tip', '<b>Find a free teacher instantly:</b> the substitutions screen lists teachers who are genuinely free at that time (respecting availability and existing periods) — no manual cross-checking of every timetable.'],
        ]],
        ['id' => 'cant-create-checklist', 'title' => '"I Can\'t Create a Timetable" — Checklist', 'blocks' => [
            ['steps', [
                '<b>Did you select Class + Week day?</b> Rows only appear after both are chosen at the top.',
                '<b>Does the class have subjects assigned?</b> If the yellow "No subjects assigned" banner shows, assign subjects first (Academic → Class Subjects).',
                '<b>Does each teaching row have subject + teacher + start + end?</b> Breaks instead need a title.',
                '<b>Read the red box at the top</b> — it names the exact period and reason for every problem.',
                '<b>A teacher showing "Off day"?</b> That is a restriction you set — pick another teacher or edit their availability.',
            ]],
            ['note', 'info', 'For Higher Education, classes are replaced by programs/levels and attendance is subject-wise — see the Higher Education guide. The timetable concepts (periods, clashes, availability) work the same way.'],
        ]],
    ],
];
