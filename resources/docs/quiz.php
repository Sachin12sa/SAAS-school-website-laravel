<?php

/* Quiz System — transcribed from Documantation/QUIZ/quiz_user_guide.py */

return [
    'intro' => 'The Shikshara Quiz System is a curriculum-aligned practice and competition platform for <b>Grades 1–10</b>. Questions are curated centrally against the Nepal curriculum, so schools get a ready question bank with no authoring effort. This guide covers all three audiences: <b>admins</b> who switch it on and run competitions, <b>teachers</b> who watch progress, and <b>students</b> who practise and compete.',
    'sections' => [
        ['id' => 'what-it-is', 'title' => 'What the Quiz System Is', 'blocks' => [
            ['p', 'The Quiz System is an <b>add-on</b>. When active, eligible students see a <b>Quiz</b> menu in their portal with Practice, Competitions, Leaderboard and Analytics.'],
            ['note', 'tip', '<b>Questions are curated for you:</b> a central curriculum team maintains chapters, topics and questions per grade. Each question is reviewed and published before students ever see it — your school does not have to write questions.'],
            ['table', ['Concept', 'Meaning'], [
                ['Grade 1–10 only', 'Quiz is designed for school grades 1 to 10. Pre-primary, Grade 11–12 and Higher-Ed students are not eligible.'],
                ['Practice', 'A self-paced quiz a student starts any time to learn and improve.'],
                ['Competition', 'A scheduled, scored contest the school runs; results feed the leaderboard.'],
                ['Leaderboard', 'Rankings by class, school or wider scope over a time period.'],
                ['Readiness', 'A health check that confirms enough published questions exist per grade/subject.'],
            ]],
        ]],
        ['id' => 'turning-on', 'title' => 'Turning It On & Controlling Access', 'blocks' => [
            ['p', 'With the add-on active, open <b>Admin → Quiz → Settings</b>. Quiz is <b>on by default for Grades 1–10</b>, but you control exactly who gets it.'],
            ['steps', [
                '<b>Set grade defaults</b> — toggle quiz on or off for each grade. Turning a grade off hides the Quiz menu for every student in it.',
                '<b>Override per class</b> — need finer control? A class-level override beats the grade default; e.g. enable Grade 8 generally but disable one section sitting board prep.',
                '<b>Tune templates</b> — settings let you adjust quiz <b>templates</b> (question count, timing, difficulty mix) or reset them to defaults.',
            ]],
            ['note', 'info', '<b>Access resolution order:</b> class override → grade default → on. A student only sees Quiz when their grade normalises to 1–10 <i>and</i> access is enabled for their grade/class.'],
        ]],
        ['id' => 'subjects', 'title' => 'Subjects — What Each Student Practises', 'blocks' => [
            ['p', 'Quiz content is organised by subject. A student practises the subjects relevant to their grade. The first time a student opens Practice, they can <b>choose their subjects</b> from the catalogue for their grade; admins manage the subject catalogue under <b>Admin → Quiz → Subjects</b>.'],
            ['note', 'tip', '<b>Per-student subject selection:</b> each student has their own subject list, so a child can focus on the areas they want to improve. Their practice questions are drawn only from those subjects and their grade.'],
        ]],
        ['id' => 'practice', 'title' => 'Practice Mode (Students)', 'blocks' => [
            ['p', 'From the student portal, open <b>Quiz → Practice</b>.'],
            ['steps', [
                '<b>Pick a subject / topic</b> — choose what to practise. New students confirm their subjects first.',
                '<b>Start the quiz</b> — a set of questions is selected for the student\'s grade and skill level. Answer one at a time; progress is saved as you go.',
                '<b>Submit</b> — on submit, the quiz is scored instantly and you see your result: correct answers, your score, and where you can improve.',
                '<b>Track improvement</b> — each attempt updates the student\'s skill profile, so future practice adapts to what they have already mastered.',
            ]],
            ['note', 'success', 'Practice is low-stakes and unlimited. It does not affect competition rankings — it is purely for learning, and the system remembers which questions a student has already seen.'],
        ]],
        ['id' => 'competitions', 'title' => 'Competitions', 'blocks' => [
            ['p', 'Competitions are scored contests the school schedules. Create them under <b>Admin → Quiz → Competitions</b>; students join from <b>Quiz → Competitions</b> in their portal.'],
            ['steps', [
                '<b>Create a competition</b> — set the name, the grades/subjects it covers, the schedule (start/end) and the question rules.',
                '<b>Publish it</b> — eligible students see it in their Competitions tab during its window.',
                '<b>Students compete</b> — each student attempts the competition once; the attempt is timed and scored.',
                '<b>Review attempts</b> — admins see every attempt under <b>Quiz → Attempts</b>, including flagged ones.',
            ]],
            ['note', 'tip', 'Competition results automatically populate the <b>Leaderboard</b>. Use them for class contests, inter-section challenges, or termly quiz events.'],
        ]],
        ['id' => 'leaderboards', 'title' => 'Leaderboards', 'blocks' => [
            ['p', 'The leaderboard ranks students by their quiz performance over a period. Students see it under <b>Quiz → Leaderboard</b>; admins get the full view under <b>Admin → Quiz → Leaderboards</b>.'],
            ['note', 'info', '<b>Ranked by scope & period:</b> leaderboards are computed per scope (e.g. class, school) and per time period, so a student can see how they rank among their classmates this week as well as school-wide. Only scored competition attempts count, not casual practice — so it stays fair.'],
        ]],
        ['id' => 'anti-cheat', 'title' => 'Exam Integrity (Anti-Cheat)', 'blocks' => [
            ['p', 'During a scored attempt, Shikshara records integrity <b>events</b> — for example switching away from the quiz tab. Admins review these under <b>Admin → Quiz → Anti-Cheat</b>.'],
            ['steps', [
                '<b>Events are captured</b> — each attempt logs integrity events (tab switches, focus loss, etc.) as it happens.',
                '<b>Suspicious attempts are flagged</b> — attempts with concerning patterns surface in the Anti-Cheat queue.',
                '<b>You review and decide</b> — mark an attempt reviewed, accept it or void it, based on the evidence. Your decision is recorded.',
            ]],
            ['note', 'warning', 'Anti-cheat is about <b>fairness, not surveillance</b>: it watches only the quiz attempt, only while it is open, and a human always makes the final call on any flagged attempt.'],
        ]],
        ['id' => 'analytics-readiness', 'title' => 'Analytics & Readiness', 'blocks' => [
            ['p', 'Two screens help you run the programme well:'],
            ['table', ['Screen', 'What it shows'], [
                ['Analytics (Admin → Quiz → Analytics)', 'Participation, average scores, strong/weak subjects and topics across the school — so you know where students struggle.'],
                ['Student Analytics (portal)', 'Each student\'s own trend: accuracy over time, subject strengths, and improvement.'],
                ['Readiness (Admin → Quiz → Readiness)', 'A pre-flight check that confirms enough published questions exist for each grade/subject before you launch practice or a competition.'],
            ]],
            ['note', 'tip', 'Run <b>Readiness</b> before a big competition. If a subject is short on questions for a grade, it tells you up front rather than students hitting an empty quiz.'],
        ]],
        ['id' => 'faq', 'title' => 'FAQ & Troubleshooting', 'blocks' => [
            ['p', '<b>Q: A student does not see the Quiz menu.</b>'],
            ['note', 'info', 'Check three things: (1) the quiz add-on is active for your school; (2) the student is in Grades 1–10 with a class assigned; (3) access is enabled for their grade/class in Quiz → Settings.'],
            ['p', '<b>Q: Can teachers create their own questions?</b>'],
            ['note', 'info', 'Questions are curated centrally against the curriculum and reviewed before publishing, which keeps quality and fairness consistent across all schools. Schools control access and competitions, not the question bank itself.'],
            ['p', '<b>Q: A competition shows no questions.</b>'],
            ['note', 'warning', 'Run <b>Readiness</b> — the chosen grade/subject likely has too few published questions. Adjust the competition\'s scope or wait for the bank to be topped up.'],
            ['p', '<b>Q: Does practice affect the leaderboard?</b>'],
            ['note', 'success', 'No. Only scored <b>competition</b> attempts count toward rankings. Practice is unlimited and purely for learning.'],
            ['p', '<b>Q: A student was flagged for cheating unfairly.</b>'],
            ['note', 'info', 'Open the attempt in the Anti-Cheat queue, review the recorded events, and accept it. Flags are signals for a human to judge, not automatic penalties.'],
        ]],
    ],
];
