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
        {--image-ratio=0.8 : Share of questions (0-1) that should carry a picture}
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
        'category',
    ];

    /** Subjects that are local/school-specific rather than CDC-core. */
    private array $localSubjects = ['Mother Tongue or Local Subject', 'Local Curriculum'];

    /** Share of questions (for Classes 1-3) that should carry a picture. */
    private float $imageRatio = 0.8;

    /** Devanagari consonants, vowels and numerals for letter-card image questions. */
    private array $nepConsonants = ['क', 'ख', 'ग', 'घ', 'ङ', 'च', 'छ', 'ज', 'झ', 'ञ', 'ट', 'ठ', 'ड', 'ढ', 'ण', 'त', 'थ', 'द', 'ध', 'न', 'प', 'फ', 'ब', 'भ', 'म', 'य', 'र', 'ल', 'व', 'श', 'ष', 'स', 'ह'];
    private array $nepVowels = ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ए', 'ऐ', 'ओ', 'औ'];
    private array $nepDigits = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९', '१०', '११', '१२', '१३', '१४', '१५', '१६', '१७', '१८', '१९', '२०'];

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
        $perSubject = max(200, min(3000, (int) $this->option('per-subject')));
        $subjectIds = $this->parseSubjectIds((string) $this->option('subject-ids'));
        $imageBaseUrl = rtrim(str_replace(['{class}', 'CLASS_SLUG'], $classSlug, (string) $this->option('image-base-url')), '/');
        $this->imageRatio = max(0.0, min(1.0, (float) $this->option('image-ratio')));

        File::ensureDirectoryExists($classFolder);
        $this->writeImageAssets($classSlug);

        $totalWritten = 0;
        $totalImages = 0;

        $difficultyCounts = $this->allocate(
            $perSubject,
            array_keys($this->difficultyWeights()),
            $this->difficultyWeights()
        );

        $targets = [];
        foreach ($this->subjects as $subject) {
            // De-duplicate GLOBALLY per subject across difficulties so the CSV row count
            // equals the distinct question count (no cross-difficulty repeats).
            $seen = [];
            $chapterIds = [];
            $topicIds = [];

            foreach ($difficultyCounts as $difficulty => $count) {
                $folder = $classFolder . DIRECTORY_SEPARATOR . $this->difficultyFolderName((int) $difficulty);
                File::ensureDirectoryExists($folder);

                $path = $folder . DIRECTORY_SEPARATOR . Str::slug($subject) . '.csv';
                if (File::exists($path) && ! $this->option('force')) {
                    $this->warn("Skipped existing file: {$path}");
                    continue;
                }

                $stat = $this->writeSubjectDifficultyCsv(
                    $path,
                    $classNumber,
                    $subject,
                    $subjectIds[$subject] ?? '',
                    (int) $difficulty,
                    (int) $count,
                    $imageBaseUrl,
                    $seen,
                    $chapterIds,
                    $topicIds
                );

                $totalWritten += $stat['written'];
                $totalImages += $stat['with_image'];

                $targets[] = [
                    'class' => $classNumber,
                    'subject' => $subject,
                    'subject_id' => $subjectIds[$subject] ?? '',
                    'difficulty' => (int) $difficulty,
                    'target_count' => (int) $count,
                    'actual_count' => $stat['written'],
                    'with_image' => $stat['with_image'],
                    'csv_file' => Str::after($path, base_path() . DIRECTORY_SEPARATOR),
                ];
            }
        }

        $this->writeClassManifest($classFolder, $classNumber, $perSubject, $targets, $subjectIds, $classSlug);
        $this->writeTargetsCsv($classFolder . DIRECTORY_SEPARATOR . 'question-targets.csv', $targets);
        $this->writeSummary($classFolder, $classNumber, $perSubject, $subjectIds, $classSlug);
        $this->writeResearchNotes($classFolder, $classNumber);

        $imagePct = $totalWritten > 0 ? round(100 * $totalImages / $totalWritten) : 0;

        $this->info("Class {$classNumber} generated question bank is ready.");
        $this->line('Folder: ' . $classFolder);
        $this->line('Subjects: ' . count($this->subjects));
        $this->line('Target per subject: ' . number_format($perSubject));
        $this->line("Total UNIQUE Class {$classNumber} questions: " . number_format($totalWritten));
        $this->line("Image questions: " . number_format($totalImages) . " ({$imagePct}%)");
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
        string $imageBaseUrl,
        array &$seen,
        array &$chapterIds,
        array &$topicIds
    ): array {
        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers);

        $category = in_array($subject, $this->localSubjects, true) ? 'local' : 'core';
        $imageTarget = (int) round($this->imageRatio * $count);

        $written = 0;
        $withImage = 0;
        $i = 0;
        $attempts = 0;
        $maxAttempts = max(4000, $count * 80);

        // Collect UNIQUE questions. While the picture quota is unmet we prefer
        // image questions, then fall back to any unique question for the rest.
        while ($written < $count && $attempts < $maxAttempts) {
            $attempts++;
            $i++;

            $needImage = $withImage < $imageTarget;
            $question = $this->makeQuestion($subject, $classNumber, $difficulty, $i);
            $hasImage = ! empty($question['image']);

            if ($needImage && ! $hasImage && $attempts < $maxAttempts - $count * 6) {
                continue; // keep hunting for image questions to hit the 80% quota
            }

            // Picture questions share a prompt ("How many apples?") but differ by the
            // image + answer, so the image is part of the identity, not just the text.
            $qText = trim((string) $question['question']);
            if ($qText === '') {
                continue;
            }
            $key = mb_strtolower($qText) . '|' . (string) ($question['image'] ?? '') . '|' . $question['answer'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            if (! isset($chapterIds[$question['chapter']])) {
                $chapterIds[$question['chapter']] = count($chapterIds) + 1;
            }
            if (! isset($topicIds[$question['topic']])) {
                $topicIds[$question['topic']] = count($topicIds) + 1;
            }

            $image = $hasImage ? $this->imageMeta($question['image'], $imageBaseUrl) : ['', ''];

            fputcsv($handle, [
                $classNumber,
                $subjectId,
                $chapterIds[$question['chapter']],
                $question['chapter'],
                $topicIds[$question['topic']],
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
                $category,
            ]);

            $written++;
            if ($hasImage) {
                $withImage++;
            }
        }

        fclose($handle);

        return ['written' => $written, 'with_image' => $withImage, 'target' => $count];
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
        $objects = array_keys($this->countingObjects());
        $maxCount = [1 => 50, 2 => 60, 3 => 60][$classNumber] ?? 60;

        // Decouple picture parameters from template selection: $k advances once per
        // full template cycle, so each template sees a fresh object/count/phrasing
        // (otherwise object = $i%8 stays locked to the template at $i%8).
        $k = intdiv($i, 8);
        $object = $objects[$k % count($objects)];
        $plural = $object . 's';

        // Counting band scales with difficulty (per-file dedup keeps the picture quota
        // satisfiable in every difficulty while harder bands reach larger numbers).
        $step = max(2, intdiv($maxCount, 10));
        $lo = max(1, ($difficulty - 1) * $step + 1);
        $hi = min($maxCount, $difficulty * $step + 5);
        $range = max(1, $hi - $lo + 1);
        $n = $lo + ($k % $range);
        $numHi = max($lo, min(20, $hi));
        $numRange = max(1, $numHi - $lo + 1);
        $numRecog = $lo + (($k + 2) % $numRange);

        $shapeSet = ['circle', 'square', 'triangle', 'rectangle'];
        $shape = $shapeSet[$k % count($shapeSet)];
        $a = $lo + (($k + intdiv($range, 2)) % $range);
        $b = 2 + (($k + 1) % (4 + $difficulty * 2));
        $money = (($k * 7 + $difficulty) % 91) + 5;

        // Picture addition (a+b) and picture comparison (top vs bottom) — small numbers.
        $addObject = $objects[($k + 2) % count($objects)];
        $oa = 1 + ($k % 6);
        $ob = 1 + (($k + 3) % 6);
        $cmpObject = $objects[($k + 5) % count($objects)];
        $ca = 3 + ($k % 5);
        $cb = 1 + (($k + 1) % 3);
        $countPhrase = [
            'How many ' . $plural . ' are in the picture?',
            'Count the ' . $plural . '. How many are there?',
            'Look at the picture and count the ' . $plural . '. How many?',
            'Look at the picture. What is the total number of ' . $plural . '?',
        ][$k % 4];

        $templates = [
            // IMAGE — counting (object x count x phrasing): the high-variety backbone.
            fn () => $this->mcq('Mathematics', 'Counting and Numbers', 'Counting objects',
                $countPhrase, (string) $n,
                [(string) max(1, $n - 1), (string) ($n + 1), (string) ($n + 2)],
                'Counting each ' . $object . ' one by one gives ' . $n . '.',
                'Touch each ' . $object . ' as you count.', 'en',
                'count-' . $object . '-' . $n),
            // IMAGE — number recognition card.
            fn () => $this->mcq('Mathematics', 'Counting and Numbers', 'Number recognition',
                'Which number is shown on the card?', (string) $numRecog,
                [(string) (($numRecog + 1) % 21), (string) (($numRecog + 4) % 21), (string) (($numRecog + 9) % 21)],
                'The card shows the number ' . $numRecog . '.',
                'Read the number on the card.', 'en',
                'number-' . $numRecog),
            // IMAGE — shape names.
            fn () => $this->mcq('Mathematics', 'Shapes and Patterns', 'Shape names',
                'Which shape is shown in the picture?', ucfirst($shape),
                array_values(array_diff(array_map('ucfirst', $shapeSet), [ucfirst($shape)])),
                'The picture shows a ' . $shape . '.', 'Look at the sides and corners.', 'en',
                'shape-' . $shape),
            // IMAGE — counting, "how many in all" phrasing on the same picture pool.
            fn () => $this->mcq('Mathematics', 'Counting and Numbers', 'How many in all',
                'There are some ' . $plural . ' in the picture. How many ' . $plural . ' are there in all?',
                (string) $n, [(string) ($n + 1), (string) max(1, $n - 2), (string) ($n + 3)],
                'Count the whole group to get ' . $n . '.', 'Count every ' . $object . '.', 'en',
                'count-' . $object . '-' . $n),
            // TEXT — addition.
            fn () => $this->mcq('Mathematics', 'Basic Operations', 'Addition',
                "{$a} + {$b} = ?", (string) ($a + $b),
                [(string) ($a + $b - 1), (string) ($a + $b + 1), (string) max(0, $a - $b)],
                'Adding ' . $a . ' and ' . $b . ' gives ' . ($a + $b) . '.', 'Count on from ' . $a . '.', 'en'),
            // TEXT — subtraction.
            fn () => $this->mcq('Mathematics', 'Basic Operations', 'Subtraction',
                ($a + $b) . " - {$b} = ?", (string) $a,
                [(string) max(0, $a - 1), (string) ($a + 1), (string) ($a + $b)],
                'Taking away ' . $b . ' from ' . ($a + $b) . ' leaves ' . $a . '.', 'Count back from ' . ($a + $b) . '.', 'en'),
            // TEXT — number after.
            fn () => $this->mcq('Mathematics', 'Counting and Numbers', 'Number order',
                'What number comes just after ' . $n . '?', (string) ($n + 1),
                [(string) max(0, $n - 1), (string) $n, (string) ($n + 2)],
                ($n + 1) . ' comes just after ' . $n . '.', 'Say the numbers in order.', 'en'),
            // TEXT — money (more for the harder bands).
            fn () => $this->mcq('Mathematics', 'Measurement, Time and Money', 'Nepali money',
                "A pencil costs Rs. {$money} and an eraser costs Rs. {$b}. How much do they cost together?",
                (string) ($money + $b), [(string) ($money + $b - 1), (string) ($money + $b + 2), (string) max(1, $money - $b)],
                'Add both prices to find the total.', 'Add the rupees together.', 'en'),
            // IMAGE — picture addition.
            fn () => $this->mcq('Mathematics', 'Basic Operations', 'Picture addition',
                "There are {$oa} {$addObject}s and {$ob} {$addObject}s in the picture. How many {$addObject}s in all?",
                (string) ($oa + $ob), [(string) ($oa + $ob + 1), (string) max(1, $oa + $ob - 1), (string) ($oa + $ob + 2)],
                "{$oa} + {$ob} = " . ($oa + $ob) . '.', 'Count both groups together.', 'en',
                "add-{$addObject}-{$oa}-{$ob}"),
            // IMAGE — picture comparison (how many more).
            fn () => $this->mcq('Mathematics', 'Comparison and Measurement', 'How many more',
                "The top row has {$ca} {$cmpObject}s and the bottom row has {$cb} {$cmpObject}s. How many more are in the top row?",
                (string) ($ca - $cb), [(string) ($ca - $cb + 1), (string) ($ca - $cb + 2), (string) max(0, $ca - $cb - 1)],
                "{$ca} − {$cb} = " . ($ca - $cb) . '.', 'Compare the two rows.', 'en',
                "compare-{$cmpObject}-{$ca}-{$cb}"),
        ];

        return $templates[$i % count($templates)]();
    }

    private function englishQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $k = intdiv($i, 9);

        // Letter cards A-Z (image = letter-<lowercase>.svg).
        $lIdx = $k % 26;
        $letter = chr(65 + $lIdx);
        $letterNext = chr(65 + (($lIdx + 1) % 26));
        $letterWrong = [chr(65 + (($lIdx + 5) % 26)), chr(65 + (($lIdx + 12) % 26)), chr(65 + (($lIdx + 19) % 26))];

        // Picture words mapped to existing icon assets.
        $words = [
            ['apple', 'count-apples-5'], ['book', 'book'], ['cat', 'cat'], ['dog', 'dog'], ['fish', 'fish'],
            ['sun', 'sun'], ['tree', 'tree'], ['ball', 'ball'], ['house', 'house'], ['cow', 'cow'],
            ['eye', 'eye'], ['doctor', 'doctor'], ['teacher', 'teacher'], ['farmer', 'farmer'],
        ];
        $wCount = count($words);
        $w = $words[$k % $wCount];
        $wordWrong = [$words[($k + 1) % $wCount][0], $words[($k + 3) % $wCount][0], $words[($k + 5) % $wCount][0]];
        $firstLetter = strtoupper($w[0][0]);
        $firstWrong = [chr(65 + ((ord($firstLetter) - 65 + 4) % 26)), chr(65 + ((ord($firstLetter) - 65 + 9) % 26)), chr(65 + ((ord($firstLetter) - 65 + 15) % 26))];

        $colors = ['red', 'blue', 'green', 'yellow', 'black', 'white', 'orange', 'pink'];
        $color = $colors[$k % count($colors)];
        $verbs = ['run', 'read', 'jump', 'write', 'sing', 'play', 'walk', 'eat', 'draw', 'dance'];
        $verb = $verbs[$k % count($verbs)];
        $pronouns = ['I', 'He', 'She', 'We', 'They'];
        $pronoun = $pronouns[$k % count($pronouns)];
        $vowelStart = in_array($firstLetter, ['A', 'E', 'I', 'O', 'U'], true);

        $templates = [
            // IMAGE — letter recognition card.
            fn () => $this->mcq('English', 'Letters and Sounds', 'Letter recognition',
                'Which letter is shown on the card?', $letter, $letterWrong,
                'The card shows the letter ' . $letter . '.', 'Read the big letter.', 'en', 'letter-' . strtolower($letter)),
            // IMAGE — picture word.
            fn () => $this->mcq('English', 'Words and Vocabulary', 'Picture words',
                'Which word matches the picture?', $w[0], $wordWrong,
                'The picture shows a ' . $w[0] . '.', 'Look carefully at the picture.', 'en', $w[1]),
            // IMAGE — beginning sound from a picture.
            fn () => $this->mcq('English', 'Letters and Sounds', 'Beginning sounds',
                'Which letter does the word in the picture start with?', $firstLetter, $firstWrong,
                ucfirst($w[0]) . ' starts with ' . $firstLetter . '.', 'Say the first sound.', 'en', $w[1]),
            // IMAGE — letter order on a card.
            fn () => $this->mcq('English', 'Letters and Sounds', 'Letter order',
                'Which letter comes right after the letter on the card?', $letterNext, $letterWrong,
                $letterNext . ' comes after ' . $letter . '.', 'Say the alphabet in order.', 'en', 'letter-' . strtolower($letter)),
            // TEXT — articles.
            fn () => $this->mcq('English', 'Grammar Basics', 'Articles',
                'Which is correct for one ' . $w[0] . '?', ($vowelStart ? 'an ' : 'a ') . $w[0],
                [($vowelStart ? 'a ' : 'an ') . $w[0], 'the are ' . $w[0], 'is ' . $w[0]],
                'Use "an" before a vowel sound, otherwise "a".', 'Listen to the first sound.', 'en'),
            // TEXT — colour words.
            fn () => $this->mcq('English', 'Colours and Describing', 'Colour words',
                'Which one is a colour word?', $color, [$verb, 'book', 'run'],
                ucfirst($color) . ' is a colour word.', 'Think of colours you see.', 'en'),
            // TEXT — action words.
            fn () => $this->mcq('English', 'Grammar Basics', 'Action words',
                'Which word is an action word (verb)?', $verb, [$color, 'table', 'Nepal'],
                ucfirst($verb) . ' tells an action.', 'An action word tells what someone does.', 'en'),
            // TEXT — pronouns.
            fn () => $this->mcq('English', 'Grammar Basics', 'Pronouns',
                'Choose the pronoun in: "' . $pronoun . ' can ' . $verb . '."', $pronoun, [$verb, 'can', 'word'],
                $pronoun . ' is used instead of a name.', 'A pronoun can replace a name.', 'en'),
            // TEXT — simple sentence order.
            fn () => $this->mcq('English', 'Sentences', 'Simple sentences',
                'Which is the correct sentence?', $pronoun . ' can ' . $verb . '.',
                [ucfirst($verb) . ' can ' . $pronoun . '.', 'Can ' . $verb . ' ' . $pronoun . '.', $pronoun . ' ' . $verb . ' can.'],
                'A sentence puts words in a clear order.', 'Read each option aloud.', 'en'),
        ];

        return $templates[$i % count($templates)]();
    }

    private function nepaliQuestion(int $classNumber, int $difficulty, int $i): array
    {
        $k = intdiv($i, 9);
        $cCount = count($this->nepConsonants);
        $vCount = count($this->nepVowels);
        $dCount = count($this->nepDigits);

        $cIdx = $k % $cCount;
        $cons = $this->nepConsonants[$cIdx];
        $consNext = $this->nepConsonants[($cIdx + 1) % $cCount];
        $consWrong = [$this->nepConsonants[($cIdx + 5) % $cCount], $this->nepConsonants[($cIdx + 11) % $cCount], $this->nepConsonants[($cIdx + 17) % $cCount]];

        $vIdx = $k % $vCount;
        $vowel = $this->nepVowels[$vIdx];
        $vowelWrong = [$this->nepVowels[($vIdx + 2) % $vCount], $this->nepVowels[($vIdx + 4) % $vCount], $this->nepVowels[($vIdx + 6) % $vCount]];

        $dIdx = $k % $dCount;
        $digit = $this->nepDigits[$dIdx];
        $digitWrong = [$this->nepDigits[($dIdx + 3) % $dCount], $this->nepDigits[($dIdx + 7) % $dCount], $this->nepDigits[($dIdx + 11) % $dCount]];

        // Nepali picture words mapped to existing icon assets.
        $picWords = [
            ['माछा', 'fish'], ['घर', 'house'], ['रुख', 'tree'], ['घाम', 'sun'], ['किताब', 'book'],
            ['बिरालो', 'cat'], ['कुकुर', 'dog'], ['बल', 'ball'], ['डाक्टर', 'doctor'], ['विद्यालय', 'school'],
            ['गाई', 'cow'], ['आँखा', 'eye'],
        ];
        $pCount = count($picWords);
        $pw = $picWords[$k % $pCount];
        $pwWrong = [$picWords[($k + 1) % $pCount][0], $picWords[($k + 2) % $pCount][0], $picWords[($k + 4) % $pCount][0]];

        $sentences = [
            ['राम विद्यालय जान्छ।', 'विद्यालय'], ['सीता किताब पढ्छिन्।', 'किताब'], ['मिना पानी पिउँछिन्।', 'पानी'],
            ['गाई घाँस खान्छ।', 'घाँस'], ['बालक खेल्छ।', 'बालक'], ['आमा खाना पकाउनुहुन्छ।', 'खाना'],
            ['हामी विद्यालय जान्छौं।', 'विद्यालय'], ['चरा आकाशमा उड्छ।', 'चरा'], ['फूल बगैंचामा फुल्छ।', 'फूल'],
        ];
        $sn = $sentences[$k % count($sentences)];
        $matraWords = [['कि', 'ि', 'इ-कार'], ['का', 'ा', 'आ-कार'], ['कु', 'ु', 'उ-कार'], ['के', 'े', 'ए-कार'], ['को', 'ो', 'ओ-कार']];
        $matra = $matraWords[$k % count($matraWords)];

        $templates = [
            // IMAGE — consonant recognition card.
            fn () => $this->mcq('Nepali', 'अक्षर चिनारी', 'व्यञ्जन पहिचान',
                'तलको कार्डमा देखाइएको अक्षर कुन हो?', $cons, $consWrong,
                "यो अक्षर '{$cons}' हो।", 'कार्डमा लेखिएको अक्षर हेर।', 'ne', 'akshar-c' . $cIdx),
            // IMAGE — vowel recognition card.
            fn () => $this->mcq('Nepali', 'अक्षर चिनारी', 'स्वर पहिचान',
                'तलको कार्डमा कुन स्वर अक्षर छ?', $vowel, $vowelWrong,
                "यो स्वर अक्षर '{$vowel}' हो।", 'स्वर अक्षर हेर।', 'ne', 'akshar-v' . $vIdx),
            // IMAGE — Devanagari numeral card.
            fn () => $this->mcq('Nepali', 'अङ्क चिनारी', 'अङ्क पहिचान',
                'तलको कार्डमा कुन अङ्क छ?', $digit, $digitWrong,
                "यो अङ्क '{$digit}' हो।", 'कार्डको अङ्क पढ।', 'ne', 'anka-' . $dIdx),
            // IMAGE — picture word.
            fn () => $this->mcq('Nepali', 'शब्द चिनारी', 'चित्र शब्द',
                'यो चित्रमा के देखाइएको छ?', $pw[0], $pwWrong,
                "चित्रमा {$pw[0]} छ।", 'चित्र राम्ररी हेर।', 'ne', $pw[1]),
            // IMAGE — letter order (card of the letter).
            fn () => $this->mcq('Nepali', 'अक्षर क्रम', 'पछि आउने अक्षर',
                "कार्डमा देखाइएको '{$cons}' पछि कुन अक्षर आउँछ?", $consNext, $consWrong,
                "अक्षर क्रममा {$cons} पछि {$consNext} आउँछ।", 'अक्षरहरू क्रमसँग भन।', 'ne', 'akshar-c' . $cIdx),
            // TEXT — vowel vs consonant type.
            fn () => $this->mcq('Nepali', 'अक्षर चिनारी', 'अक्षरको प्रकार',
                "'{$vowel}' कुन प्रकारको अक्षर हो?", 'स्वर', ['व्यञ्जन', 'अङ्क', 'वाक्य'],
                "'{$vowel}' स्वर अक्षर हो।", 'अ, आ, इ जस्ता अक्षर स्वर हुन्।', 'ne'),
            // TEXT — main word of a sentence.
            fn () => $this->mcq('Nepali', 'वाक्य अभ्यास', 'वाक्य बुझाइ',
                "वाक्य पढ: '{$sn[0]}' यस वाक्यमा मुख्य शब्द कुन हो?", $sn[1], ['ढोका', 'कापी', 'बाटो'],
                "वाक्यमा {$sn[1]} शब्द आएको छ।", 'वाक्य ध्यान दिएर पढ।', 'ne'),
            // TEXT — matra.
            fn () => $this->mcq('Nepali', 'मात्रा र शब्द', 'मात्रा चिनारी',
                "'{$matra[0]}' मा कुन मात्रा लागेको छ?", $matra[1], ['ा', 'ु', 'े'],
                "'{$matra[0]}' मा {$matra[2]} मात्रा लागेको छ।", 'अक्षरमा जोडिएको चिन्ह हेर।', 'ne'),
        ];

        return $templates[$i % count($templates)]();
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

        // Counting pictures (1..60), picture addition (a+b) and comparison (top vs bottom)
        // across every object — the backbone of the image questions.
        foreach (array_keys($this->countingObjects()) as $object) {
            foreach (range(1, 60) as $count) {
                File::put($folder . "/count-{$object}-{$count}.svg", $this->countingSvg($object, $count));
            }
            foreach (range(1, 6) as $a) {
                foreach (range(1, 6) as $b) {
                    File::put($folder . "/add-{$object}-{$a}-{$b}.svg", $this->additionSvg($object, $a, $b));
                }
            }
            foreach (range(3, 7) as $a) {
                foreach (range(1, 3) as $b) {
                    File::put($folder . "/compare-{$object}-{$a}-{$b}.svg", $this->compareSvg($object, $a, $b));
                }
            }
        }
        // Alias kept for older english picture templates.
        foreach (range(1, 20) as $count) {
            File::put($folder . "/count-apples-{$count}.svg", $this->countingSvg('apple', $count));
        }
        // Big single A-Z letters and numerals 0..20 for recognition questions.
        foreach (range('a', 'z') as $ch) {
            File::put($folder . '/letter-' . $ch . '.svg', $this->cardSvg(strtoupper($ch), '#4338ca'));
        }
        foreach (range(0, 20) as $num) {
            File::put($folder . "/number-{$num}.svg", $this->cardSvg((string) $num, '#0e7490'));
        }
        // Devanagari letter / vowel / numeral cards for Nepali recognition questions.
        foreach ($this->nepConsonants as $idx => $ch) {
            File::put($folder . "/akshar-c{$idx}.svg", $this->cardSvg($ch, '#b91c1c'));
        }
        foreach ($this->nepVowels as $idx => $ch) {
            File::put($folder . "/akshar-v{$idx}.svg", $this->cardSvg($ch, '#9333ea'));
        }
        foreach ($this->nepDigits as $idx => $ch) {
            File::put($folder . "/anka-{$idx}.svg", $this->cardSvg($ch, '#0e7490'));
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

    /** Object glyphs available for counting pictures. */
    private function countingObjects(): array
    {
        return [
            'apple' => 'apple', 'star' => 'star', 'ball' => 'ball', 'leaf' => 'leaf',
            'flower' => 'flower', 'fish' => 'fish', 'balloon' => 'balloon', 'banana' => 'banana',
            'grape' => 'grape', 'cup' => 'cup', 'kite' => 'kite', 'drum' => 'drum',
            'heart' => 'heart', 'car' => 'car', 'cookie' => 'cookie', 'pencil' => 'pencil',
        ];
    }

    private function countingSvg(string $object, int $count): string
    {
        $items = '';
        for ($i = 0; $i < $count; $i++) {
            $x = 26 + (($i % 10) * 21);
            $y = 34 + ((int) floor($i / 10) * 30);
            $items .= $this->countGlyph($object, $x, $y);
        }

        return $this->svgWrap($items);
    }

    private function countGlyph(string $object, int $x, int $y): string
    {
        return match ($object) {
            'star' => '<polygon points="' . $x . ',' . ($y - 9) . ' ' . ($x + 3) . ',' . ($y - 2) . ' ' . ($x + 9) . ',' . ($y - 2) . ' ' . ($x + 4) . ',' . ($y + 3) . ' ' . ($x + 6) . ',' . ($y + 9) . ' ' . $x . ',' . ($y + 5) . ' ' . ($x - 6) . ',' . ($y + 9) . ' ' . ($x - 4) . ',' . ($y + 3) . ' ' . ($x - 9) . ',' . ($y - 2) . ' ' . ($x - 3) . ',' . ($y - 2) . '" fill="#f59e0b"/>',
            'ball' => '<circle cx="' . $x . '" cy="' . $y . '" r="8" fill="#f97316"/><path d="M' . ($x - 8) . ' ' . $y . 'h16" stroke="#fff" stroke-width="2"/>',
            'leaf' => '<ellipse cx="' . $x . '" cy="' . $y . '" rx="9" ry="5" fill="#22c55e"/><path d="M' . ($x - 9) . ' ' . $y . 'h18" stroke="#15803d" stroke-width="1.5"/>',
            'flower' => '<circle cx="' . $x . '" cy="' . ($y - 6) . '" r="4" fill="#ec4899"/><circle cx="' . ($x + 6) . '" cy="' . $y . '" r="4" fill="#ec4899"/><circle cx="' . $x . '" cy="' . ($y + 6) . '" r="4" fill="#ec4899"/><circle cx="' . ($x - 6) . '" cy="' . $y . '" r="4" fill="#ec4899"/><circle cx="' . $x . '" cy="' . $y . '" r="3" fill="#fde047"/>',
            'fish' => '<ellipse cx="' . $x . '" cy="' . $y . '" rx="9" ry="6" fill="#38bdf8"/><polygon points="' . ($x + 8) . ',' . $y . ' ' . ($x + 14) . ',' . ($y - 5) . ' ' . ($x + 14) . ',' . ($y + 5) . '" fill="#0ea5e9"/>',
            'balloon' => '<ellipse cx="' . $x . '" cy="' . ($y - 2) . '" rx="7" ry="9" fill="#a855f7"/><path d="M' . $x . ' ' . ($y + 7) . 'v6" stroke="#6b7280" stroke-width="1.5"/>',
            'banana' => '<path d="M' . ($x - 8) . ' ' . ($y - 4) . 'q8 13 16 0 q-8 8 -16 0z" fill="#eab308"/>',
            'grape' => '<circle cx="' . ($x - 3) . '" cy="' . ($y + 2) . '" r="4" fill="#7c3aed"/><circle cx="' . ($x + 3) . '" cy="' . ($y + 2) . '" r="4" fill="#7c3aed"/><circle cx="' . $x . '" cy="' . ($y - 3) . '" r="4" fill="#7c3aed"/>',
            'cup' => '<rect x="' . ($x - 6) . '" y="' . ($y - 6) . '" width="12" height="13" rx="2" fill="#0ea5e9"/><path d="M' . ($x + 6) . ' ' . ($y - 3) . 'h4v6h-4" stroke="#0369a1" stroke-width="2" fill="none"/>',
            'kite' => '<polygon points="' . $x . ',' . ($y - 9) . ' ' . ($x + 7) . ',' . $y . ' ' . $x . ',' . ($y + 9) . ' ' . ($x - 7) . ',' . $y . '" fill="#f43f5e"/>',
            'drum' => '<rect x="' . ($x - 8) . '" y="' . ($y - 5) . '" width="16" height="12" rx="2" fill="#d97706"/><path d="M' . ($x - 8) . ' ' . ($y - 5) . 'l16 12M' . ($x + 8) . ' ' . ($y - 5) . 'l-16 12" stroke="#fde68a" stroke-width="1.5"/>',
            'heart' => '<path d="M' . $x . ' ' . ($y + 7) . ' C' . ($x - 9) . ' ' . ($y - 2) . ' ' . ($x - 4) . ' ' . ($y - 9) . ' ' . $x . ' ' . ($y - 3) . ' C' . ($x + 4) . ' ' . ($y - 9) . ' ' . ($x + 9) . ' ' . ($y - 2) . ' ' . $x . ' ' . ($y + 7) . ' Z" fill="#e11d48"/>',
            'car' => '<rect x="' . ($x - 9) . '" y="' . ($y - 2) . '" width="18" height="7" rx="2" fill="#2563eb"/><rect x="' . ($x - 5) . '" y="' . ($y - 7) . '" width="10" height="6" rx="2" fill="#60a5fa"/><circle cx="' . ($x - 5) . '" cy="' . ($y + 6) . '" r="2.5" fill="#111827"/><circle cx="' . ($x + 5) . '" cy="' . ($y + 6) . '" r="2.5" fill="#111827"/>',
            'cookie' => '<circle cx="' . $x . '" cy="' . $y . '" r="8" fill="#b45309"/><circle cx="' . ($x - 3) . '" cy="' . ($y - 2) . '" r="1.5" fill="#422006"/><circle cx="' . ($x + 3) . '" cy="' . ($y + 1) . '" r="1.5" fill="#422006"/><circle cx="' . $x . '" cy="' . ($y + 4) . '" r="1.5" fill="#422006"/>',
            'pencil' => '<rect x="' . ($x - 2) . '" y="' . ($y - 8) . '" width="5" height="13" rx="1" fill="#f59e0b"/><polygon points="' . ($x - 2) . ',' . ($y + 5) . ' ' . ($x + 3) . ',' . ($y + 5) . ' ' . ($x + 0.5) . ',' . ($y + 9) . '" fill="#92400e"/>',
            default => '<circle cx="' . $x . '" cy="' . $y . '" r="8" fill="#ef4444"/><path d="M' . $x . ' ' . ($y - 8) . 'q4-7 9-4" stroke="#15803d" stroke-width="2" fill="none"/>',
        };
    }

    private function additionSvg(string $object, int $a, int $b): string
    {
        $items = '';
        for ($i = 0; $i < $a; $i++) {
            $items .= $this->countGlyph($object, 26 + (($i % 3) * 22), 46 + (intdiv($i, 3) * 30));
        }
        $items .= '<text x="108" y="100" text-anchor="middle" font-family="Arial, sans-serif" font-size="40" font-weight="bold" fill="#334155">+</text>';
        for ($i = 0; $i < $b; $i++) {
            $items .= $this->countGlyph($object, 150 + (($i % 3) * 22), 46 + (intdiv($i, 3) * 30));
        }

        return $this->svgWrap($items);
    }

    private function compareSvg(string $object, int $a, int $b): string
    {
        $items = '';
        for ($i = 0; $i < $a; $i++) {
            $items .= $this->countGlyph($object, 26 + (($i % 7) * 28), 48);
        }
        $items .= '<line x1="16" y1="90" x2="224" y2="90" stroke="#94a3b8" stroke-width="2"/>';
        for ($i = 0; $i < $b; $i++) {
            $items .= $this->countGlyph($object, 26 + (($i % 7) * 28), 134);
        }

        return $this->svgWrap($items);
    }

    private function cardSvg(string $text, string $color): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180" role="img">'
            . '<rect width="240" height="180" rx="18" fill="#f8fafc"/>'
            . '<rect x="72" y="30" width="96" height="120" rx="16" fill="#ffffff" stroke="' . $color . '" stroke-width="5"/>'
            . '<text x="120" y="98" text-anchor="middle" font-family="Arial, sans-serif" font-size="76" font-weight="bold" fill="' . $color . '">' . htmlspecialchars($text, ENT_QUOTES) . '</text>'
            . '</svg>';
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
