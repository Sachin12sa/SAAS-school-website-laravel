<?php

/* Student Fee Management — transcribed from Documantation/FEE/fee_management_user_guide.py */

return [
    'intro' => 'This guide is for school <b>administrators</b> and <b>accountants</b>. It walks through the complete fee workflow in Shikshara — from one-time setup, to defining what each class pays, generating invoices, collecting payments (cash, bank, or online), handling discounts and refunds, and reading the financial reports. No accounting background is required: the system keeps a correct double-entry ledger behind the scenes for you.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview — How Fees Flow Through Shikshara', 'blocks' => [
            ['p', 'Fee Management lives under the <b>Finance</b> workspace and is enabled by the <b>Fee Management</b> feature on your subscription plan. If you do not see the Finance menu, your plan does not include it.'],
            ['p', 'The lifecycle of every rupee follows five stages:'],
            ['steps', [
                '<b>Define what is charged</b> — create <b>Fee Types</b> (Tuition, Admission, Exam, Transport…) and optionally bundle them into <b>Fee Groups</b>.',
                '<b>Set the amounts per class</b> — use the <b>Fee Structure Matrix</b> to say how much each class/level pays for each fee type, for the current academic session.',
                '<b>Issue invoices</b> — generate invoices in bulk from the <b>Invoice Hub</b>, or one student at a time from their <b>Billing Sheet</b>. An invoice is a published bill the student owes.',
                '<b>Collect payments</b> — record cash/bank payments at the counter, or let parents pay online via <b>Khalti</b>. Each payment prints a numbered <b>receipt</b>.',
                '<b>Report & reconcile</b> — outstanding dues, collection efficiency, day book, trial balance and the student ledger are always up to date; no manual tally needed.',
            ]],
            ['note', 'info', '<b>Roles:</b> School Admins have full access. <b>Accountants</b> get a focused finance workspace. Both are gated by the same plan feature; accountants are additionally limited to finance routes by permission.'],
        ]],
        ['id' => 'setup', 'title' => 'First-Time Setup (do this once)', 'blocks' => [
            ['p', 'Open <b>Finance → Setup</b>. The setup screen links the building blocks below. You only configure these once per school (and review them each new fiscal year).'],
            ['table', ['Setup item', 'What it is', 'Where'], [
                ['Chart of Accounts', 'The ledger accounts (Income, Asset, Liability…) every transaction posts to. A sensible default chart is provided — most schools never touch it.', 'Finance → Chart of Accounts'],
                ['Fiscal Year', 'Your accounting year. You can <b>lock</b> a closed year so no one can edit past entries, and unlock if a correction is genuinely needed.', 'Finance → Fiscal Years'],
                ['Payment Periods', 'The billing cycle — monthly, term, or annual. Use <b>Seed Monthly</b> to create 12 months at once.', 'Finance → Payment Periods'],
                ['Payment Methods', 'Cash, Bank Transfer, Cheque, eSewa, Khalti… each method can map to a bank/cash account.', 'Finance → Payment Methods'],
                ['Bank Profiles', 'Your school bank accounts, used on receipts and for deposit tracking.', 'Finance → Bank Profiles'],
                ['Fee Configuration', 'Global rules — invoice number format, late-fee policy, rounding, default due dates.', 'Finance → Config'],
            ]],
            ['note', 'tip', '<b>Opening Balances:</b> migrating from another system mid-year? Use <b>Finance → Opening Balances</b> to import each student\'s carried-forward due (CSV import or auto-generate), then <b>Verify</b> so your reports start from the correct figure.'],
        ]],
        ['id' => 'fee-types', 'title' => 'Fee Types & Fee Groups', 'blocks' => [
            ['p', '<b>Fee Types</b> are the individual things you charge for.'],
            ['steps', [
                '<b>Open Finance → Fee Types</b> — you see every fee type with its category and default amount.',
                '<b>Click "Create Fee Type"</b> — give it a name (e.g. <i>Tuition Fee</i>), pick a category, and choose whether it recurs each period (monthly tuition) or is one-off (admission).',
                '<b>Group related fees (optional)</b> — a <b>Fee Group</b> bundles several types, e.g. an <i>Annual Charges</i> group containing Admission + ID Card + Sports. Adding the group to an invoice adds all its items at once.',
            ]],
            ['note', 'tip', '<b>Recurring vs one-off:</b> recurring types (tuition, transport) are billed every payment period. One-off types (admission, annual) are billed once. The Fee Structure Matrix handles the repetition for you.'],
            ['note', 'warning', 'Fee Types and Groups are <b>definitions only</b> — creating them charges no one. Amounts and who pays are decided in the Fee Structure Matrix (next section).'],
        ]],
        ['id' => 'fee-structure', 'title' => 'The Fee Structure Matrix', 'blocks' => [
            ['p', 'Open <b>Finance → Fee Structure</b>. This is a grid: <b>classes down the side, fee types across the top</b>. Type the amount each class pays for each fee type, then save. This is the master price list for the current academic session.'],
            ['steps', [
                '<b>Fill the grid</b> — enter amounts in the cells. Leave a cell blank if that class is not charged that fee.',
                '<b>Set one amount for all classes</b> — use <b>Set for All</b> to push a single amount down a whole column (e.g. Exam Fee = 500 for every class).',
                '<b>Save the matrix</b> — amounts take effect for invoices generated from now on.',
                '<b>Clone to a new session</b> — at year-end use <b>Clone to Session</b> to copy this year\'s structure into next year, then adjust.',
            ]],
            ['note', 'info', '<b>Higher Education:</b> colleges use <b>Finance → HE Fee Structure</b> instead — amounts are set per <b>Program + Level/Semester</b> rather than per school class. See the Higher Education guide.'],
        ]],
        ['id' => 'invoices', 'title' => 'Generating Invoices', 'blocks' => [
            ['p', 'An <b>invoice</b> is a published bill a student owes. There are several ways to create them, depending on whether you are billing many students or just one.'],
            ['table', ['Tool', 'Use it when', 'Where'], [
                ['Invoice Hub', 'Billing a whole class or the entire school for a period in one click. Pick classes + period, preview, then Bulk Generate.', 'Fee Structure → Invoice Hub'],
                ['Billing Sheet', 'Working on one student — see all their charges, create a draft, add or remove lines, then Publish.', 'Invoices → student search → Billing Sheet'],
                ['Quick Invoice', 'A fast one-off bill without the full structure.', 'Finance → Invoices → Quick'],
                ['Miscellaneous Fee', 'An ad-hoc charge not in the structure (e.g. lost book, trip).', 'Finance → Invoices → Miscellaneous'],
                ['Regenerate', 'You changed amounts and need to rebuild unpaid invoices.', 'Invoices → Regenerate'],
            ]],
            ['p', '<b>Draft → Published lifecycle</b>'],
            ['steps', [
                '<b>Create draft</b> — a draft invoice is editable: add fee-type lines, a group, or a custom line; remove lines.',
                '<b>Publish</b> — publishing locks the invoice and makes it payable. The student now owes this amount.',
                '<b>Print / Cancel</b> — print a copy for the parent, or Cancel a wrongly-issued invoice (it is voided, not deleted, so the audit trail stays intact).',
            ]],
            ['note', 'tip', 'Every fee event (invoice published, payment, cancellation) is written to the <b>Finance Audit Trail</b> (Finance → Audit) with who did it and when. Nothing is ever silently deleted.'],
        ]],
        ['id' => 'payments', 'title' => 'Collecting Payments & Receipts', 'blocks' => [
            ['p', 'When a parent pays, record it against their invoice. The system updates the balance, posts to the ledger, and produces a numbered receipt.'],
            ['steps', [
                '<b>Open the invoice</b> — find the student (Invoices → search) and open the invoice, or use <b>Payments → Quick</b> to search by name.',
                '<b>Click Collect</b> — enter the amount (full or partial), the payment method (cash, bank, cheque), reference number, and date.',
                '<b>Save</b> — the invoice balance drops. Partial payments are allowed; the invoice stays open until cleared.',
                '<b>Print the receipt</b> — a numbered receipt opens; print it or hand the parent a copy. Reprint anytime from Payments → receipt.',
            ]],
            ['p', '<b>Online payment (Khalti)</b> — if Khalti is configured, parents and students pay their dues themselves from the portal. Shikshara verifies the payment through a secure server-to-server <b>webhook</b>, marks the invoice paid automatically, and issues the receipt — no counter staff needed.'],
            ['p', '<b>Refunds</b> — use <b>Payments → Refund</b> to return money for an overpayment or cancelled service. The refund is recorded against the original payment and reflected in reports.'],
            ['note', 'success', '<b>Partial payments are normal.</b> A student can pay an invoice across several visits; each payment gets its own receipt and the outstanding balance is always accurate.'],
        ]],
        ['id' => 'discounts', 'title' => 'Discounts, Scholarships & Sibling Concessions', 'blocks' => [
            ['p', 'Open <b>Finance → Discounts</b>. Create a discount once, then assign it to the students who qualify. Discounts apply automatically when their invoices are generated.'],
            ['steps', [
                '<b>Create a discount</b> — name it (e.g. <i>Staff Ward 50%</i>, <i>Sibling Concession</i>), choose a percentage or flat amount, and which fee types it applies to.',
                '<b>Assign students</b> — open the discount → <b>Assign</b>, pick a class, and tick the qualifying students.',
                '<b>Revoke when it ends</b> — remove a student from a discount and future invoices return to full price.',
            ]],
            ['note', 'tip', 'For a one-time reduction on an existing invoice, use the <b>Bulk Fee Editor</b> (Finance → Bulk Edit) to apply a discount, change an amount, or shift due dates across many invoices at once.'],
        ]],
        ['id' => 'adjustments', 'title' => 'Adjustments — Advances, Credit/Debit Notes, Bad Debt', 'blocks' => [
            ['table', ['Tool', 'What it does'], [
                ['Advance Deposits', 'A parent pays money ahead of time. The deposit sits as a credit and you <b>apply</b> it to invoices as they fall due.'],
                ['Credit Notes', 'Reduce what a student owes (a correction or goodwill credit). Requires approval, so it cannot be misused.'],
                ['Debit Notes', 'Add an extra charge to a student outside the normal structure. Also approval-gated.'],
                ['Bad Debt Write-off', 'A genuinely uncollectable due can be <b>written off</b> so reports are honest; if the family later pays, mark it <b>recovered</b>.'],
                ['Opening Balances', 'Carry-forward dues from before you started using Shikshara (import, auto-generate, then verify).'],
            ]],
            ['note', 'warning', 'Credit notes, debit notes and bad-debt write-offs all require an <b>approval</b> step and are logged. This separation of "create" and "approve" is a basic financial control that protects your school.'],
        ]],
        ['id' => 'reports', 'title' => 'Reports & Statements', 'blocks' => [
            ['p', 'Open <b>Finance → Reports</b>. Every report respects the date range and fiscal year you choose.'],
            ['table', ['Report', 'Answers the question'], [
                ['Outstanding / Dues', 'Who still owes money, and how much?'],
                ['Collection Efficiency', 'What % of billed fees have we actually collected?'],
                ['Revenue by Class', 'Which classes bring in the most fee income?'],
                ['Revenue by Category', 'How much came from tuition vs transport vs exam, etc.?'],
                ['Day Book', 'Every transaction on a given day.'],
                ['Receipt Ledger', 'A running list of all receipts issued.'],
                ['Student Statement', 'One student\'s full history — every invoice, payment and balance.'],
                ['Trial Balance', 'Do all the ledger debits equal the credits? (accounting health check)'],
                ['Balance Sheet', 'Assets, liabilities and fund position at a point in time.'],
            ]],
            ['note', 'success', 'The <b>Student Statement</b> is the one to print when a parent disputes a balance — it shows every charge and payment with dates, so the conversation is fact-based.'],
        ]],
        ['id' => 'family-view', 'title' => 'What Students & Parents See', 'blocks' => [
            ['p', 'Students see <b>My Fees</b> in their portal; parents see each child\'s fees in the parent portal. They view only their own invoices and receipts — never another family\'s data.'],
            ['note', 'info', '<b>The My Fees page shows:</b> current dues and due dates · paid vs outstanding per invoice · downloadable receipts · a "Pay Now" button when online payment (Khalti) is enabled.'],
            ['note', 'info', 'Students do not get the SMS/Email finance controls admins have. Fee reminders to families are sent from the school side and respect each recipient\'s notification preferences.'],
        ]],
        ['id' => 'faq', 'title' => 'FAQ & Troubleshooting', 'blocks' => [
            ['p', '<b>Q: I changed a fee amount but old invoices still show the old price.</b>'],
            ['note', 'info', 'Published invoices are locked snapshots. Use <b>Invoices → Regenerate</b> to rebuild unpaid invoices at the new amount, or edit the individual invoice\'s lines.'],
            ['p', '<b>Q: A parent paid online but the invoice still shows due.</b>'],
            ['note', 'warning', 'Online payments confirm via a webhook. If it lags, check Finance → Payments for the Khalti transaction; the webhook marks the invoice paid once the gateway confirms. Ask your administrator to confirm the Khalti webhook URL is reachable.'],
            ['p', '<b>Q: I issued an invoice to the wrong student.</b>'],
            ['note', 'info', '<b>Cancel</b> the invoice (it is voided, not deleted) and issue a fresh one to the correct student. The cancellation is kept in the audit trail.'],
            ['p', '<b>Q: Can two staff collect fees at the same counter?</b>'],
            ['note', 'success', 'Yes. Receipts are numbered sequentially and every payment records who collected it. The Day Book shows each cashier\'s collections.'],
            ['p', '<b>Q: How do I close last year so it cannot be edited?</b>'],
            ['note', 'info', 'Finance → Fiscal Years → <b>Lock</b> the year. Locked years are read-only; unlock only if a genuine correction is required (also logged).'],
        ]],
    ],
];
