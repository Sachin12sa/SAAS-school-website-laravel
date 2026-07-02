<?php

/* AI Suite User Guide — transcribed from Documantation/AI/ai_suite_user_guide.py */

return [
    'intro' => 'This guide is written for school administrators and staff — no technical knowledge required. It explains what each AI feature does, how to switch it on, and the one rule that keeps you in control: <b>the AI suggests, you approve</b>.',
    'sections' => [
        ['id' => 'what-ai-does', 'title' => 'What Shikshara AI Does', 'blocks' => [
            ['p', 'Shikshara AI is a set of assistants built into your school panel. It reads <b>only your school\'s data</b> and helps you with everyday work — answering questions, drafting notices and messages, writing website content, and watching for students who need attention.'],
            ['note', 'success', '<b>The Golden Rule:</b> Shikshara AI never sends a message, posts a notice, or publishes anything on its own. It prepares a draft and places it in front of you. <b>Nothing happens until a human clicks Approve.</b>'],
            ['p', '<b>The five AI features at a glance</b>'],
            ['table', ['Feature', 'What it does for you', 'Who can use it'], [
                ['AI Copilot', 'Chat assistant that answers questions about your school and can draft actions', 'All staff (admin can approve actions)'],
                ['Knowledge Base', 'Stores your policies & FAQs so the AI answers from your own rules', 'Admin'],
                ['Website Content', 'Drafts news articles, event write-ups and announcements for your site', 'Admin'],
                ['Smart Triggers', 'Spots situations (absences, overdue fees, birthdays…) and drafts caring messages', 'Admin'],
                ['AI Inbox', 'One place to review and approve everything the AI has prepared', 'Admin'],
            ]],
        ]],
        ['id' => 'turning-on', 'title' => 'Turning AI On — Consent, Plans & Credits', 'blocks' => [
            ['p', 'Before any AI feature works, an administrator switches it on once. Three simple gates protect your school and your budget.'],
            ['table', ['Gate', 'What it means', 'Where to set it'], [
                ['1. Consent', 'You agree to let the AI process your school data. A one-time switch.', 'Settings → AI → Enable AI'],
                ['2. Your Plan', 'AI features are part of the Pro and Max plans. Your plan decides which features appear.', 'Subscription / Plan'],
                ['3. Daily Credits', 'Each AI request uses one credit. A daily allowance prevents surprise costs.', 'Automatic — shown in the AI panel'],
            ]],
            ['note', 'info', 'If a feature is missing from your menu, it is usually because your current <b>plan</b> does not include it, or <b>consent</b> has not been given yet. Neither is a fault — just upgrade or toggle the switch.'],
            ['note', 'tip', '<b>Quick mode is free and instant; Smart mode is deeper.</b> The Copilot offers two speeds. Quick answers come back immediately and are very economical. Smart mode thinks harder for tricky questions and uses a more powerful model.'],
        ]],
        ['id' => 'copilot', 'title' => 'The AI Copilot — Your Assistant', 'blocks' => [
            ['p', 'The Copilot is a chat box in your admin panel. Ask it questions in plain language and it answers using your live school data — attendance, fees, exams, the timetable and your Knowledge Base.'],
            ['p', '<b>Things you can ask</b>'],
            ['bullets', [
                '"What is the attendance summary for Class 8 this month?"',
                '"Which fees are overdue for Ramesh Sharma?"',
                '"When are the next published exams?"',
                '"Show me the timetable for Grade 5, Section A."',
                '"Draft a notice about the parent-teacher meeting on Friday." <i>(admins only — becomes an approval draft)</i>',
            ]],
            ['note', 'success', '<b>Role-aware by design.</b> A teacher only sees data for their assigned classes; a parent only their own children; an accountant the fee information. The Copilot can never reveal data a person is not allowed to see — even if they ask cleverly.'],
            ['p', '<b>When the Copilot wants to <i>do</i> something:</b> if an administrator asks the Copilot to take an action — for example, post a notice — it does not post immediately. It prepares the notice and files it in the <b>AI Inbox</b> for you to review, edit and approve.'],
        ]],
        ['id' => 'knowledge-base', 'title' => 'AI Knowledge Base & Smart Search', 'blocks' => [
            ['p', 'The Knowledge Base is where you store your school\'s own policies, rules, fee structures and FAQs. Once added, the AI answers staff questions <b>strictly from your entries</b> — so everyone gets the same correct answer, in your school\'s own words.'],
            ['p', '<b>How to use it</b>'],
            ['bullets', [
                'Go to <b>AI → Knowledge Base</b> and click <b>Add Entry</b>.',
                'Give it a clear title (e.g. "Late Fee Policy"), pick a category, and write the content.',
                'Use the <b>Ask a Question</b> box to test what the AI will tell your staff.',
            ]],
            ['note', 'tip', '<b>Smart (semantic) search.</b> Shikshara understands the <i>meaning</i> of a question, not just the exact words. A parent asking "how much does it cost to join?" is matched to your "Admission Fee Policy" even though none of those words appear in it. A green star on an entry means it is indexed for smart search; new and edited entries are indexed automatically.'],
            ['p', '<b>The "Index for semantic search" button:</b> if you already had entries before smart search was switched on, a banner shows "<b>N of M entries indexed</b>" with an <b>Index now</b> button. Click it once and every entry becomes searchable by meaning. You never need to touch a command line.'],
        ]],
        ['id' => 'website-content', 'title' => 'AI Website Content Generator', 'blocks' => [
            ['p', 'Found under <b>Website → AI Website Content</b>, this tool writes publish-ready copy for your public school website in your chosen tone and language.'],
            ['steps', [
                '<b>Choose a type</b> — news article, event description, About-Us section, or general announcement.',
                '<b>Give a topic</b> — one line on what it is about (e.g. "Annual Sports Day on 12 Mangsir").',
                '<b>Add key points</b> — optional: names, dates, achievements to include.',
                '<b>Generate</b> — the AI drafts a title and body in seconds.',
                '<b>Review & edit</b> — the draft is yours; change anything you like.',
                '<b>Publish</b> — set the date, tick "Show on website" and publish. It becomes a news post.',
            ]],
            ['note', 'success', 'Nothing reaches your website automatically. A draft waits under your review until you press <b>Publish</b> — and you can discard it at any time.'],
        ]],
        ['id' => 'smart-triggers', 'title' => 'Smart Triggers — Caring Messages, Automatically Drafted', 'blocks' => [
            ['p', 'A Smart Trigger is a rule that watches for a situation and, when it occurs, asks the AI to draft a warm, personalised message for each affected student\'s family. The drafts land in your <b>AI Inbox</b> — you review and send. Create them under <b>Smart Triggers → Create</b>.'],
            ['table', ['Trigger type', 'Fires when…', 'You set'], [
                ['Absence Streak', 'A student is absent several days in a row', 'Number of days'],
                ['Fee Overdue', 'A fee is unpaid past its due date', 'Days overdue'],
                ['Low Attendance', 'Monthly attendance falls below a threshold', 'Percentage'],
                ['Exam Below Threshold', 'A student scores below a mark in an exam', 'Pass percentage'],
                ['Birthday Wish', 'It is a student\'s birthday', 'Nothing — it just fires'],
                ['Library Overdue', 'A borrowed book is not returned in time', 'Days overdue'],
            ]],
            ['note', 'info', '<b>Birthday and similar triggers need no threshold.</b> When you pick them, the slider disappears and the form simply says the trigger fires automatically for every matching student. Pick a channel (SMS / email) and a tone (gentle, formal or urgent) and you are done.'],
            ['note', 'success', 'Triggers are evaluated once a day (early morning). They never send on their own — every drafted message waits in the AI Inbox for your approval.'],
        ]],
        ['id' => 'ai-inbox', 'title' => 'The AI Inbox — Approving What the AI Proposes', 'blocks' => [
            ['p', 'Everything the AI prepares — Smart Trigger messages, Copilot action requests, and proactive suggestions — gathers in one place for your decision. There are two related queues:'],
            ['table', ['Queue', 'Holds', 'Your choices'], [
                ['Smart Trigger Inbox', 'Personalised messages drafted for families', 'Edit, Send, or Dismiss (one or in bulk)'],
                ['AI Action Drafts', 'Actions like "post this notice" proposed by the Copilot or proactive scans', 'Approve (it runs) or Reject'],
            ]],
            ['note', 'tip', 'A small number badge on the AI Inbox menu tells you how many items are waiting. Approving a draft is the <b>only</b> moment an AI-prepared action actually takes effect, and every approval is recorded with your name and the time.'],
        ]],
        ['id' => 'proactive-ai', 'title' => 'Proactive AI — Working While You Sleep', 'blocks' => [
            ['p', 'Each morning, Shikshara quietly scans your school for situations worth your attention and files gentle suggestions into the AI Inbox. You start your day with a short list of "you may want to…" items — never with anything already done.'],
            ['p', '<b>Examples of what it notices</b>'],
            ['bullets', [
                '<b>Overdue fees building up</b> — proposes a reminder notice when several fees pass their due date.',
                '<b>Chronic absence</b> — flags when a cluster of students has repeated absences over two weeks.',
            ]],
            ['note', 'success', 'Proactive suggestions follow the same Golden Rule: they are <b>proposals</b> in your inbox. Approve the ones that help, dismiss the rest.'],
        ]],
        ['id' => 'privacy-faq', 'title' => 'Privacy, Safety & FAQ', 'blocks' => [
            ['p', '<b>Your data stays yours</b>'],
            ['bullets', [
                '<b>School isolation:</b> the AI only ever sees the data of <i>your</i> school. One school can never see another\'s information.',
                '<b>Nothing automatic:</b> no message, notice or web page is sent or published without a human approval.',
                '<b>Full audit trail:</b> every AI action is logged — what was proposed, who approved it, and when.',
                '<b>Role limits respected:</b> the AI honours the same permissions your staff already have.',
            ]],
            ['p', '<b>Q: Will the AI message parents without me knowing?</b>'],
            ['note', 'info', 'No. Smart Trigger messages are drafts in your AI Inbox. They send only when you click Send.'],
            ['p', '<b>Q: What if the AI writes something wrong?</b>'],
            ['note', 'info', 'You review and edit every draft before it goes out. The AI also answers Knowledge Base questions strictly from your own entries.'],
            ['p', '<b>Q: Does it cost extra each time?</b>'],
            ['note', 'info', 'Each request uses one daily credit from your plan\'s allowance. Quick mode is very economical; you are never billed by surprise.'],
            ['p', '<b>Q: Can a teacher see another class\'s data through the Copilot?</b>'],
            ['note', 'info', 'No. The Copilot is role-aware and only returns data the person is already allowed to see.'],
            ['p', '<b>Q: Do I need to run any commands or scripts?</b>'],
            ['note', 'info', 'Never. Everything — including indexing the Knowledge Base for smart search — is a button in the panel.'],
        ]],
    ],
];
