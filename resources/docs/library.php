<?php

/* Library Module — transcribed from Documantation/MODULES/library_user_guide.py */

return [
    'intro' => 'The Library module manages your book catalogue, issuing and returning books, renewals, late-return fines, and each member\'s borrowing history. It is enabled by the <b>Library</b> feature. This guide covers the librarian/admin side and what students see in <b>My Books</b> and <b>Library Fines</b>.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview & Setup', 'blocks' => [
            ['steps', [
                '<b>Configure the policy</b> — set the loan period and fine rate in Library → Settings / Return Policy.',
                '<b>Build the catalogue</b> — add your books.',
                '<b>Issue & return</b> — lend books to students/staff and take them back, charging fines for late returns.',
            ]],
            ['note', 'info', 'The Library is available to admins and to <b>Librarian</b> staff. Accountants can also see library fines from the finance side.'],
        ]],
        ['id' => 'catalogue', 'title' => 'The Book Catalogue', 'blocks' => [
            ['p', 'Library → <b>Book List</b> shows every title. Use <b>Add Book</b> to register a new one (title, author, copies, shelf), and edit or delete as your collection changes.'],
            ['note', 'tip', '<b>Copies & availability:</b> track the number of copies per title so the issue screen knows whether a book is available to lend or fully out on loan.'],
        ]],
        ['id' => 'return-policy', 'title' => 'Return Policy & Settings', 'blocks' => [
            ['p', 'Library → <b>Settings</b> / <b>Return Policy</b> defines the default loan duration and the fine charged per day a book is overdue. These power the automatic due dates and fine calculation.'],
            ['note', 'warning', 'Set the policy <b>before</b> issuing books — issued books take their due date and fine rate from the policy in force at issue time.'],
        ]],
        ['id' => 'issuing', 'title' => 'Issuing a Book', 'blocks' => [
            ['steps', [
                '<b>Open Issue → Add</b> — Library → Issue → Add.',
                '<b>Pick member & book</b> — choose the student/staff member and the book; the due date is set from the policy.',
                '<b>Confirm</b> — the book is now on loan and appears in the member\'s history and their My Books page.',
            ]],
        ]],
        ['id' => 'return-renew', 'title' => 'Returning & Renewing', 'blocks' => [
            ['steps', [
                '<b>Return</b> — Library → Issue → Return. Mark the book returned; if it is late, a fine is raised automatically per the policy.',
                '<b>Renew</b> — extend a loan with <b>Renew</b>: pushes the due date out without returning and re-issuing.',
            ]],
        ]],
        ['id' => 'fines', 'title' => 'Fines', 'blocks' => [
            ['p', 'Library → <b>Fines</b> lists outstanding late-return fines. Open a fine and <b>collect</b> it; the payment is recorded. Library fines also surface to accountants in the finance area.'],
        ]],
        ['id' => 'member-history', 'title' => 'Member History', 'blocks' => [
            ['p', 'Library → <b>Member History</b> shows everything a member has borrowed, returned and been fined — useful when a book is lost or a balance is queried.'],
        ]],
        ['id' => 'student-view', 'title' => 'What the Student Sees', 'blocks' => [
            ['p', 'Students see <b>My Books</b> (their current loans and due dates) and <b>Library Fines</b> (any amounts owed) in their portal.'],
            ['note', 'success', 'Due dates on My Books help students return on time and avoid fines — the same dates the librarian set at issue.'],
        ]],
    ],
];
