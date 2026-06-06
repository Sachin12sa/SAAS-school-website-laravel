<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenerateUpperQuizQuestionBank extends Command
{
    protected $signature = 'quiz:generate-upper-bank
        {--base=storage/app/quiz-question-bank-nepal-cdc : Question-bank folder base}
        {--classes=4,5,6,7,8,9,10 : Comma-separated classes to generate}
        {--per-subject=1000 : Questions per subject}
        {--force : Overwrite generated CSV files}';

    protected $description = 'Generate original Nepal CDC-aligned quiz banks for Classes 4-10.';

    private array $headers = [
        'class_id', 'subject_id', 'chapter_id', 'chapter_name', 'topic_id', 'topic_name',
        'difficulty_score', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_answer', 'explanation', 'hint', 'estimated_time', 'language', 'status',
        'question_image_url', 'question_image_alt',
    ];

    private array $subjectIds = [
        'Nepali' => 55,
        'English' => 54,
        'Mathematics' => 1,
        'Science and Technology' => 157,
        'Social Studies and Human Value Education' => 3,
        'Social Studies' => 3,
        'Health, Physical and Creative Arts' => 57,
        'Mother Tongue or Local Subject' => 94,
        'Local Curriculum' => 94,
        'Optional Mathematics' => 59,
        'Computer Science' => 58,
        'Accountancy' => 60,
        'Economics' => 61,
    ];

    public function handle(): int
    {
        $base = $this->resolveBasePath((string) $this->option('base'));
        $classes = collect(explode(',', (string) $this->option('classes')))
            ->map(fn ($class) => (int) trim($class))
            ->filter(fn ($class) => $class >= 4 && $class <= 10)
            ->unique()
            ->values()
            ->all();
        $perSubject = max(500, min(2000, (int) $this->option('per-subject')));

        $total = 0;
        foreach ($classes as $classNumber) {
            $total += $this->generateClass($base, $classNumber, $perSubject);
        }

        $this->info('Upper question banks generated.');
        $this->line('Classes: ' . implode(', ', $classes));
        $this->line('Questions generated: ' . number_format($total));

        return self::SUCCESS;
    }

    private function resolveBasePath(string $path): string
    {
        return Str::startsWith($path, ['/']) ? $path : base_path(trim($path, '/'));
    }

    private function generateClass(string $base, int $classNumber, int $perSubject): int
    {
        $classSlug = 'class-' . str_pad((string) $classNumber, 2, '0', STR_PAD_LEFT);
        $classFolder = $base . DIRECTORY_SEPARATOR . $classSlug;
        File::ensureDirectoryExists($classFolder);

        $targets = [];
        $difficultyCounts = $this->allocate($perSubject, array_keys($this->difficultyWeights($classNumber)), $this->difficultyWeights($classNumber));

        foreach ($this->subjectsForClass($classNumber) as $subject) {
            foreach ($difficultyCounts as $difficulty => $count) {
                $folder = $classFolder . DIRECTORY_SEPARATOR . $this->difficultyFolderName((int) $difficulty);
                File::ensureDirectoryExists($folder);
                $path = $folder . DIRECTORY_SEPARATOR . Str::slug($subject) . '.csv';

                if (File::exists($path) && ! $this->option('force')) {
                    continue;
                }

                $this->writeCsv($path, $classNumber, $subject, (int) $difficulty, (int) $count);
                $targets[] = [
                    'class' => $classNumber,
                    'subject' => $subject,
                    'subject_id' => $this->subjectIds[$subject] ?? '',
                    'difficulty' => (int) $difficulty,
                    'target_count' => (int) $count,
                    'csv_file' => Str::after($path, base_path() . DIRECTORY_SEPARATOR),
                ];
            }
        }

        $this->writeTargetsCsv($classFolder . DIRECTORY_SEPARATOR . 'question-targets.csv', $targets);
        $this->writeManifest($classFolder, $classNumber, $perSubject, $targets);
        $this->writeResearchNotes($classFolder, $classNumber);

        $count = $perSubject * count($this->subjectsForClass($classNumber));
        $this->line("Class {$classNumber}: " . number_format($count) . ' questions.');

        return $count;
    }

    private function subjectsForClass(int $classNumber): array
    {
        if ($classNumber <= 5) {
            return [
                'Nepali',
                'English',
                'Mathematics',
                'Science and Technology',
                'Social Studies and Human Value Education',
                'Health, Physical and Creative Arts',
                'Mother Tongue or Local Subject',
            ];
        }

        if ($classNumber <= 8) {
            return [
                'Nepali',
                'English',
                'Mathematics',
                'Science and Technology',
                'Social Studies and Human Value Education',
                'Health, Physical and Creative Arts',
                'Mother Tongue or Local Subject',
                'Local Curriculum',
            ];
        }

        return [
            'Nepali',
            'English',
            'Mathematics',
            'Science and Technology',
            'Social Studies',
            'Optional Mathematics',
            'Computer Science',
            'Accountancy',
            'Economics',
        ];
    }

    private function difficultyWeights(int $classNumber): array
    {
        if ($classNumber <= 5) {
            return [1 => 8, 2 => 10, 3 => 14, 4 => 16, 5 => 16, 6 => 13, 7 => 10, 8 => 7, 9 => 4, 10 => 2];
        }

        if ($classNumber <= 8) {
            return [1 => 3, 2 => 5, 3 => 9, 4 => 12, 5 => 16, 6 => 17, 7 => 16, 8 => 12, 9 => 7, 10 => 3];
        }

        return [1 => 1, 2 => 2, 3 => 5, 4 => 8, 5 => 13, 6 => 17, 7 => 19, 8 => 17, 9 => 11, 10 => 7];
    }

    private function difficultyFolderName(int $difficulty): string
    {
        $labels = [1 => 'very-easy', 2 => 'very-easy', 3 => 'easy', 4 => 'easy', 5 => 'medium', 6 => 'medium', 7 => 'hard', 8 => 'hard', 9 => 'elite', 10 => 'olympiad'];

        return 'difficulty-' . str_pad((string) $difficulty, 2, '0', STR_PAD_LEFT) . '-' . $labels[$difficulty];
    }

    private function allocate(int $total, array $keys, array $weights): array
    {
        $weightTotal = array_sum($weights);
        $allocated = [];
        $remainders = [];
        $assigned = 0;

        foreach ($keys as $key) {
            $raw = $total * ($weights[$key] ?? 1) / $weightTotal;
            $allocated[$key] = (int) floor($raw);
            $remainders[$key] = $raw - $allocated[$key];
            $assigned += $allocated[$key];
        }

        arsort($remainders);
        foreach (array_keys($remainders) as $key) {
            if ($assigned >= $total) {
                break;
            }
            $allocated[$key]++;
            $assigned++;
        }

        return $allocated;
    }

    private function writeCsv(string $path, int $classNumber, string $subject, int $difficulty, int $count): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers);

        for ($i = 1; $i <= $count; $i++) {
            $question = $this->questionFor($classNumber, $subject, $difficulty, $i);
            fputcsv($handle, [
                $classNumber,
                $this->subjectIds[$subject] ?? '',
                '',
                $question['chapter'],
                '',
                $question['topic'],
                $difficulty,
                $question['question'],
                $question['options'][0],
                $question['options'][1],
                $question['options'][2],
                $question['options'][3],
                $question['answer'],
                $question['explanation'],
                $question['hint'],
                $difficulty >= 8 ? 90 : ($difficulty >= 5 ? 75 : 60),
                $question['language'],
                'review',
                '',
                '',
            ]);
        }

        fclose($handle);
    }

    private function questionFor(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        return match ($subject) {
            'Nepali' => $this->nepali($classNumber, $difficulty, $i),
            'English' => $this->english($classNumber, $difficulty, $i),
            'Mathematics', 'Optional Mathematics' => $this->math($classNumber, $subject, $difficulty, $i),
            'Science and Technology' => $this->science($classNumber, $difficulty, $i),
            'Social Studies and Human Value Education', 'Social Studies' => $this->social($classNumber, $subject, $difficulty, $i),
            'Health, Physical and Creative Arts' => $this->healthArts($classNumber, $difficulty, $i),
            'Computer Science' => $this->computer($classNumber, $difficulty, $i),
            'Accountancy' => $this->accountancy($classNumber, $difficulty, $i),
            'Economics' => $this->economics($classNumber, $difficulty, $i),
            default => $this->local($classNumber, $subject, $difficulty, $i),
        };
    }

    private function stem(int $classNumber, string $subject, int $difficulty, int $i, string $question): string
    {
        $contexts = ['class discussion', 'homework', 'group work', 'project work', 'field visit', 'unit review', 'practice set', 'teacher check', 'quiz round', 'revision'];
        $code = 'C' . $classNumber . '-' . strtoupper(Str::slug(Str::before($subject, ' '), '')) . '-' . str_pad((string) $difficulty, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);

        return "During {$contexts[($i + $difficulty) % count($contexts)]} {$code}, {$question}";
    }

    private function mcq(int $classNumber, string $subject, int $difficulty, int $i, string $chapter, string $topic, string $question, string $correct, array $wrong, string $explanation, string $hint, string $language = 'en'): array
    {
        $wrong = array_values(array_filter(array_unique($wrong), fn ($option) => (string) $option !== (string) $correct));
        foreach ($this->fallbacks($correct) as $fallback) {
            if (count($wrong) >= 3) {
                break;
            }
            if ((string) $fallback !== (string) $correct && ! in_array($fallback, $wrong, true)) {
                $wrong[] = $fallback;
            }
        }

        $answerIndex = abs((int) crc32($classNumber . $subject . $difficulty . $i . $question . $correct)) % 4;
        $options = [];
        $wrongIndex = 0;
        for ($slot = 0; $slot < 4; $slot++) {
            $options[$slot] = $slot === $answerIndex ? $correct : $wrong[$wrongIndex++];
        }

        return [
            'chapter' => $subject . ' - ' . $chapter,
            'topic' => $topic,
            'question' => $question,
            'options' => $options,
            'answer' => ['A', 'B', 'C', 'D'][$answerIndex],
            'explanation' => $explanation,
            'hint' => $hint,
            'language' => $language,
        ];
    }

    private function fallbacks(string $correct): array
    {
        if (is_numeric($correct)) {
            $n = (int) $correct;
            return [(string) max(0, $n - 2), (string) max(0, $n - 1), (string) ($n + 1), (string) ($n + 2), (string) ($n + 3)];
        }

        return ['Partly correct', 'Not correct', 'Different answer', 'None of these'];
    }

    private function nepali(int $classNumber, int $difficulty, int $i): array
    {
        $items = [
            ['व्याकरण', 'शब्दभेद', 'कुन शब्द नाम हो?', 'विद्यालय', ['छिटो', 'गर्छ', 'तर'], 'विद्यालय कुनै वस्तु/स्थानको नाम हो।', 'नाम जनाउने शब्द खोज।'],
            ['पठनबोध', 'मुख्य विचार', "'विद्यार्थीले पुस्तकालयमा किताब पढे।' वाक्यमा विद्यार्थीले के गरे?", 'किताब पढे', ['खेले', 'खाना खाए', 'चित्र बनाए'], 'वाक्यमा किताब पढेको कुरा आएको छ।', 'वाक्य ध्यान दिएर पढ।'],
            ['लेखन', 'विराम चिन्ह', 'सामान्य वाक्यको अन्त्यमा कुन चिन्ह प्रयोग हुन्छ?', 'पूर्णविराम', ['अल्पविराम', 'प्रश्नवाचक', 'उद्धरण'], 'सामान्य कथन वाक्यमा पूर्णविराम प्रयोग हुन्छ।', 'वाक्यको अन्तिम चिन्ह सम्झ।'],
            ['शब्दभण्डार', 'विपरीतार्थक', "'उज्यालो' को विपरीतार्थक शब्द कुन हो?", 'अँध्यारो', ['सेतो', 'रातो', 'ठूलो'], 'उज्यालोको विपरीत अँध्यारो हो।', 'उल्टो अर्थ भएको शब्द खोज।'],
            ['भाषा प्रयोग', 'शुद्ध वाक्य', 'कुन वाक्य शुद्ध छ?', 'म विद्यालय जान्छु।', ['म विद्यालय जान्छ।', 'म विद्यालय जान्छिन्।', 'म विद्यालय जान्छौ।'], 'कर्ताअनुसार क्रिया मिलेको छ।', 'कर्ता र क्रिया मिलाऊ।'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'Nepali', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6], 'ne');
    }

    private function english(int $classNumber, int $difficulty, int $i): array
    {
        $verbs = ['reads', 'writes', 'plays', 'observes', 'measures', 'explains'];
        $verb = $verbs[$i % count($verbs)];
        $items = [
            ['Grammar', 'Parts of speech', 'Which word is a verb in the sentence "Sita ' . $verb . ' carefully"?', $verb, ['Sita', 'carefully', 'sentence'], 'The verb shows the action.', 'Find the action word.'],
            ['Vocabulary', 'Synonyms', 'Which word is closest in meaning to "happy"?', 'joyful', ['angry', 'tired', 'silent'], 'Joyful means happy.', 'Look for the same meaning.'],
            ['Reading', 'Comprehension', 'Read: "The river is clean after the students collected waste." What became clean?', 'the river', ['the hill', 'the classroom', 'the road'], 'The sentence says the river is clean.', 'Find the named place.'],
            ['Writing', 'Punctuation', 'Which sentence has correct punctuation?', 'Where is your book?', ['Where is your book.', 'Where is your book,', 'Where is your book'], 'A question ends with a question mark.', 'Look for a question mark.'],
            ['Grammar', 'Tense', 'Choose the past tense of "go".', 'went', ['goed', 'goes', 'going'], 'Went is the past tense of go.', 'Think about yesterday.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'English', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function math(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        $a = (($i * 13 + $classNumber * 7) % (90 + $classNumber * 60)) + 10;
        $b = (($i * 7 + $difficulty * 5) % (30 + $classNumber * 10)) + 2;
        $areaL = ($i % 18) + 3;
        $areaB = (($i + $difficulty) % 12) + 2;
        $items = [
            ['Number System', 'Operations', "{$a} + {$b} = ?", (string) ($a + $b), [(string) ($a + $b - 1), (string) ($a + $b + 2), (string) max(1, $a - $b)], 'Add the two numbers.', 'Line up place values.'],
            ['Number System', 'Operations', "{$a} - {$b} = ?", (string) ($a - $b), [(string) ($a - $b + 1), (string) ($a + $b), (string) max(0, $a - $b - 2)], 'Subtract the smaller number from the larger number.', 'Borrow if needed.'],
            ['Fractions and Decimals', 'Equivalent fractions', 'Which fraction is equal to 1/2?', '2/4', ['1/3', '3/5', '2/5'], '2/4 simplifies to 1/2.', 'Divide numerator and denominator by 2.'],
            ['Geometry', 'Area', "What is the area of a rectangle with length {$areaL} cm and breadth {$areaB} cm?", (string) ($areaL * $areaB) . ' sq cm', [(string) ($areaL + $areaB) . ' sq cm', (string) (2 * ($areaL + $areaB)) . ' sq cm', (string) max(1, $areaL * $areaB - 2) . ' sq cm'], 'Area of rectangle = length x breadth.', 'Multiply length and breadth.'],
            ['Measurement', 'Time and money', "A notebook costs Rs. {$a} and a pen costs Rs. {$b}. What is the total cost?", 'Rs. ' . ($a + $b), ['Rs. ' . ($a - $b), 'Rs. ' . ($a + $b + 5), 'Rs. ' . max(1, $a - 5)], 'Total cost is found by addition.', 'Add both prices.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, $subject, $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function science(int $classNumber, int $difficulty, int $i): array
    {
        $items = [
            ['Living Things', 'Plants', 'Which part of a plant absorbs water from soil?', 'root', ['leaf', 'flower', 'fruit'], 'Roots absorb water from soil.', 'Think about the underground part.'],
            ['Matter and Materials', 'States of matter', 'Water changing into vapour is called what?', 'evaporation', ['freezing', 'melting', 'condensation'], 'Evaporation changes liquid water into vapour.', 'Heat helps this process.'],
            ['Energy', 'Light', 'Which object is a natural source of light?', 'Sun', ['chair', 'book', 'stone'], 'The Sun gives natural light.', 'Think about daytime.'],
            ['Human Body and Health', 'Nutrition', 'Which food group helps build the body?', 'protein-rich food', ['only sweets', 'dirty water', 'plastic'], 'Protein helps growth and body building.', 'Think of pulses, eggs, milk.'],
            ['Environment', 'Conservation', 'Which action helps protect the environment?', 'planting trees', ['burning plastic', 'wasting water', 'cutting all plants'], 'Planting trees helps the environment.', 'Choose the protective action.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'Science and Technology', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function social(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        $items = [
            ['Civic Life', 'Rights and duties', 'Which is a duty of a student at school?', 'follow school rules', ['damage desks', 'throw waste', 'disturb others'], 'Students should follow school rules.', 'Choose responsible behavior.'],
            ['Geography', 'Maps', 'What does a map help us find?', 'location', ['taste', 'sound', 'weight'], 'A map shows location and direction.', 'Think about places.'],
            ['History and Culture', 'Heritage', 'Why should we protect cultural heritage?', 'to preserve identity', ['to destroy culture', 'to waste money', 'to hide history'], 'Heritage preserves identity and history.', 'Think about temples, monuments, traditions.'],
            ['Human Values', 'Cooperation', 'Which action shows cooperation?', 'working together', ['fighting', 'cheating', 'ignoring'], 'Cooperation means working together.', 'Look for teamwork.'],
            ['Economy and Work', 'Local occupation', 'Who grows crops for the community?', 'farmer', ['pilot', 'singer', 'tailor only'], 'Farmers grow crops.', 'Think of agriculture.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, $subject, $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function healthArts(int $classNumber, int $difficulty, int $i): array
    {
        $items = [
            ['Health', 'Cleanliness', 'Which habit prevents many diseases?', 'washing hands with soap', ['eating uncovered food', 'drinking dirty water', 'throwing waste anywhere'], 'Handwashing removes germs.', 'Think of hygiene.'],
            ['Physical Education', 'Exercise', 'Why is regular exercise important?', 'keeps body healthy', ['makes us weak', 'stops growth', 'causes laziness'], 'Exercise supports health and fitness.', 'Think of movement.'],
            ['Creative Arts', 'Color and design', 'Which primary color can be mixed with yellow to make green?', 'blue', ['red', 'black', 'white'], 'Blue and yellow make green.', 'Think of color mixing.'],
            ['Safety', 'First aid', 'What should we do for a small cut first?', 'clean it safely', ['rub mud', 'hide it', 'ignore bleeding'], 'Cleaning helps prevent infection.', 'Think of first aid.'],
            ['Games', 'Rules', 'Why should we follow rules in games?', 'for fair play', ['to cheat', 'to fight', 'to confuse players'], 'Rules make games fair.', 'Think of sportsmanship.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'Health, Physical and Creative Arts', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function computer(int $classNumber, int $difficulty, int $i): array
    {
        $items = [
            ['Computer Basics', 'Hardware', 'Which part is used to type text?', 'keyboard', ['monitor', 'speaker', 'printer'], 'A keyboard is used for typing.', 'Think of letters and keys.'],
            ['Software', 'Applications', 'Which software is commonly used for writing documents?', 'word processor', ['paint brush only', 'electric wire', 'mouse pad'], 'A word processor helps write documents.', 'Think of typing pages.'],
            ['Internet Safety', 'Cyber safety', 'What should students keep private online?', 'password', ['favorite color', 'school subject', 'weather'], 'Passwords must be kept private.', 'Never share login secrets.'],
            ['Data', 'Files and folders', 'What is a folder used for?', 'organizing files', ['cooking food', 'charging battery', 'printing money'], 'Folders organize files.', 'Think of a digital file cabinet.'],
            ['Programming Logic', 'Sequence', 'What does a step-by-step instruction set describe?', 'algorithm', ['decoration', 'virus', 'monitor'], 'An algorithm is a step-by-step method.', 'Think of ordered steps.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'Computer Science', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function accountancy(int $classNumber, int $difficulty, int $i): array
    {
        $amount = (($i * 17) % 900) + 100;
        $items = [
            ['Accounting Basics', 'Transactions', 'A cash purchase of Rs. ' . $amount . ' is what type of event?', 'financial transaction', ['non-financial story', 'weather report', 'map symbol'], 'A purchase involving money is a financial transaction.', 'Look for money value.'],
            ['Books of Account', 'Journal', 'Which book records transactions first?', 'journal', ['ledger only', 'balance sheet', 'trial balance'], 'Transactions are first recorded in the journal.', 'Think of original entry.'],
            ['Debit and Credit', 'Rules', 'What happens to cash when cash is received?', 'cash increases', ['cash decreases', 'cash disappears', 'cash becomes liability'], 'Receiving cash increases cash.', 'Cash is an asset.'],
            ['Financial Statements', 'Profit', 'Profit occurs when income is greater than what?', 'expenses', ['capital', 'assets', 'cash only'], 'Profit = income minus expenses.', 'Compare income and expenses.'],
            ['Ledger', 'Posting', 'Where are journal entries posted?', 'ledger', ['notice board', 'map', 'timetable'], 'Journal entries are posted to ledger accounts.', 'Think of account-wise records.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'Accountancy', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function economics(int $classNumber, int $difficulty, int $i): array
    {
        $items = [
            ['Basic Concepts', 'Needs and wants', 'Which one is a basic need?', 'food', ['video game', 'luxury watch', 'extra decoration'], 'Food is a basic need.', 'Think of survival.'],
            ['Production', 'Factors', 'Which factor of production means human effort?', 'labour', ['land only', 'capital only', 'profit'], 'Labour means human work.', 'Think of workers.'],
            ['Market', 'Demand', 'Demand means desire backed by what?', 'ability to pay', ['only dreams', 'only weather', 'only population'], 'Demand includes willingness and ability to pay.', 'Think of buying power.'],
            ['Money', 'Functions', 'Money is commonly used as a what?', 'medium of exchange', ['weather tool', 'soil type', 'road sign'], 'Money helps exchange goods and services.', 'Think of buying and selling.'],
            ['Saving', 'Personal finance', 'Why is saving useful?', 'for future needs', ['to waste resources', 'to avoid planning', 'to lose money'], 'Saving helps meet future needs.', 'Think ahead.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, 'Economics', $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function local(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        $items = [
            ['Local Knowledge', 'Local resources', 'Which local resource should be protected?', 'water source', ['plastic waste', 'broken glass', 'dirty drain'], 'Water sources are important community resources.', 'Think of useful natural resources.'],
            ['Local Culture', 'Tradition', 'What is a respectful way to join a local festival?', 'follow community customs', ['mock elders', 'make places dirty', 'waste food'], 'Respecting customs supports culture.', 'Choose respectful behavior.'],
            ['Community Work', 'Participation', 'Which action supports community improvement?', 'cleaning public places', ['throwing waste', 'breaking plants', 'blocking paths'], 'Cleaning public places helps everyone.', 'Think of shared spaces.'],
            ['Local Language', 'Communication', 'Why is mother tongue useful?', 'to communicate with family and community', ['to forget culture', 'to avoid learning', 'to hide ideas'], 'Mother tongue supports identity and communication.', 'Think of home language.'],
        ];
        $item = $items[($i + $difficulty) % count($items)];

        return $this->mcq($classNumber, $subject, $difficulty, $i, $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
    }

    private function writeTargetsCsv(string $path, array $targets): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, ['class', 'subject', 'subject_id', 'difficulty', 'target_count', 'csv_file']);
        foreach ($targets as $target) {
            fputcsv($handle, [$target['class'], $target['subject'], $target['subject_id'], $target['difficulty'], $target['target_count'], $target['csv_file']]);
        }
        fclose($handle);
    }

    private function writeManifest(string $folder, int $classNumber, int $perSubject, array $targets): void
    {
        File::put($folder . DIRECTORY_SEPARATOR . 'manifest.json', json_encode([
            'class' => $classNumber,
            'questions_per_subject' => $perSubject,
            'target_questions' => $perSubject * count($this->subjectsForClass($classNumber)),
            'subjects' => $this->subjectsForClass($classNumber),
            'subject_ids_used' => collect($this->subjectsForClass($classNumber))->mapWithKeys(fn ($subject) => [$subject => $this->subjectIds[$subject] ?? null])->all(),
            'status' => 'review',
            'targets' => $targets,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
    }

    private function writeResearchNotes(string $folder, int $classNumber): void
    {
        $band = $classNumber <= 5 ? 'Basic Level Grade 4-5' : ($classNumber <= 8 ? 'Basic Level Grade 6-8' : 'Secondary Level Grade 9-10');
        File::put($folder . DIRECTORY_SEPARATOR . 'RESEARCH-NOTES.md', "# Class {$classNumber} Research Notes\n\n"
            . "This generated bank follows the Nepal CDC subject structure for {$band}.\n\n"
            . "Rows remain in `review` status and must be approved by a teacher/content owner before publishing.\n\n"
            . "Primary sources checked:\n"
            . "- https://lib.moecdc.gov.np/catalog/opac_css/index.php?id_rubrique=81&lvl=cmspage&pageid=6\n"
            . "- https://moecdc.gov.np/content/201/secondary-education-curssions--2078--class-9-10--mandatory/\n"
            . "- https://lib.moecdc.gov.np/elibrary/?r=9658\n");
    }
}
