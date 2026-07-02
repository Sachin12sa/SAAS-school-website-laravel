<?php

/* Notifications Guide — transcribed from Documantation/Notification/notifications_user_guide.py
   (server-internal remarks softened to "contact support" for the public site) */

return [
    'intro' => 'This guide explains everything you need to know about the Shikshara notification system — how to read your bell alerts, customize which alerts you receive, where each notification comes from, and how to use the full Notification Center.',
    'sections' => [
        ['id' => 'bell', 'title' => 'What is the Bell Notification?', 'blocks' => [
            ['p', 'The bell icon in the top navigation bar is your real-time alert centre. A red badge on the bell shows how many <b>unread</b> notifications you have. Click the bell to open a dropdown showing your latest 10 alerts.'],
            ['bullets', [
                '<b>Bell Badge</b> — the number on the bell shows unread alerts. It resets to zero as you read each notification.',
                '<b>Dropdown Preview</b> — click the bell to see your latest 10 notifications with title, short body, and time. Click any item to mark it read and jump to the relevant page.',
                '<b>Mark All Read</b> — click "Mark all read" in the bell dropdown or on the Notification Center page to clear the badge at once.',
            ]],
            ['p', '<b>Notification tones (colours)</b>'],
            ['table', ['Tone', 'Used for'], [
                ['Info (teal)', 'General information, notices, marks submitted'],
                ['Success (green)', 'Homework assigned, payment collected, homework due'],
                ['Warning (amber)', 'Student absent, overdue fees'],
                ['Danger (red)', 'Emergency alerts, critical system messages'],
            ]],
        ]],
        ['id' => 'notification-center', 'title' => 'The Notification Center', 'blocks' => [
            ['p', 'Navigate to <b>Admin → Notifications</b> (or click "See all" in the bell dropdown) to open the full Notification Center. It has two panels:'],
            ['steps', [
                '<b>Recent Alerts (left panel)</b> — shows all your notifications; unread ones appear with a coloured dot. Click any card to open the detail popup. The unread count is shown in the header.',
                '<b>Preferences (right panel)</b> — a grid showing every notification category (Notices, Homework, Fees, etc.) against every channel (App, Push, Mail, SMS, Digest). Check or uncheck boxes to control which alerts you receive and how.',
                '<b>Send Test (top-right button)</b> — fires a test bell notification instantly so you can verify your setup is working.',
                '<b>Mark All Read (top-right button)</b> — clears the unread badge and marks every notification as read.',
            ]],
            ['note', 'info', 'The bell shows notifications for <b>Admins</b> (school administrators) and <b>Teachers</b>. Student and parent alerts are delivered through the mobile/parent portal.'],
        ]],
        ['id' => 'triggers', 'title' => 'What Triggers a Notification?', 'blocks' => [
            ['p', 'Notifications fire automatically when key school events occur. The table below shows every event, who gets notified, and what the bell will say.'],
            ['table', ['Event', 'Who gets notified', 'Bell title preview'], [
                ['Notice published (regular or AI generator)', 'All school admins + teachers (if Employee is in recipients)', 'School Notice — [date]'],
                ['Homework assigned (by teacher or admin)', 'Admins (bell); students in that class (portal); parents (portal)', 'New Homework in [Class]'],
                ['Assignment created', 'Admins (bell); students (portal); parents (portal)', 'New Assignment in [Class]'],
                ['Fees assigned to students', 'All school admins', 'Fees Assigned: [Fee Type]'],
                ['Fee payment collected', 'All school admins', 'Payment Received: [Student Name]'],
                ['Exam marks submitted (admin or teacher)', 'All school admins', 'Marks Submitted: [Exam Name]'],
                ['Student marked Absent', 'Admins (bell); parents (email notification)', 'Attendance: [Student] — Absent'],
                ['Attendance saved (any type)', 'All school admins (rate-limited: 1 per minute)', 'Attendance: [Student] — Present/Late'],
                ['AI Morning Briefing (daily 7:00 AM)', 'All school admins', 'Morning Briefing — [date]'],
            ]],
            ['note', 'warning', '<b>Rate limiting:</b> attendance notifications are rate-limited to 1 bell per minute per unique student/class combination. This prevents flooding when marking many students.'],
        ]],
        ['id' => 'preferences', 'title' => 'Setting Your Preferences', 'blocks' => [
            ['p', 'You can control exactly which notifications you receive and through which channel. Open the Notification Center and use the Preferences panel on the right.'],
            ['steps', [
                '<b>Open Notification Center</b> — click the bell icon → "See all", or navigate to Admin → Notifications.',
                '<b>Find the Preferences panel</b> — the right-hand panel titled "Preferences" with a grid of checkboxes.',
                '<b>Choose your categories</b> — each row is a notification type: General, Attendance, Homework, Assignments, Exams & Results, Fees, Notices, Emergency, AI Morning Briefing.',
                '<b>Choose your channels</b> — each column is a delivery channel: APP (bell), PUSH (mobile), MAIL (email), SMS, DIGEST. Check the box where a row and column intersect to enable that combination.',
                '<b>Save Preferences</b> — click the green "Save Preferences" button at the bottom of the panel. Your settings take effect immediately.',
            ]],
            ['p', '<b>Notification categories explained</b>'],
            ['table', ['Category', 'What it covers'], [
                ['General', 'Miscellaneous system alerts and announcements'],
                ['Attendance', 'When a student\'s attendance is marked (Present, Absent, Late, Leave)'],
                ['Homework', 'When new homework is assigned to a class'],
                ['Assignments', 'When a new assignment is created for a class'],
                ['Exams & Results', 'When exam marks are submitted by admin or a teacher'],
                ['Fees', 'When fees are assigned to students or a payment is collected'],
                ['Notices', 'When a notice is published on the Notice Board'],
                ['Emergency', 'Critical school-wide alerts'],
                ['AI Morning Briefing', 'Daily AI-generated school summary delivered at 7:00 AM'],
            ]],
        ]],
        ['id' => 'detail-popup', 'title' => 'The Notification Detail Popup', 'blocks' => [
            ['p', 'Click any notification card in the Recent Alerts list to open the <b>detail popup</b>. This shows the full notification body, exact date and time, and an "Open" button to navigate to the relevant page.'],
            ['table', ['Popup element', 'What it shows'], [
                ['Icon + tone colour', 'The left icon indicates the category and urgency level.'],
                ['Title', 'The notification headline.'],
                ['Full body text', 'Complete message (the bell dropdown only shows a short preview).'],
                ['Time', '"X minutes ago" plus the exact date and time.'],
                ['Open button', 'Navigates to the relevant admin page (e.g. Notice Board, Fee List).'],
                ['Mark as Read', 'Automatically triggered when you click the card or the Open button.'],
            ]],
            ['note', 'tip', 'In the bell dropdown, clicking a notification takes you directly to the linked page and marks it read. In the Notification Center, clicking opens the detail popup first so you can read the full message.'],
        ]],
        ['id' => 'morning-briefing', 'title' => 'AI Morning Briefing', 'blocks' => [
            ['p', 'Every morning at <b>7:00 AM</b>, Shikshara\'s AI automatically generates a personalised school summary and delivers it as a bell notification to all school administrators.'],
            ['note', 'info', '<b>What\'s in the briefing?</b> Today\'s attendance snapshot · pending fee collections · homework due today · upcoming exams · recent notices · AI-generated action items and insights.'],
            ['p', '<b>How to trigger it manually</b>'],
            ['steps', [
                '<b>Go to Admin Settings → AI Settings</b> — navigate to the AI Settings page from the admin sidebar.',
                '<b>Find the Morning Briefing section</b> — look for the "Morning Briefing" accordion panel.',
                '<b>Click "Send now"</b> — fires the briefing immediately, regardless of the scheduled time. A success notification appears in your bell within seconds.',
            ]],
        ]],
        ['id' => 'test-notification', 'title' => 'Send a Test Notification', 'blocks' => [
            ['p', 'Use the <b>Send Test</b> button to verify your notification system is working. This sends a real bell notification directly to your account.'],
            ['steps', [
                '<b>Open Notification Center</b> — click the bell → "See all" to open the Notification Center page.',
                '<b>Click "Send test"</b> — the button is in the top-right corner next to "Mark all read".',
                '<b>Check your bell</b> — within 1–2 seconds, the badge count increases by 1 and a new "Test notification" card appears in Recent Alerts.',
                '<b>Click the card</b> — the detail popup opens. Click "Open" to navigate to the Notification Center; this confirms the URL linking is working correctly.',
            ]],
            ['note', 'warning', 'If the test notification does not appear, raise a support request — it is a server configuration matter, not something you did wrong.'],
        ]],
        ['id' => 'faq', 'title' => 'Tips & FAQ', 'blocks' => [
            ['p', '<b>Q: Why am I getting attendance notifications for every student?</b>'],
            ['note', 'success', 'The system sends one bell per student marked. A <b>rate limiter</b> caps it to 1 notification per minute per unique student+class combination, so if you\'re marking many students quickly, only a few will arrive. You can turn off Attendance alerts entirely in Preferences → Attendance → uncheck APP.'],
            ['p', '<b>Q: I published a notice but didn\'t get a notification.</b>'],
            ['note', 'warning', 'Make sure your Notification Preferences have <b>Notices → APP</b> checked. Also confirm you used the standard "Add Notice Board" form or the AI Notice Generator — both fire bell notifications.'],
            ['p', '<b>Q: I want email alerts, not just bell alerts.</b>'],
            ['note', 'info', 'In Preferences, check the <b>MAIL</b> column for the categories you want. Email must be configured for your school for mail delivery to work — it is included on production schools.'],
            ['p', '<b>Q: The Morning Briefing is not arriving at 7 AM.</b>'],
            ['note', 'warning', 'Raise a support request so the team can verify the scheduler for your school. You can always use "Send now" in AI Settings as a manual fallback.'],
            ['p', '<b>Q: Can students and parents see bell notifications?</b>'],
            ['note', 'info', 'No — the admin bell is for <b>Administrators</b> and <b>Teachers</b> only. Students receive homework and assignment alerts through their student portal. Parents receive absence alerts by email and can view notices in the parent portal.'],
        ]],
    ],
];
