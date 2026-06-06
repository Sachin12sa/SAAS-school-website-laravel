<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenerateClassOneQuestionBank extends Command
{
    protected $signature = 'quiz:generate-class-one-bank
        {--class=1 : Primary class number to generate, currently 1-3}
        {--base=storage/app/quiz-question-bank-nepal-cdc : Question-bank folder base}
        {--per-subject=1000 : Questions to generate per subject}
        {--image-base-url=http://localhost:8000/quiz-question-images/CLASS_SLUG : Public URL prefix for generated image assets}
        {--subject-ids=Nepali:55,English:54,Mathematics:1,Hamro Serofero:153,Mother Tongue or Local Subject:94 : Subject ID map as Subject:ID pairs}
        {--force : Overwrite generated CSV files}';

    protected $description = 'Generate an original Class 1-3 Nepal-curriculum starter quiz bank with child-friendly image questions.';

    private array $headers = [
        'class_id',
        'subject_id',
        'chapter_id',
        'chapter_name',
        'topic_id',
        'topic_name',
        'difficulty_score',
        'question_text',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'explanation',
        'hint',
        'estimated_time',
        'language',
        'status',
        'question_image_url',
        'question_image_alt',
    ];

    private array $subjects = [
        'Nepali',
        'English',
        'Mathematics',
        'Hamro Serofero',
        'Mother Tongue or Local Subject',
    ];

    public function handle(): int
    {
        $classNumber = max(1, min(3, (int) $this->option('class')));
        $classSlug = 'class-' . str_pad((string) $classNumber, 2, '0', STR_PAD_LEFT);
        $base = $this->resolveBasePath((string) $this->option('base'));
        $classFolder = $base . DIRECTORY_SEPARATOR . $classSlug;
        $perSubject = max(1000, min(2500, (int) $this->option('per-subject')));
        $subjectIds = $this->parseSubjectIds((string) $this->option('subject-ids'));
        $imageBaseUrl = rtrim(str_replace(['{class}', 'CLASS_SLUG'], $classSlug, (string) $this->option('image-base-url')), '/');

        File::ensureDirectoryExists($classFolder);
        $this->writeImageAssets($classSlug);

        $difficultyCounts = $this->allocate(
            $perSubject,
            array_keys($this->difficultyWeights()),
            $this->difficultyWeights()
        );

        $targets = [];
        foreach ($this->subjects as $subject) {
            foreach ($difficultyCounts as $difficulty => $count) {
                $folder = $classFolder . DIRECTORY_SEPARATOR . $this->difficultyFolderName((int) $difficulty);
                File::ensureDirectoryExists($folder);

                $path = $folder . DIRECTORY_SEPARATOR . Str::slug($subject) . '.csv';
                if (File::exists($path) && ! $this->option('force')) {
                    $this->warn("Skipped existing file: {$path}");
                    continue;
                }

                $this->writeSubjectDifficultyCsv(
                    $path,
                    $classNumber,
                    $subject,
                    $subjectIds[$subject] ?? '',
                    (int) $difficulty,
                    (int) $count,
                    $imageBaseUrl
                );

                $targets[] = [
                    'class' => $classNumber,
                    'subject' => $subject,
                    'subject_id' => $subjectIds[$subject] ?? '',
                    'difficulty' => (int) $difficulty,
                    'target_count' => (int) $count,
                    'csv_file' => Str::after($path, base_path() . DIRECTORY_SEPARATOR),
                ];
            }
        }

        $this->writeClassManifest($classFolder, $classNumber, $perSubject, $targets, $subjectIds, $classSlug);
        $this->writeTargetsCsv($classFolder . DIRECTORY_SEPARATOR . 'question-targets.csv', $targets);
        $this->writeSummary($classFolder, $classNumber, $perSubject, $subjectIds, $classSlug);
        $this->writeResearchNotes($classFolder, $classNumber);

        $this->info("Class {$classNumber} generated question bank is ready.");
        $this->line('Folder: ' . $classFolder);
        $this->line('Subjects: ' . count($this->subjects));
        $this->line('Questions per subject: ' . number_format($perSubject));
        $this->line("Total Class {$classNumber} questions: " . number_format($perSubject * count($this->subjects)));
        $this->line('Image assets: public/quiz-question-images/' . $classSlug);

        return self::SUCCESS;
    }

    private function resolveBasePath(string $path): string
    {
        if (Str::startsWith($path, ['/'])) {
            return $path;
        }

        return base_path(trim($path, '/'));
    }

    private function parseSubjectIds(string $raw): array
    {
        $ids = [];
        foreach (explode(',', $raw) as $pair) {
            if (! str_contains($pair, ':')) {
                continue;
            }

            [$subject, $id] = array_map('trim', explode(':', $pair, 2));
            if ($subject !== '' && ctype_digit($id)) {
                $ids[$subject] = (int) $id;
            }
        }

        return $ids;
    }

    private function difficultyWeights(): array
    {
        return [1 => 20, 2 => 20, 3 => 18, 4 => 15, 5 => 10, 6 => 7, 7 => 5, 8 => 3, 9 => 1, 10 => 1];
    }

    private function difficultyFolderName(int $difficulty): string
    {
        $labels = [
            1 => 'very-easy',
            2 => 'very-easy',
            3 => 'easy',
            4 => 'easy',
            5 => 'medium',
            6 => 'medium',
            7 => 'hard',
            8 => 'hard',
            9 => 'elite',
            10 => 'olympiad',
        ];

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
            $floor = (int) floor($raw);
            $allocated[$key] = $floor;
            $remainders[$key] = $raw - $floor;
            $assigned += $floor;
        }

        $remaining = $total - $assigned;
        arsort($remainders);

        foreach (array_keys($remainders) as $key) {
            if ($remaining <= 0) {
                break;
            }

            $allocated[$key]++;
            $remaining--;
        }

        return $allocated;
    }

    private function writeSubjectDifficultyCsv(
        string $path,
        int $classNumber,
        string $subject,
        int|string $subjectId,
        int $difficulty,
        int $count,
        string $imageBaseUrl
    ): void {
        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers);

        for ($i = 1; $i <= $count; $i++) {
            $question = $this->makeQuestion($subject, $classNumber, $difficulty, $i);
            $image = $question['image'] ? $this->imageMeta($question['image'], $imageBaseUrl) : ['', ''];

            fputcsv($handle, [
                $classNumber,
                $subjectId,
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
                $this->estimatedTimeForDifficulty($difficulty),
                $question['language'],
                'review',
                $image[0],
                $image[1],
            ]);
        }

        fclose($handle);
    }

    private function makeQuestion(string $subject, int $classNumber, int $difficulty, int $i): array
    {
        return match ($subject) {
            'Nepali' => $this->nepaliQuestion($classNumber, $difficulty, $i),
            'English' => $this->englishQuestion($classNumber, $difficulty, $i),
            'Mathematics' => $this->mathQuestion($classNumber, $difficulty, $i),
            'Hamro Serofero' => $this->seriferoQuestion($classNumber, $difficulty, $i),
            default => $this->localQuestion($classNumber, $difficulty, $i),
        };
    }

    private function contextualizeQuestion(string $question, int $classNumber, string $subject, int $difficulty, int $i): string
    {
        $names = ['Aarav', 'Sita', 'Mina', 'Raju', 'Nima', 'Pemba', 'Gita', 'Bikash', 'Laxmi', 'Sonam', 'Asmita', 'Kiran'];
        $places = ['home', 'school', 'classroom', 'reading corner', 'playground', 'library', 'group work', 'morning lesson', 'local market', 'school garden'];
        $name = $names[($i + $difficulty) % count($names)];
        $place = $places[($i * 2 + $difficulty) % count($places)];
        $activity = match ($subject) {
            'Nepali' => 'reading practice',
            'English' => 'language practice',
            'Mathematics' => 'math practice',
            'Hamro Serofero' => 'surroundings activity',
            default => 'local subject activity',
        };
        $code = 'C' . $classNumber . '-' . strtoupper(Str::slug(Str::before($subject, ' '), '')) . '-' . str_pad((string) $difficulty, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);

        return "{$name} is doing {$activity} {$code} in the {$place}. {$question}";
    }

    private function mathQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $max = [1 => 30, 2 => 100, 3 => 1000][$classNumber] ?? 100;
        $n = (($i * 7 + $difficulty * 3) % $max) + 1;
        $m = (($i * 5 + $difficulty) % max(9, (int) floor($max / 5))) + 1;
        $small = (($i + $difficulty) % 10) + 1;
        $shapeSet = ['circle', 'square', 'triangle', 'rectangle'];
        $shape = $shapeSet[$i % count($shapeSet)];
        $money = (($i * 5) % 95) + 5;
        $hour = (($i + $difficulty) % 12) + 1;

        $templates = [
            fn () => $this->mcq(
                'Mathematics',
                'Counting and Numbers',
                'Counting objects',
                'How many apples are shown in the picture?',
                (string) min(20, max(1, $small + ($classNumber - 1) * 3)),
                [(string) max(1, $small - 1), (string) ($small + 1), (string) ($small + 2)],
                'Counting each apple gives the total.',
                'Count each object one by one.',
                'en',
                'count-apples-' . min(20, max(1, $small + ($classNumber - 1) * 3))
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Counting and Numbers',
                'Number order',
                'What number comes just after ' . $n . '?',
                (string) ($n + 1),
                [(string) max(1, $n - 1), (string) $n, (string) ($n + 2)],
                ($n + 1) . ' comes after ' . $n . '.',
                'Say the numbers in order.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Place Value',
                'Tens and ones',
                'In the number ' . min(99, $n) . ', which digit is in the tens place?',
                (string) intdiv(min(99, $n), 10),
                [(string) (min(99, $n) % 10), (string) (($n + 1) % 10), (string) (($n + 2) % 10)],
                'The tens digit is the digit before the ones digit.',
                'Look at the digit on the left.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Basic Operations',
                'Addition',
                "{$n} + {$m} = ?",
                (string) ($n + $m),
                [(string) ($n + $m - 1), (string) ($n + $m + 1), (string) max(0, $n - $m)],
                "Adding {$n} and {$m} gives " . ($n + $m) . '.',
                'Use fingers or counters.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Basic Operations',
                'Subtraction',
                ($n + $m) . " - {$m} = ?",
                (string) $n,
                [(string) max(0, $n - 1), (string) ($n + 1), (string) ($n + $m)],
                "Taking away {$m} from " . ($n + $m) . " leaves {$n}.",
                'Cross out the objects you take away.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Basic Operations',
                'Multiplication as repeated addition',
                "{$small} + {$small} + {$small} = ?",
                (string) ($small * 3),
                [(string) ($small * 2), (string) ($small + 3), (string) ($small * 4)],
                'Adding the same number three times is repeated addition.',
                'Count the same group three times.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Shapes and Patterns',
                'Shape names',
                'Which shape is shown in the picture?',
                ucfirst($shape),
                array_values(array_diff(array_map('ucfirst', $shapeSet), [ucfirst($shape)])),
                'The picture shows a ' . $shape . '.',
                'Look at the sides and corners.',
                'en',
                'shape-' . $shape
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Measurement, Time and Money',
                'Nepali money',
                "If a pencil costs Rs. {$money} and an eraser costs Rs. {$m}, how much do they cost together?",
                (string) ($money + $m),
                [(string) ($money + $m - 1), (string) ($money + $m + 2), (string) max(1, $money - $m)],
                'Add both prices to find the total cost.',
                'Add rupees like normal numbers.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Measurement, Time and Money',
                'Clock time',
                "If the clock shows {$hour}:00, what hour is it?",
                (string) $hour . " o'clock",
                [(string) (($hour % 12) + 1) . " o'clock", (string) max(1, $hour - 1) . " o'clock", 'Half past ' . $hour],
                "The hour hand points to {$hour}.",
                'Look at the hour hand first.',
                'en'
            ),
            fn () => $this->mcq(
                'Mathematics',
                'Comparison and Measurement',
                'Greater and smaller',
                'Which number is greater?',
                (string) max($n, $m),
                [(string) min($n, $m), (string) max(1, min($n, $m) - 1), (string) (max($n, $m) - 1)],
                max($n, $m) . ' is greater.',
                'The greater number has more value.',
                'en'
            ),
        ];

        return $templates[($i + $difficulty) % count($templates)]();
    }

    private function englishQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $words = [
            ['apple', 'A', 'fruit', 'count-apples-3'],
            ['book', 'B', 'thing', 'book'],
            ['cat', 'C', 'animal', 'cat'],
            ['dog', 'D', 'animal', 'dog'],
            ['fish', 'F', 'animal', 'fish'],
            ['sun', 'S', 'thing', 'sun'],
            ['tree', 'T', 'plant', 'tree'],
            ['ball', 'B', 'toy', 'ball'],
        ];
        $item = $words[$i % count($words)];
        $colors = ['red', 'blue', 'green', 'yellow'];
        $color = $colors[$i % count($colors)];
        $verbs = ['run', 'read', 'jump', 'write', 'sing', 'play'];
        $verb = $verbs[$i % count($verbs)];
        $pronouns = ['I', 'He', 'She', 'We', 'They'];
        $pronoun = $pronouns[$i % count($pronouns)];
        $readerNames = ['Mina', 'Raju', 'Sita', 'Pemba', 'Gita', 'Aarav'];
        $readerName = $readerNames[$i % count($readerNames)];
        $readerObject = $words[($i + 2) % count($words)];
        $sentence = $pronoun . ' can ' . $verb . '.';
        $animalPlaces = ['home yard', 'school picture card', 'story book', 'village path', 'farm picture', 'animal chart'];
        $animalPlace = $animalPlaces[$i % count($animalPlaces)];
        $actionSituations = ['morning exercise', 'class activity', 'play time', 'reading time', 'music lesson', 'writing practice'];
        $actionSituation = $actionSituations[$i % count($actionSituations)];

        $templates = [
            fn () => $this->mcq(
                'English',
                'Letters and Sounds',
                'Beginning sounds',
                'Which letter does "' . $item[0] . '" start with?',
                $item[1],
                ['M', 'P', 'R'],
                ucfirst($item[0]) . ' starts with ' . $item[1] . '.',
                'Listen to the first sound.',
                'en',
                $item[3]
            ),
            fn () => $this->mcq(
                'English',
                'Words and Vocabulary',
                'Picture words',
                'Which word matches the picture of a ' . $item[2] . '?',
                $item[0],
                ['cup', 'kite', 'pen'],
                'The picture shows a ' . $item[0] . '.',
                'Look carefully at the picture.',
                'en',
                $item[3]
            ),
            fn () => $this->mcq(
                'English',
                'Grammar Basics',
                'Articles',
                'Which phrase correctly names one ' . $item[0] . '?',
                in_array($item[1], ['A'], true) ? 'an ' . $item[0] : 'a ' . $item[0],
                ['the are ' . $item[0], 'is ' . $item[0], 'am ' . $item[0]],
                'We use a or an before one thing.',
                'Use "an" before a vowel sound.',
                'en'
            ),
            fn () => $this->mcq(
                'English',
                'Colors and Describing',
                'Color words',
                'Which option is the color word "' . $color . '"?',
                $color,
                ['run', 'sit', 'book'],
                ucfirst($color) . ' is a color word.',
                'Think of the colors you see.',
                'en'
            ),
            fn () => $this->mcq(
                'English',
                'Words and Vocabulary',
                'Meaning words',
                'Which word names an animal in the ' . $animalPlace . '?',
                $item[2] === 'animal' ? $item[0] : 'dog',
                ['red', 'book', 'run'],
                'Animal words name living animals.',
                'Think about living animals.',
                'en',
                $item[2] === 'animal' ? $item[3] : 'dog'
            ),
            fn () => $this->mcq(
                'English',
                'Grammar Basics',
                'Action words',
                'Which word shows an action during ' . $actionSituation . '?',
                $verb,
                ['blue', 'table', 'Nepal'],
                ucfirst($verb) . ' tells an action.',
                'An action word tells what someone does.',
                'en'
            ),
            fn () => $this->mcq(
                'English',
                'Grammar Basics',
                'Pronouns',
                'Choose the pronoun in this sentence: "' . $pronoun . ' can read."',
                $pronoun,
                ['read', 'can', 'sentence'],
                $pronoun . ' is used instead of a name.',
                'A pronoun can replace a name.',
                'en'
            ),
            fn () => $this->mcq(
                'English',
                'Sentences',
                'Simple sentences',
                'Which is the complete sentence using "' . $verb . '"?',
                $sentence,
                [ucfirst($verb) . ' can ' . $pronoun . '.', 'Can ' . $verb . ' ' . $pronoun . '.', $pronoun . ' ' . $verb . ' can.'],
                'A sentence has words in a clear order.',
                'Read each option aloud.',
                'en'
            ),
            fn () => $this->mcq(
                'English',
                'Reading Comprehension',
                'Short text',
                'Read: "' . $readerName . ' has a ' . $color . ' ' . $readerObject[0] . '." What does ' . $readerName . ' have?',
                'a ' . $color . ' ' . $readerObject[0],
                ['a blue book', 'a green tree', 'a small cat'],
                'The sentence says ' . $readerName . ' has a ' . $color . ' ' . $readerObject[0] . '.',
                'Find the thing named in the sentence.',
                'en',
                $readerObject[3]
            ),
        ];

        return $templates[($i + $difficulty) % count($templates)]();
    }

    private function nepaliQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $letters = ['क', 'ख', 'ग', 'घ', 'च', 'छ', 'ज', 'ट', 'ड', 'त', 'न', 'प', 'म', 'य', 'र', 'ल'];
        $vowels = ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ए', 'ऐ', 'ओ', 'औ'];
        $words = [
            ['आमा', 'आ', 'family'],
            ['घर', 'घ', 'house'],
            ['माछा', 'म', 'fish'],
            ['किताब', 'क', 'book'],
            ['घाम', 'घ', 'sun'],
            ['रुख', 'र', 'tree'],
        ];
        $word = $words[$i % count($words)];
        $letter = $letters[$i % count($letters)];
        $next = $letters[($i + 1) % count($letters)];
        $vowel = $vowels[$i % count($vowels)];
        $sentences = [
            ['राम विद्यालय जान्छ।', 'विद्यालय', 'राम विद्यालय जान्छु।', ['राम विद्यालय जान्छु', 'राम विद्यालय जान्छु,', 'राम विद्यालय जान्छु?']],
            ['सीता किताब पढ्छिन्।', 'किताब', 'सीता किताब पढ्छिन्।', ['सीता किताब पढ्छिन्', 'सीता किताब पढ्छिन्,', 'सीता किताब पढ्छिन्?']],
            ['मिना पानी पिउँछिन्।', 'पानी', 'मिना पानी पिउँछिन्।', ['मिना पानी पिउँछिन्', 'मिना पानी पिउँछिन्,', 'मिना पानी पिउँछिन्?']],
            ['गाई घाँस खान्छ।', 'घाँस', 'गाई घाँस खान्छ।', ['गाई घाँस खान्छ', 'गाई घाँस खान्छ,', 'गाई घाँस खान्छ?']],
            ['बालक खेल्छ।', 'बालक', 'बालक खेल्छ।', ['बालक खेल्छ', 'बालक खेल्छ,', 'बालक खेल्छ?']],
            ['आमा खाना पकाउनुहुन्छ।', 'खाना', 'आमा खाना पकाउनुहुन्छ।', ['आमा खाना पकाउनुहुन्छ', 'आमा खाना पकाउनुहुन्छ,', 'आमा खाना पकाउनुहुन्छ?']],
        ];
        $sentenceData = $sentences[$i % count($sentences)];
        $sentence = $sentenceData[0];
        $sentenceAnswer = $sentenceData[1];
        $matraWords = [
            ['कि', 'ि', 'इ-कार'],
            ['का', 'ा', 'आ-कार'],
            ['कु', 'ु', 'उ-कार'],
            ['के', 'े', 'ए-कार'],
            ['को', 'ो', 'ओ-कार'],
        ];
        $matra = $matraWords[$i % count($matraWords)];

        $templates = [
            fn () => $this->mcq(
                'Nepali',
                'अक्षर चिनारी',
                'व्यञ्जन अक्षर',
                "'{$letter}' कुन प्रकारको अक्षर हो?",
                'व्यञ्जन',
                ['स्वर', 'अङ्क', 'शब्द'],
                "'{$letter}' व्यञ्जन अक्षर हो।",
                'क, ख, ग जस्ता अक्षर व्यञ्जन हुन्।',
                'ne'
            ),
            fn () => $this->mcq(
                'Nepali',
                'अक्षर चिनारी',
                'स्वर अक्षर',
                "'{$vowel}' कुन प्रकारको अक्षर हो?",
                'स्वर',
                ['व्यञ्जन', 'अङ्क', 'वाक्य'],
                "'{$vowel}' स्वर अक्षर हो।",
                'अ, आ, इ जस्ता अक्षर स्वर हुन्।',
                'ne'
            ),
            fn () => $this->mcq(
                'Nepali',
                'मात्रा र शब्द',
                'मात्रा चिनारी',
                "'{$matra[0]}' मा कुन मात्रा लागेको छ?",
                $matra[1],
                ['ा', 'ु', 'े'],
                "'{$matra[0]}' मा {$matra[2]} मात्रा लागेको छ।",
                'अक्षरमा जोडिएको चिन्ह हेर।',
                'ne'
            ),
            fn () => $this->mcq(
                'Nepali',
                'शब्द चिनारी',
                'पहिलो अक्षर',
                "'{$word[0]}' शब्द कुन अक्षरबाट सुरु हुन्छ?",
                $word[1],
                ['न', 'प', 'ल'],
                "'{$word[0]}' शब्द {$word[1]} बाट सुरु हुन्छ।",
                'शब्दको पहिलो आवाज सुन।',
                'ne',
                $word[2]
            ),
            fn () => $this->mcq(
                'Nepali',
                'वाक्य अभ्यास',
                'वाक्य बुझाइ',
                "वाक्य पढ: '{$sentence}' यस वाक्यमा मुख्य शब्द कुन हो?",
                $sentenceAnswer,
                ['ढोका', 'कापी', 'बाटो'],
                "वाक्यमा {$sentenceAnswer} शब्द आएको छ।",
                'वाक्य ध्यान दिएर पढ।',
                'ne'
            ),
            fn () => $this->mcq(
                'Nepali',
                'विराम चिन्ह',
                'पूर्णविराम',
                "'{$sentenceData[2]}' वाक्यको सही अन्त्य कुन हो?",
                $sentenceData[2],
                $sentenceData[3],
                'सामान्य वाक्यको अन्त्यमा पूर्णविराम लाग्छ।',
                'वाक्यको अन्तिम चिन्ह हेर।',
                'ne'
            ),
            fn () => $this->mcq(
                'Nepali',
                'अक्षर क्रम',
                'पछि आउने अक्षर',
                "'{$letter}' पछि कुन अक्षर आउँछ?",
                $next,
                [$letter, 'अ', 'म'],
                "अक्षर क्रममा {$letter} पछि {$next} आउँछ।",
                'अक्षरहरू क्रमसँग भन।',
                'ne'
            ),
        ];

        return $templates[($i + $difficulty) % count($templates)]();
    }

    private function seriferoQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $habits = [
            ['Before eating food, what should we do?', 'Wash our hands', 'handwash'],
            ['What helps a plant grow?', 'Water', 'water'],
            ['Which place do students go to learn?', 'School', 'school'],
            ['What should we put in a dustbin?', 'Waste', 'dustbin'],
            ['Which light means stop on the road?', 'Red light', 'traffic-light'],
            ['Which animal gives us milk?', 'Cow', 'cow'],
            ['Which part of the body helps us see?', 'Eyes', 'eye'],
            ['Who treats sick people?', 'Doctor', 'doctor'],
        ];
        $item = $habits[$i % count($habits)];
        $seasons = ['rainy season', 'winter', 'summer', 'spring'];
        $season = $seasons[$i % count($seasons)];
        $weatherPlaces = ['on the way to school', 'at home', 'in the playground', 'during morning assembly', 'while visiting relatives', 'near the market'];
        $weatherPlace = $weatherPlaces[$i % count($weatherPlaces)];
        $communityPlaces = ['classroom', 'school office', 'playground', 'library', 'assembly ground'];
        $communityPlace = $communityPlaces[$i % count($communityPlaces)];
        $farmPlaces = ['field', 'farm', 'village land', 'kitchen garden', 'terrace field', 'school garden'];
        $farmPlace = $farmPlaces[$i % count($farmPlaces)];
        $livingExamples = ['tree', 'cow', 'flower plant', 'goat', 'bird', 'fish'];
        $livingExample = $livingExamples[$i % count($livingExamples)];
        $roadPlaces = ['school gate', 'market road', 'zebra crossing', 'village road', 'bus stop', 'main road'];
        $roadPlace = $roadPlaces[$i % count($roadPlaces)];
        $healthPlaces = ['health post', 'clinic', 'hospital room', 'school health camp', 'community health center', 'doctor room'];
        $healthPlace = $healthPlaces[$i % count($healthPlaces)];
        $seeActivities = ['reading a book', 'looking at a picture', 'watching the road', 'seeing the board', 'choosing colors', 'walking safely'];
        $seeActivity = $seeActivities[$i % count($seeActivities)];
        $milkPlaces = ['farm', 'village home', 'cowshed', 'milk collection center', 'family kitchen', 'local dairy'];
        $milkPlace = $milkPlaces[$i % count($milkPlaces)];
        $bodySituations = ['listening to a bell', 'hearing a song', 'hearing the teacher', 'listening to rain', 'hearing a vehicle horn', 'listening to a story'];
        $bodySituation = $bodySituations[$i % count($bodySituations)];
        $carePlaces = ['school garden', 'home garden', 'flower pot', 'community park', 'classroom plant corner', 'kitchen garden'];
        $carePlace = $carePlaces[$i % count($carePlaces)];
        $plantActions = [
            ['seedling', 'Give water and care', 'water'],
            ['flower plant', 'Keep it in sunlight', 'tree'],
            ['school garden', 'Remove waste nearby', 'dustbin'],
            ['small tree', 'Protect its branches', 'tree'],
        ];
        $plantAction = $plantActions[$i % count($plantActions)];

        $templates = [
            fn () => $this->mcq(
                'Hamro Serofero',
                'Myself and Good Habits',
                'Health and cleanliness',
                $this->seriferoHabitQuestion($item[0], $item[1], $healthPlace, $seeActivity, $milkPlace),
                $item[1],
                ['Throw books', 'Play with fire', 'Waste water'],
                $item[1] . ' is the correct safe habit.',
                'Choose the safe and healthy action.',
                'en',
                $item[2]
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'My Body and Health',
                'Sense organs',
                'Which sense organ helps in ' . $bodySituation . '?',
                'Ears',
                ['Eyes', 'Nose', 'Hands'],
                'We hear sounds with our ears.',
                'Think about the body part used for listening.',
                'en',
                'eye'
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'Home, School and Community',
                'People around us',
                'Who helps students learn in the ' . $communityPlace . '?',
                'Teacher',
                ['Driver', 'Tailor', 'Shopkeeper'],
                'A teacher helps students learn.',
                'Think about your classroom.',
                'en',
                'teacher'
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'Home, School and Community',
                'Helping people',
                'Who grows crops and vegetables in the ' . $farmPlace . '?',
                'Farmer',
                ['Doctor', 'Teacher', 'Driver'],
                'A farmer grows food for people.',
                'Think about who works in fields.',
                'en',
                'farmer'
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'Plants, Animals and Environment',
                'Living things',
                'Which one is a living thing like a ' . $livingExample . '?',
                ucfirst($livingExample),
                ['Table', 'Bag', 'Chair'],
                ucfirst($livingExample) . ' is a living thing.',
                'Living things grow and need care.',
                'en',
                in_array($livingExample, ['cow', 'goat'], true) ? 'cow' : ($livingExample === 'fish' ? 'fish' : ($livingExample === 'bird' ? 'fish' : 'tree'))
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'Plants, Animals and Environment',
                'Care of nature',
                'What should we do to care for a ' . $plantAction[0] . ' in the ' . $carePlace . '?',
                $plantAction[1],
                ['Break branches', 'Throw plastic', 'Burn leaves'],
                'Plants need safe care to grow well.',
                'Choose the action that helps plants.',
                'en',
                $plantAction[2]
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'Weather and Seasons',
                'Weather habits',
                "What do we often use in the {$season} {$weatherPlace}?",
                $season === 'rainy season' ? 'Umbrella' : ($season === 'winter' ? 'Warm clothes' : 'Light clothes'),
                ['Broken glass', 'Dirty water', 'Sharp knife'],
                'We choose clothes or tools according to weather.',
                'Think about what keeps us safe in that season.',
                'en'
            ),
            fn () => $this->mcq(
                'Hamro Serofero',
                'Safety and Manners',
                'Road safety',
                'What should we do before crossing near the ' . $roadPlace . '?',
                'Look both sides',
                ['Run quickly', 'Close eyes', 'Play on road'],
                'Looking both sides keeps us safe.',
                'Choose the safest action.',
                'en',
                'traffic-light'
            ),
        ];

        return $templates[($i + $difficulty) % count($templates)]();
    }

    private function seriferoHabitQuestion(string $question, string $answer, string $healthPlace, string $seeActivity, string $milkPlace): string
    {
        return match ($answer) {
            'Doctor' => 'Who treats sick people at the ' . $healthPlace . '?',
            'Eyes' => 'Which part of the body helps us while ' . $seeActivity . '?',
            'Cow' => 'Which animal gives us milk at the ' . $milkPlace . '?',
            default => $question,
        };
    }

    private function localQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $places = [
            ['Where do people buy vegetables?', 'Market', 'market'],
            ['Where do we keep our home clean?', 'Home', 'house'],
            ['Which place has many books?', 'Library', 'book'],
            ['Who grows food for us?', 'Farmer', 'farmer'],
            ['What should we do to elders?', 'Respect them', 'family'],
            ['What should we protect in our village or city?', 'Public places', 'school'],
        ];
        $item = $places[$i % count($places)];
        $festivals = ['Dashain', 'Tihar', 'Eid', 'Lhosar', 'Chhath', 'Buddha Jayanti'];
        $festival = $festivals[$i % count($festivals)];
        $helpers = ['teacher', 'health worker', 'farmer', 'driver', 'cleaner', 'shopkeeper'];
        $helper = $helpers[$i % count($helpers)];
        $safePlaces = ['school', 'market', 'health post', 'bus stop', 'village path', 'public tap'];
        $safePlace = $safePlaces[$i % count($safePlaces)];
        $cleanPlaces = ['home', 'school yard', 'classroom', 'tap area', 'local path', 'playground'];
        $cleanPlace = $cleanPlaces[$i % count($cleanPlaces)];

        $templates = [
            fn () => $this->mcq(
                'Mother Tongue or Local Subject',
                'Local Life and Culture',
                'Local places',
                $item[0],
                $item[1],
                ['Break toys', 'Waste food', 'Fight friends'],
                $item[1] . ' is the best answer.',
                'Think about your local community.',
                'en',
                $item[2]
            ),
            fn () => $this->mcq(
                'Mother Tongue or Local Subject',
                'Local Life and Culture',
                'Festivals and culture',
                "What should we do during {$festival} celebrations?",
                'Celebrate respectfully',
                ['Fight with others', 'Waste food', 'Make places dirty'],
                'Festivals should be celebrated with respect and kindness.',
                'Choose the respectful action.',
                'en',
                'family'
            ),
            fn () => $this->mcq(
                'Mother Tongue or Local Subject',
                'Family and Community',
                'Good behavior',
                'What should we say when a ' . $helper . ' helps us?',
                'Say thank you',
                ['Push them', 'Shout loudly', 'Ignore them'],
                'Saying thank you is polite.',
                'Choose the kind action.',
                'en',
                'family'
            ),
            fn () => $this->mcq(
                'Mother Tongue or Local Subject',
                'Family and Community',
                'Local helpers',
                'Who helps keep the ' . $safePlace . ' safe and organized?',
                'Community helpers',
                ['Broken toys', 'Dirty drains', 'Sharp stones'],
                'Community helpers support safety and services.',
                'Think about people who help the community.',
                'en',
                'school'
            ),
            fn () => $this->mcq(
                'Mother Tongue or Local Subject',
                'Local Environment',
                'Care of surroundings',
                'How can we keep the ' . $cleanPlace . ' clean?',
                'Use a dustbin',
                ['Throw waste outside', 'Break plants', 'Waste water'],
                'Using a dustbin keeps the area clean.',
                'Choose the clean habit.',
                'en',
                'dustbin'
            ),
        ];

        return $templates[($i + $difficulty) % count($templates)]();
    }

    private function mcq(
        string $chapter,
        string $unit,
        string $topic,
        string $question,
        string $correct,
        array $wrong,
        string $explanation,
        string $hint,
        string $language = 'en',
        ?string $image = null
    ): array {
        $wrongOptions = array_values(array_filter(
            array_unique($wrong),
            fn ($option) => (string) $option !== (string) $correct
        ));

        foreach ($this->fallbackOptions($correct) as $fallback) {
            if (count($wrongOptions) >= 3) {
                break;
            }

            if ((string) $fallback !== (string) $correct && ! in_array($fallback, $wrongOptions, true)) {
                $wrongOptions[] = $fallback;
            }
        }

        $answerIndex = abs((int) crc32($question . $correct)) % 4;
        $options = [];
        $wrongIndex = 0;
        for ($slot = 0; $slot < 4; $slot++) {
            $options[$slot] = $slot === $answerIndex
                ? $correct
                : ($wrongOptions[$wrongIndex++] ?? 'Try again');
        }

        return [
            'chapter' => $chapter . ' - ' . $unit,
            'topic' => $topic,
            'question' => $question,
            'options' => $options,
            'answer' => ['A', 'B', 'C', 'D'][$answerIndex],
            'explanation' => $explanation,
            'hint' => $hint,
            'language' => $language,
            'image' => $image,
        ];
    }

    private function fallbackOptions(string $correct): array
    {
        if (is_numeric($correct)) {
            $number = (int) $correct;

            return [
                (string) max(0, $number - 2),
                (string) max(0, $number - 1),
                (string) ($number + 1),
                (string) ($number + 2),
                (string) ($number + 3),
            ];
        }

        return ['No', 'Maybe', 'Different', 'Try again', 'Other'];
    }

    private function estimatedTimeForDifficulty(int $difficulty): int
    {
        return match (true) {
            $difficulty >= 9 => 90,
            $difficulty >= 7 => 75,
            $difficulty >= 5 => 60,
            default => 45,
        };
    }

    private function imageMeta(string $key, string $imageBaseUrl): array
    {
        return [$imageBaseUrl . '/' . $key . '.svg', Str::headline(str_replace('-', ' ', $key))];
    }

    private function writeImageAssets(string $classSlug): void
    {
        $folder = public_path('quiz-question-images/' . $classSlug);
        File::ensureDirectoryExists($folder);

        foreach (range(1, 20) as $count) {
            File::put($folder . "/count-apples-{$count}.svg", $this->countSvg($count));
        }

        $icons = [
            'shape-circle' => '<circle cx="120" cy="90" r="54" fill="#4f46e5"/>',
            'shape-square' => '<rect x="66" y="36" width="108" height="108" rx="8" fill="#16a34a"/>',
            'shape-triangle' => '<polygon points="120,30 185,150 55,150" fill="#f97316"/>',
            'shape-rectangle' => '<rect x="48" y="56" width="144" height="76" rx="8" fill="#0891b2"/>',
            'book' => '<rect x="55" y="38" width="130" height="110" rx="10" fill="#60a5fa"/><path d="M120 42v104" stroke="#fff" stroke-width="6"/>',
            'cat' => '<circle cx="120" cy="95" r="48" fill="#fbbf24"/><polygon points="82,58 98,24 110,66" fill="#fbbf24"/><polygon points="158,58 142,24 130,66" fill="#fbbf24"/><circle cx="104" cy="92" r="5"/><circle cx="136" cy="92" r="5"/>',
            'dog' => '<circle cx="120" cy="94" r="46" fill="#a16207"/><ellipse cx="78" cy="86" rx="18" ry="34" fill="#854d0e"/><ellipse cx="162" cy="86" rx="18" ry="34" fill="#854d0e"/><circle cx="104" cy="92" r="5"/><circle cx="136" cy="92" r="5"/>',
            'fish' => '<ellipse cx="112" cy="92" rx="62" ry="34" fill="#38bdf8"/><polygon points="170,92 210,58 210,126" fill="#0ea5e9"/><circle cx="88" cy="84" r="5"/>',
            'sun' => '<circle cx="120" cy="90" r="42" fill="#facc15"/><g stroke="#f59e0b" stroke-width="8"><line x1="120" y1="18" x2="120" y2="0"/><line x1="120" y1="180" x2="120" y2="160"/><line x1="48" y1="90" x2="24" y2="90"/><line x1="216" y1="90" x2="192" y2="90"/></g>',
            'tree' => '<rect x="108" y="96" width="24" height="58" fill="#92400e"/><circle cx="120" cy="70" r="52" fill="#22c55e"/>',
            'ball' => '<circle cx="120" cy="90" r="54" fill="#ef4444"/><path d="M70 90h100M120 36c28 28 28 80 0 108M120 36c-28 28-28 80 0 108" stroke="#fff" stroke-width="6" fill="none"/>',
            'house' => '<polygon points="50,92 120,32 190,92" fill="#ef4444"/><rect x="70" y="92" width="100" height="64" fill="#fde68a"/><rect x="110" y="116" width="22" height="40" fill="#92400e"/>',
            'family' => '<circle cx="86" cy="58" r="18" fill="#f59e0b"/><circle cx="124" cy="52" r="22" fill="#60a5fa"/><circle cx="158" cy="62" r="16" fill="#fb7185"/><rect x="68" y="82" width="36" height="66" rx="12" fill="#f59e0b"/><rect x="102" y="80" width="44" height="72" rx="12" fill="#60a5fa"/><rect x="144" y="86" width="32" height="62" rx="12" fill="#fb7185"/>',
            'school' => '<rect x="50" y="58" width="140" height="92" fill="#a7f3d0"/><polygon points="40,58 120,18 200,58" fill="#10b981"/><rect x="108" y="112" width="24" height="38" fill="#065f46"/>',
            'handwash' => '<rect x="66" y="84" width="108" height="50" rx="24" fill="#f8fafc" stroke="#0ea5e9" stroke-width="5"/><circle cx="92" cy="62" r="10" fill="#38bdf8"/><circle cx="122" cy="48" r="8" fill="#38bdf8"/><path d="M70 42h100v20" stroke="#64748b" stroke-width="8" fill="none"/>',
            'water' => '<path d="M120 24c34 46 52 76 52 104 0 30-23 52-52 52s-52-22-52-52c0-28 18-58 52-104z" fill="#38bdf8"/>',
            'dustbin' => '<rect x="76" y="64" width="88" height="96" rx="10" fill="#22c55e"/><rect x="68" y="46" width="104" height="18" rx="8" fill="#16a34a"/><g stroke="#dcfce7" stroke-width="6"><line x1="98" y1="82" x2="98" y2="142"/><line x1="122" y1="82" x2="122" y2="142"/><line x1="146" y1="82" x2="146" y2="142"/></g>',
            'traffic-light' => '<rect x="92" y="24" width="56" height="132" rx="18" fill="#1f2937"/><circle cx="120" cy="55" r="16" fill="#ef4444"/><circle cx="120" cy="90" r="16" fill="#facc15"/><circle cx="120" cy="125" r="16" fill="#22c55e"/>',
            'cow' => '<ellipse cx="118" cy="100" rx="62" ry="38" fill="#f8fafc" stroke="#111827" stroke-width="4"/><circle cx="64" cy="80" r="24" fill="#f8fafc" stroke="#111827" stroke-width="4"/><circle cx="105" cy="90" r="12" fill="#111827"/><circle cx="144" cy="112" r="10" fill="#111827"/>',
            'eye' => '<path d="M40 90c38-48 122-48 160 0-38 48-122 48-160 0z" fill="#bfdbfe" stroke="#2563eb" stroke-width="6"/><circle cx="120" cy="90" r="26" fill="#1d4ed8"/><circle cx="120" cy="90" r="10" fill="#111827"/>',
            'doctor' => '<circle cx="120" cy="54" r="26" fill="#fed7aa"/><rect x="78" y="82" width="84" height="76" rx="18" fill="#f8fafc"/><path d="M120 102v36M102 120h36" stroke="#ef4444" stroke-width="8"/>',
            'teacher' => '<rect x="42" y="38" width="156" height="92" rx="8" fill="#0f766e"/><circle cx="82" cy="84" r="20" fill="#fed7aa"/><path d="M110 72h60M110 96h48" stroke="#ecfeff" stroke-width="6"/>',
            'market' => '<rect x="54" y="70" width="132" height="82" fill="#fde68a"/><path d="M46 70h148l-16-34H62z" fill="#ef4444"/><circle cx="84" cy="112" r="15" fill="#22c55e"/><circle cx="120" cy="112" r="15" fill="#f97316"/><circle cx="156" cy="112" r="15" fill="#eab308"/>',
            'farmer' => '<circle cx="120" cy="60" r="24" fill="#fed7aa"/><path d="M82 48h76l-18-24h-40z" fill="#facc15"/><rect x="90" y="86" width="60" height="70" rx="18" fill="#22c55e"/><path d="M166 78v78" stroke="#92400e" stroke-width="8"/>',
        ];

        foreach ($icons as $name => $body) {
            File::put($folder . "/{$name}.svg", $this->svgWrap($body));
        }
    }

    private function countSvg(int $count): string
    {
        $items = '';
        for ($i = 0; $i < $count; $i++) {
            $x = 34 + (($i % 10) * 19);
            $y = 44 + ((int) floor($i / 10) * 48);
            $items .= '<circle cx="' . $x . '" cy="' . $y . '" r="8" fill="#ef4444"/>';
            $items .= '<path d="M' . ($x + 1) . ' ' . ($y - 8) . 'c5-9 11-10 15-8" stroke="#16a34a" stroke-width="3" fill="none"/>';
        }

        return $this->svgWrap($items);
    }

    private function svgWrap(string $body): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180" role="img">'
            . '<rect width="240" height="180" rx="18" fill="#f8fafc"/>'
            . $body
            . '</svg>';
    }

    private function writeClassManifest(string $folder, int $classNumber, int $perSubject, array $targets, array $subjectIds, string $classSlug): void
    {
        File::put(
            $folder . DIRECTORY_SEPARATOR . 'manifest.json',
            json_encode([
                'class' => $classNumber,
                'target_questions' => $perSubject * count($this->subjects),
                'questions_per_subject' => $perSubject,
                'subjects' => $this->subjects,
                'subject_ids_used' => $subjectIds,
                'status' => 'review',
                'image_assets' => 'public/quiz-question-images/' . $classSlug,
                'targets' => $targets,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
        );
    }

    private function writeTargetsCsv(string $path, array $targets): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, ['class', 'subject', 'subject_id', 'difficulty', 'target_count', 'csv_file']);

        foreach ($targets as $target) {
            fputcsv($handle, [
                $target['class'],
                $target['subject'],
                $target['subject_id'],
                $target['difficulty'],
                $target['target_count'],
                $target['csv_file'],
            ]);
        }

        fclose($handle);
    }

    private function writeSummary(string $folder, int $classNumber, int $perSubject, array $subjectIds, string $classSlug): void
    {
        $content = "# Class {$classNumber} Generated Question Bank\n\n"
            . "- Questions per subject: {$perSubject}\n"
            . "- Total questions: " . ($perSubject * count($this->subjects)) . "\n"
            . "- Status: review\n"
            . "- Image questions: included through local SVG URLs\n"
            . "- Image folder: public/quiz-question-images/{$classSlug}\n\n"
            . "Subject IDs used:\n";

        foreach ($this->subjects as $subject) {
            $content .= "- {$subject}: " . ($subjectIds[$subject] ?? 'not set') . "\n";
        }

        $content .= "\nNotes:\n"
            . "- These are original practice questions, not copied textbook content.\n"
            . "- Keep imported rows in review first, then approve from the quiz review queue.\n"
            . "- For production, replace localhost image URLs with uploaded or CDN image URLs.\n";

        File::put($folder . DIRECTORY_SEPARATOR . 'GENERATED-QUESTIONS.md', $content);
    }

    private function writeResearchNotes(string $folder, int $classNumber): void
    {
        $content = "# Class {$classNumber} Research Notes\n\n"
            . "This generated bank follows Nepal CDC's integrated Class 1-3 curriculum structure.\n\n"
            . "Subject structure used:\n"
            . "- Nepali\n"
            . "- English\n"
            . "- Mathematics\n"
            . "- Hamro Serofero\n"
            . "- Mother Tongue or Local Subject\n\n"
            . "CDC alignment notes:\n"
            . "- Science, social studies, environment, health, physical education, and creative arts concepts are treated inside Hamro Serofero for Classes 1-3.\n"
            . "- Mother Tongue or Local Subject remains generic because the exact local curriculum depends on the school/local government.\n"
            . "- Questions are original and import-ready, but they remain in review status for teacher approval before live use.\n\n"
            . "Primary sources checked:\n"
            . "- https://moecdc.gov.np/content/204/basic-levels-of-/\n"
            . "- https://moecdc.gov.np/content/7/basic-level--class-15--course-of/\n"
            . "- CDC Class 1-3 curriculum PDF linked from the CDC pages.\n";

        File::put($folder . DIRECTORY_SEPARATOR . 'RESEARCH-NOTES.md', $content);
    }
}
