<?php

/* Staff Payroll — transcribed from Documantation/FEE/payroll_user_guide.py */

return [
    'intro' => 'This guide is for <b>administrators, HR staff and accountants</b> who pay the school\'s teachers and staff. Shikshara payroll lets you define salary structures once, attach them to employees, factor in attendance and leave, handle advances and tax, then run payroll for a month and produce payslips — finally posting the whole run to the accounting ledger in one step.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview & the Payroll Command Center', 'blocks' => [
            ['p', 'Payroll is part of the <b>Human Resource</b> module and is enabled by the Human Resource feature on your plan. The <b>Payroll Command Center</b> (Payroll → Command Center) is your home screen — it shows this month\'s headcount, total payable, pending leave and advance requests, and the status of the current payroll run.'],
            ['p', 'The payroll workflow has three phases:'],
            ['steps', [
                '<b>Set up (once)</b> — build salary <b>templates</b>, assign them to staff, define <b>leave categories</b> and <b>tax</b> rules.',
                '<b>Each month</b> — record leave, advances and awards as they happen; attendance flows in automatically.',
                '<b>Month-end</b> — generate the <b>payroll run</b>, review it, <b>approve</b>, hand out <b>payslips</b>, and <b>post to the ledger</b>.',
            ]],
            ['note', 'info', '<b>Who can run payroll?</b> School Admins and HR/accountant staff with the human-resource and finance-workspace permissions. Posting a run to the ledger is restricted because it affects your accounts.'],
        ]],
        ['id' => 'templates', 'title' => 'Salary Templates — Earnings & Deductions', 'blocks' => [
            ['p', 'A <b>salary template</b> is a reusable pay structure — a named set of earning and deduction lines. Most schools have a handful (e.g. <i>Teacher</i>, <i>Senior Teacher</i>, <i>Support Staff</i>).'],
            ['steps', [
                '<b>Open Payroll → Templates</b> — see your existing templates with their component lines.',
                '<b>Create a template</b> — name it, then add <b>earning</b> lines (Basic, Grade Allowance, Transport Allowance) and <b>deduction</b> lines (PF, SST/Tax, Loan recovery).',
                '<b>Mark each line</b> — a line is a fixed amount or a percentage of basic. Deductions reduce net pay; earnings increase gross pay.',
                '<b>Save</b> — the template is now available to assign to staff.',
            ]],
            ['note', 'tip', '<b>Gross, deductions, net:</b> gross pay = sum of earning lines. Net pay = gross minus all deductions (including tax, advances and leave-without-pay). Shikshara computes this for every employee automatically during a run.'],
        ]],
        ['id' => 'assignments', 'title' => 'Assigning Salaries to Staff', 'blocks' => [
            ['p', 'Open <b>Payroll → Assignments</b>. This connects each employee to a salary template (and lets you override individual amounts where a person\'s pay differs from the template default).'],
            ['steps', [
                '<b>Pick the staff member</b> — search by name or filter by department.',
                '<b>Choose a template</b> — assign one of your templates; its lines pre-fill.',
                '<b>Override if needed</b> — adjust any line for that individual without changing the shared template.',
                '<b>Save assignments</b> — you can assign many staff at once. An employee with no assignment is simply skipped by the payroll run.',
            ]],
            ['note', 'tip', 'Changing a template updates the structure for everyone on it from the next run onward. Per-person overrides on the assignment always win over the template default.'],
        ]],
        ['id' => 'attendance-leave', 'title' => 'Attendance, Leave & Timetable Sync', 'blocks' => [
            ['p', 'Pay can be adjusted for actual presence. Shikshara connects payroll to staff attendance, the leave system, and (for period-based pay) the timetable.'],
            ['p', '<b>Leave categories & applications</b>'],
            ['steps', [
                '<b>Define leave categories</b> — Payroll → Leave Categories. Use <b>Load Defaults</b> for common types (Casual, Sick, Annual, Unpaid), then edit. Each category is paid or unpaid.',
                '<b>Record leave</b> — Payroll → Leaves. Staff leave applications are listed; approve or reject them. Approved <b>unpaid</b> leave reduces that month\'s pay.',
            ]],
            ['p', '<b>Attendance & timetable adjustments</b> — from the payroll <b>Adjustments</b> screen you can <b>Sync Attendance</b> (pull absences/late marks into pay adjustments) and <b>Sync Timetable</b> (for staff paid by periods taught). Each generated adjustment is itself approval-gated before it affects a payslip.'],
            ['note', 'warning', '<b>Attendance Locks:</b> once payroll for a month is finalised, lock that month\'s attendance (Payroll → Attendance Locks) so it cannot be edited retroactively and quietly change a payslip you already issued.'],
        ]],
        ['id' => 'advances-awards', 'title' => 'Advances, Loans & Awards', 'blocks' => [
            ['table', ['Item', 'What it is', 'Where'], [
                ['Advance Salary', 'An employee takes part of their salary early. Request → approve; the amount is then recovered from upcoming payslips.', 'Payroll → Advances'],
                ['Loan Repayment', 'A staff loan recovered in instalments across several months\' pay.', 'Tied to the advance/deduction lines'],
                ['Awards / Bonus', 'A one-time bonus or recognition payment added on top of normal pay for the month.', 'Payroll → Awards'],
            ]],
            ['steps', [
                '<b>Raise the request</b> — create the advance or award with the amount and reason.',
                '<b>Approve it</b> — use the status action to approve (or reject). Only approved items affect pay.',
                '<b>Automatic recovery</b> — approved advances/loans are deducted from the next payslip(s) until cleared.',
            ]],
            ['note', 'info', 'Advances and awards follow the same create-then-approve control as the rest of payroll, so a single person cannot both grant and pay an advance unchecked.'],
        ]],
        ['id' => 'tax', 'title' => 'Tax Configuration', 'blocks' => [
            ['p', 'Open <b>Payroll → Tax Config</b>. Here you set the tax/SST rules Shikshara applies when calculating deductions — for example salary tax slabs or a flat social-security percentage. Once configured, tax is computed automatically for every employee during a run.'],
            ['note', 'warning', 'Tax rules in Nepal change with the annual budget. Review the Tax Config at the start of each fiscal year so payslips reflect the current rates. Old runs keep the rates that were in force when they ran.'],
        ]],
        ['id' => 'running-payroll', 'title' => 'Running Payroll for a Period', 'blocks' => [
            ['p', 'With templates assigned and the month\'s leave/advances/awards recorded, you generate the run.'],
            ['steps', [
                '<b>Open Payroll → Runs</b> — you see past runs and their status (draft, approved, posted).',
                '<b>Generate for the period</b> — pick the month/period and click <b>Generate</b>. Shikshara builds a payslip for every employee with an assignment — applying earnings, deductions, leave, advances, awards and tax.',
                '<b>Review</b> — open the run to see each employee\'s gross, deductions and net. Fix any leave/advance data and regenerate if something looks wrong.',
            ]],
            ['note', 'success', 'Generating a run is safe and repeatable while it is still a <b>draft</b> — you can regenerate as many times as you like until the numbers are right. Nothing hits your accounts until you post it.'],
        ]],
        ['id' => 'approval-payslips', 'title' => 'Approval, Payslips & Posting to Ledger', 'blocks' => [
            ['steps', [
                '<b>Approve the run</b> — once the run is correct, <b>Approve</b> it. Approval freezes the figures so they cannot drift.',
                '<b>Issue payslips</b> — each employee gets a <b>payslip</b> itemising their earnings and deductions. Staff can view their payslip; you can print copies.',
                '<b>Post to ledger</b> — click <b>Post to Ledger</b>. This writes the salary expense and payable entries into Office Accounting / the general ledger as a single, balanced journal — so payroll automatically shows up in your financial statements.',
            ]],
            ['note', 'tip', 'Posting to the ledger is the bridge between Payroll and <b>Office Accounting</b>. After posting, the salary expense appears in the Income Statement and the payment reduces your cash/bank position — no double entry by hand.'],
        ]],
        ['id' => 'faq', 'title' => 'FAQ & Troubleshooting', 'blocks' => [
            ['p', '<b>Q: An employee was left out of the payroll run.</b>'],
            ['note', 'info', 'They have no <b>salary assignment</b>. Open Payroll → Assignments, assign them a template, and regenerate the run.'],
            ['p', '<b>Q: A payslip shows the wrong net pay.</b>'],
            ['note', 'warning', 'Check three things: the assignment\'s overrides, any approved <b>unpaid leave</b> for the month, and pending <b>advance recovery</b>. Fix the source data and regenerate while the run is still a draft.'],
            ['p', '<b>Q: I approved the run but need to change one payslip.</b>'],
            ['note', 'info', 'Approval freezes the run. Make the correction via a payroll <b>Adjustment</b> in the next period, or (if not yet posted) unwind per your school\'s policy and regenerate.'],
            ['p', '<b>Q: Does posting payroll affect fee/accounting reports?</b>'],
            ['note', 'success', 'Yes — that is the point. Posting writes salary expense to the ledger so your Income Statement and Cash/Bank Position include payroll automatically.'],
            ['p', '<b>Q: Can staff see each other\'s salaries?</b>'],
            ['note', 'info', 'No. Each employee sees only their own payslips. Full payroll is visible only to admins/HR with the payroll permission.'],
        ]],
    ],
];
