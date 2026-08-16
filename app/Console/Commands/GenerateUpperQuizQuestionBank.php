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
        {--per-subject=1500 : Questions per subject}
        {--force : Overwrite generated CSV files}';

    protected $description = 'Generate original Nepal CDC-aligned quiz banks for Classes 4-10.';

    private array $headers = [
        'class_id', 'subject_id', 'chapter_id', 'chapter_name', 'topic_id', 'topic_name',
        'difficulty_score', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_answer', 'explanation', 'hint', 'estimated_time', 'language', 'status',
        'question_image_url', 'question_image_alt', 'category',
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

    private array $optionalSubjects = ['Optional Mathematics', 'Computer Science', 'Accountancy', 'Economics'];
    private array $localSubjects = ['Mother Tongue or Local Subject', 'Local Curriculum'];

    public function handle(): int
    {
        $base = $this->resolveBasePath((string) $this->option('base'));
        $classes = collect(explode(',', (string) $this->option('classes')))
            ->map(fn ($class) => (int) trim($class))
            ->filter(fn ($class) => $class >= 4 && $class <= 10)
            ->unique()
            ->values()
            ->all();
        $perSubject = max(500, min(2500, (int) $this->option('per-subject')));

        $total = 0;
        foreach ($classes as $classNumber) {
            $total += $this->generateClass($base, $classNumber, $perSubject);
        }

        $this->info('Upper question banks generated.');
        $this->line('Classes: ' . implode(', ', $classes));
        $this->line('Total UNIQUE questions generated: ' . number_format($total));

        return self::SUCCESS;
    }

    private function resolveBasePath(string $path): string
    {
        return Str::startsWith($path, ['/']) ? $path : base_path(trim($path, '/'));
    }

    private function categoryFor(string $subject): string
    {
        if (in_array($subject, $this->optionalSubjects, true)) {
            return 'optional';
        }
        if (in_array($subject, $this->localSubjects, true)) {
            return 'local';
        }

        return 'core';
    }

    private function generateClass(string $base, int $classNumber, int $perSubject): int
    {
        $classSlug = 'class-' . str_pad((string) $classNumber, 2, '0', STR_PAD_LEFT);
        $classFolder = $base . DIRECTORY_SEPARATOR . $classSlug;
        File::ensureDirectoryExists($classFolder);

        // Scale per-subject by band so the high-volume subjects (Math/Science/English/
        // optional electives) carry the class to target even though fact subjects (Health,
        // local, mother-tongue) have naturally smaller pools.
        $perSubject = $classNumber <= 5 ? max($perSubject, 2100) : ($classNumber <= 8 ? max($perSubject, 2600) : max($perSubject, 1700));

        $targets = [];
        $written = 0;
        $difficultyCounts = $this->allocate($perSubject, array_keys($this->difficultyWeights($classNumber)), $this->difficultyWeights($classNumber));

        foreach ($this->subjectsForClass($classNumber) as $subject) {
            // De-duplicate GLOBALLY per subject (across every difficulty), and keep
            // chapter/topic IDs stable for the whole subject.
            $seen = [];
            $chapterIds = [];
            $topicIds = [];

            foreach ($difficultyCounts as $difficulty => $count) {
                $folder = $classFolder . DIRECTORY_SEPARATOR . $this->difficultyFolderName((int) $difficulty);
                File::ensureDirectoryExists($folder);
                $path = $folder . DIRECTORY_SEPARATOR . Str::slug($subject) . '.csv';

                if (File::exists($path) && ! $this->option('force')) {
                    continue;
                }

                $stat = $this->writeCsv($path, $classNumber, $subject, (int) $difficulty, (int) $count, $seen, $chapterIds, $topicIds);
                $written += $stat['written'];
                $targets[] = [
                    'class' => $classNumber,
                    'subject' => $subject,
                    'subject_id' => $this->subjectIds[$subject] ?? '',
                    'difficulty' => (int) $difficulty,
                    'target_count' => (int) $count,
                    'actual_count' => $stat['written'],
                    'csv_file' => Str::after($path, base_path() . DIRECTORY_SEPARATOR),
                ];
            }
        }

        $this->writeTargetsCsv($classFolder . DIRECTORY_SEPARATOR . 'question-targets.csv', $targets);
        $this->writeManifest($classFolder, $classNumber, $perSubject, $targets);
        $this->writeResearchNotes($classFolder, $classNumber);

        $this->line("Class {$classNumber}: " . number_format($written) . ' unique questions.');

        return $written;
    }

    private function subjectsForClass(int $classNumber): array
    {
        if ($classNumber <= 5) {
            return ['Nepali', 'English', 'Mathematics', 'Science and Technology', 'Social Studies and Human Value Education', 'Health, Physical and Creative Arts', 'Mother Tongue or Local Subject'];
        }

        if ($classNumber <= 8) {
            return ['Nepali', 'English', 'Mathematics', 'Science and Technology', 'Social Studies and Human Value Education', 'Health, Physical and Creative Arts', 'Mother Tongue or Local Subject', 'Local Curriculum', 'Computer Science'];
        }

        return ['Nepali', 'English', 'Mathematics', 'Science and Technology', 'Social Studies', 'Optional Mathematics', 'Computer Science', 'Accountancy', 'Economics'];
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

    private function writeCsv(string $path, int $classNumber, string $subject, int $difficulty, int $count, array &$seen, array &$chapterIds, array &$topicIds): array
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $this->headers);

        $category = $this->categoryFor($subject);
        $written = 0;
        $i = 0;
        $attempts = 0;
        $maxAttempts = max(6000, $count * 90);

        while ($written < $count && $attempts < $maxAttempts) {
            $attempts++;
            $i++;

            $q = $this->questionFor($classNumber, $subject, $difficulty, $i);
            $qText = trim((string) $q['question']);
            if ($qText === '') {
                continue;
            }
            $key = mb_strtolower($qText) . '|' . $q['answer'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            if (! isset($chapterIds[$q['chapter']])) {
                $chapterIds[$q['chapter']] = count($chapterIds) + 1;
            }
            if (! isset($topicIds[$q['topic']])) {
                $topicIds[$q['topic']] = count($topicIds) + 1;
            }

            fputcsv($handle, [
                $classNumber,
                $this->subjectIds[$subject] ?? '',
                $chapterIds[$q['chapter']],
                $q['chapter'],
                $topicIds[$q['topic']],
                $q['topic'],
                $difficulty,
                $q['question'],
                $q['options'][0],
                $q['options'][1],
                $q['options'][2],
                $q['options'][3],
                $q['answer'],
                $q['explanation'],
                $q['hint'],
                $difficulty >= 8 ? 90 : ($difficulty >= 5 ? 75 : 60),
                $q['language'],
                'review',
                '',
                '',
                $category,
            ]);

            $written++;
        }

        fclose($handle);

        return ['written' => $written];
    }

    private function questionFor(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        return match ($subject) {
            'Nepali' => $this->nepali($classNumber, $difficulty, $i),
            'English' => $this->english($classNumber, $difficulty, $i),
            'Mathematics' => $this->math($classNumber, 'Mathematics', $difficulty, $i),
            'Optional Mathematics' => $this->optMath($classNumber, $difficulty, $i),
            'Science and Technology' => $this->science($classNumber, $difficulty, $i),
            'Social Studies and Human Value Education', 'Social Studies' => $this->social($classNumber, $subject, $difficulty, $i),
            'Health, Physical and Creative Arts' => $this->healthArts($classNumber, $difficulty, $i),
            'Computer Science' => $this->computer($classNumber, $difficulty, $i),
            'Accountancy' => $this->accountancy($classNumber, $difficulty, $i),
            'Economics' => $this->economics($classNumber, $difficulty, $i),
            default => $this->local($classNumber, $subject, $difficulty, $i),
        };
    }

    private function mcq(string $subject, string $chapter, string $topic, string $question, string $correct, array $wrong, string $explanation, string $hint, string $language = 'en'): array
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

        $answerIndex = abs((int) crc32($subject . $chapter . $question . $correct)) % 4;
        $options = [];
        $wrongIndex = 0;
        for ($slot = 0; $slot < 4; $slot++) {
            $options[$slot] = $slot === $answerIndex ? $correct : ($wrong[$wrongIndex++] ?? 'None of these');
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

            return [(string) ($n + 1), (string) max(0, $n - 1), (string) ($n + 2), (string) max(0, $n - 2), (string) ($n + 3)];
        }

        return ['Partly correct', 'Not correct', 'A different answer', 'None of these'];
    }

    // ── High-volume numeric subjects ────────────────────────────────────────────

    /**
     * Non-overlapping number band per difficulty so each difficulty produces
     * genuinely distinct (and progressively harder) questions. Returns [lo, span].
     */
    private function band(int $classNumber, int $difficulty, int $width = 14): array
    {
        $span = $width + $classNumber * 2;

        return [6 + ($difficulty - 1) * $span, $span];
    }

    private function math(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        $T = 11;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 16);
        $a = $lo + ($k % $span);
        $b = 2 + (($k + 7) % (4 + $difficulty * 2));
        $c = 2 + (($k + 3) % (3 + $difficulty));
        $q = 2 + (($k + 5) % (9 + $difficulty));
        $l = $lo + (($k + 2) % $span);
        $w = 2 + (($k + 9) % (5 + $difficulty));
        $pcts = [5, 10, 20, 25, 50];
        $pct = $pcts[$k % 5];
        $pbase = (20 + ($difficulty - 1) * 20) * (2 + ($k % 18));

        $templates = [
            fn () => $this->mcq($subject, 'Number System', 'Addition', "{$a} + {$b} = ?", (string) ($a + $b), [(string) ($a + $b - 1), (string) ($a + $b + 2), (string) ($a + $b + 10)], 'Add the two numbers.', 'Line up the place values.'),
            fn () => $this->mcq($subject, 'Number System', 'Subtraction', ($a + $b) . " - {$b} = ?", (string) $a, [(string) ($a - 1), (string) ($a + 1), (string) ($a + $b)], 'Subtract to find the difference.', 'Borrow if needed.'),
            fn () => $this->mcq($subject, 'Number System', 'Multiplication', "{$a} × {$c} = ?", (string) ($a * $c), [(string) ($a * $c - $c), (string) ($a * $c + $c), (string) ($a * ($c + 1))], 'Multiply the two numbers.', 'Use the times table.'),
            fn () => $this->mcq($subject, 'Number System', 'Division', ($c * $q) . " ÷ {$c} = ?", (string) $q, [(string) ($q + 1), (string) max(1, $q - 1), (string) ($q + 2)], ($c * $q) . ' ÷ ' . $c . ' = ' . $q . '.', 'How many groups of ' . $c . '?'),
            fn () => $this->mcq($subject, 'Geometry', 'Area of rectangle', "A rectangle is {$l} cm by {$w} cm. What is its area?", ($l * $w) . ' sq cm', [($l + $w) . ' sq cm', (2 * ($l + $w)) . ' sq cm', ($l * $w + $l) . ' sq cm'], 'Area = length × breadth.', 'Multiply the two sides.'),
            fn () => $this->mcq($subject, 'Geometry', 'Perimeter', "A rectangle is {$l} cm by {$w} cm. What is its perimeter?", (2 * ($l + $w)) . ' cm', [($l * $w) . ' cm', ($l + $w) . ' cm', (2 * $l + $w) . ' cm'], 'Perimeter = 2 × (length + breadth).', 'Add all four sides.'),
            fn () => $this->mcq($subject, 'Arithmetic', 'Percentage', "What is {$pct}% of {$pbase}?", (string) intdiv($pbase * $pct, 100), [(string) intdiv($pbase * $pct, 100) + 5, (string) max(0, intdiv($pbase * $pct, 100) - 5), (string) intdiv($pbase * ($pct + 5), 100)], $pct . '% of ' . $pbase . ' = ' . intdiv($pbase * $pct, 100) . '.', 'Multiply by ' . $pct . ' and divide by 100.'),
            fn () => $this->mcq($subject, 'Algebra', 'Simple equation', "If {$c}x = " . ($c * $q) . ', what is x?', (string) $q, [(string) ($q + 1), (string) max(1, $q - 1), (string) ($c + $q)], 'Divide both sides by ' . $c . '.', 'x = ' . ($c * $q) . ' ÷ ' . $c . '.'),
            fn () => $this->mcq($subject, 'Arithmetic', 'Average', "Find the average of {$a} and " . ($a + 2 * $c) . '.', (string) ($a + $c), [(string) ($a + $c + 1), (string) ($a + $c - 1), (string) ($a + 2 * $c)], 'Average = (sum) ÷ 2.', 'Add both and halve.'),
            fn () => $this->mcq($subject, 'Number System', 'Squares', "What is {$c}²?", (string) ($c * $c), [(string) ($c * $c + 1), (string) ($c * 2), (string) (($c + 1) * ($c + 1))], $c . '² = ' . $c . ' × ' . $c . ' = ' . ($c * $c) . '.', 'Multiply the number by itself.'),
            fn () => $this->mcq($subject, 'Fractions', 'Fraction of a quantity', 'What is 1/' . $c . ' of ' . ($c * $q) . '?', (string) $q, [(string) ($q + 1), (string) ($q + 2), (string) max(1, $q - 1)], '1/' . $c . ' of ' . ($c * $q) . ' = ' . $q . '.', 'Divide by ' . $c . '.'),
        ];

        return $templates[$i % $T]();
    }

    private function optMath(int $classNumber, int $difficulty, int $i): array
    {
        $T = 8;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 10);
        $a = 2 + ($k % (4 + $difficulty));
        $x = 2 + (($k + 3) % $span);
        $bb = $lo + (($k + 5) % $span);
        $cc = $a * $x + $bb;
        $nA = $lo + ($k % $span);
        $nB = $lo + (($k + 4) % $span);
        $nAB = 1 + (($k + 2) % (3 + $difficulty));
        $d = 2 + (($k + 1) % (4 + $difficulty));
        $first = $lo + (($k + 6) % $span);
        $term = 4 + (($k + 2) % (8 + $difficulty));
        $dx = 1 + (($k) % $span);

        $templates = [
            fn () => $this->mcq('Optional Mathematics', 'Algebra', 'Linear equation', "Solve: {$a}x + {$bb} = {$cc}", (string) $x, [(string) ($x + 1), (string) max(1, $x - 1), (string) ($x + 2)], $a . 'x = ' . ($cc - $bb) . '; x = ' . $x . '.', 'Move ' . $bb . ' to the other side, then divide.'),
            fn () => $this->mcq('Optional Mathematics', 'Sets', 'Union of sets', "If n(A)={$nA}, n(B)={$nB} and n(A∩B)={$nAB}, find n(A∪B).", (string) ($nA + $nB - $nAB), [(string) ($nA + $nB), (string) ($nA + $nB - $nAB + 1), (string) ($nA + $nB + $nAB)], 'n(A∪B) = n(A) + n(B) − n(A∩B).', 'Add the sets and subtract the overlap.'),
            fn () => $this->mcq('Optional Mathematics', 'Algebra', 'Evaluate expression', "If x={$x}, find the value of 3x + " . $bb . '.', (string) (3 * $x + $bb), [(string) (3 * $x + $bb + 3), (string) (3 * $x - $bb), (string) (2 * $x + $bb)], '3(' . $x . ') + ' . $bb . ' = ' . (3 * $x + $bb) . '.', 'Substitute x = ' . $x . '.'),
            fn () => $this->mcq('Optional Mathematics', 'Sequence and Series', 'Arithmetic sequence', "Find the {$term}th term of the sequence with first term {$first} and common difference {$d}.", (string) ($first + ($term - 1) * $d), [(string) ($first + $term * $d), (string) ($first + ($term - 1) * $d + 1), (string) ($first + ($term - 2) * $d)], 'tn = a + (n−1)d = ' . $first . ' + ' . ($term - 1) . '×' . $d . '.', 'Use tn = a + (n−1)d.'),
            fn () => $this->mcq('Optional Mathematics', 'Coordinate Geometry', 'Horizontal distance', "Find the distance between points (" . $dx . ", 3) and (" . ($dx + $a) . ", 3).", (string) $a . ' units', [($a + 1) . ' units', max(1, $a - 1) . ' units', ($a + 2) . ' units'], 'On a horizontal line the distance is the difference of x-values.', 'Subtract the x-coordinates.'),
            fn () => $this->mcq('Optional Mathematics', 'Algebra', 'Power', "What is 2^{$d}?", (string) (2 ** $d), [(string) (2 ** $d + 2), (string) (2 ** ($d - 1)), (string) ($d * 2)], '2 multiplied by itself ' . $d . ' times.', 'Double repeatedly.'),
            fn () => $this->mcq('Optional Mathematics', 'Trigonometry', 'Right triangle', "In a right-angled triangle the two legs are {$a} and " . ($a + 1) . ' and one angle is 90°. How many degrees are the other two angles together?', '90', ['180', '60', '45'], 'Angles of a triangle sum to 180°; one is 90°.', '180 − 90 = 90.'),
            fn () => $this->mcq('Optional Mathematics', 'Matrices', 'Order of matrix', "A matrix has {$a} rows and " . ($a + 1) . ' columns. What is its order?', $a . ' × ' . ($a + 1), [($a + 1) . ' × ' . $a, $a . ' × ' . $a, ($a + 1) . ' × ' . ($a + 1)], 'Order = rows × columns.', 'Rows first, then columns.'),
        ];

        return $templates[$i % $T]();
    }

    private function science(int $classNumber, int $difficulty, int $i): array
    {
        $T = 12;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 14);
        $s = $lo + ($k % $span);
        $t = 2 + (($k + 3) % (5 + $difficulty));
        $m = 2 + (($k + 5) % (6 + $difficulty * 2));
        $v = 2 + (($k + 7) % (4 + $difficulty));
        $acc = 2 + (($k + 2) % (4 + $difficulty));
        $f = $lo + (($k + 4) % $span);
        $dd = 2 + (($k + 6) % (5 + $difficulty));
        $len = $lo + (($k + 1) % $span);
        $facts = [
            ['Living Things', 'Plants', 'Which part of a plant makes food by photosynthesis?', 'leaf', ['root', 'stem', 'flower'], 'Leaves contain chlorophyll and make food.', 'Think of the green part.'],
            ['Living Things', 'Human body', 'Which organ pumps blood around the body?', 'heart', ['lung', 'liver', 'kidney'], 'The heart pumps blood.', 'It beats in your chest.'],
            ['Matter', 'States of matter', 'Water vapour turning into water is called what?', 'condensation', ['evaporation', 'melting', 'freezing'], 'Cooling vapour condenses to liquid.', 'Opposite of evaporation.'],
            ['Energy', 'Light', 'Which is a natural source of light?', 'Sun', ['bulb', 'torch', 'candle'], 'The Sun is a natural light source.', 'Think of daytime.'],
            ['Environment', 'Conservation', 'Which gas do plants take in for photosynthesis?', 'carbon dioxide', ['oxygen', 'nitrogen', 'hydrogen'], 'Plants absorb carbon dioxide.', 'We breathe it out.'],
            ['Electricity', 'Circuits', 'What flows through a wire in an electric circuit?', 'current', ['water', 'air', 'sound'], 'Electric current flows through the wire.', 'It carries charge.'],
            ['Matter', 'Acids and bases', 'What colour does blue litmus turn in acid?', 'red', ['green', 'yellow', 'blue'], 'Acids turn blue litmus red.', 'Remember: acid → red.'],
            ['Living Things', 'Classification', 'Animals that feed only on plants are called what?', 'herbivores', ['carnivores', 'omnivores', 'decomposers'], 'Herbivores eat plants.', 'Think of cows and goats.'],
            ['Energy', 'Heat', 'Heat transfer through direct contact is called what?', 'conduction', ['convection', 'radiation', 'reflection'], 'Conduction needs contact.', 'Like a hot spoon in tea.'],
            ['Universe', 'Solar system', 'Which planet is closest to the Sun?', 'Mercury', ['Venus', 'Earth', 'Mars'], 'Mercury is the nearest planet.', 'It is the smallest and hottest by day.'],
            ['Matter', 'Mixtures', 'Which method separates sand from water?', 'filtration', ['evaporation', 'condensation', 'melting'], 'Filtration traps the sand.', 'Use a filter paper.'],
            ['Living Things', 'Health', 'Which nutrient helps build and repair the body?', 'protein', ['fat', 'sugar', 'water'], 'Proteins build the body.', 'Found in pulses, eggs, milk.'],
        ];

        $templates = [
            fn () => $this->mcq('Science and Technology', 'Motion', 'Speed', "An object moves {$s} m in {$t} s. What is its speed?", (($s % $t === 0) ? intdiv($s, $t) : round($s / $t, 1)) . ' m/s', [($s + $t) . ' m/s', ($s * $t) . ' m/s', max(1, $s - $t) . ' m/s'], 'Speed = distance ÷ time.', 'Divide distance by time.'),
            fn () => $this->mcq('Science and Technology', 'Motion', 'Distance', "An object moves at {$v} m/s for {$t} s. How far does it travel?", ($v * $t) . ' m', [($v + $t) . ' m', ($v * $t + $v) . ' m', max(1, $v * $t - $t) . ' m'], 'Distance = speed × time.', 'Multiply speed by time.'),
            fn () => $this->mcq('Science and Technology', 'Matter', 'Density', "A body of mass " . ($m * $v) . " g has volume {$v} cm³. What is its density?", $m . ' g/cm³', [($m + 1) . ' g/cm³', max(1, $m - 1) . ' g/cm³', ($m + 2) . ' g/cm³'], 'Density = mass ÷ volume.', 'Divide mass by volume.'),
            fn () => $this->mcq('Science and Technology', 'Force', 'Newton\'s second law', "A mass of {$m} kg accelerates at {$acc} m/s². What force acts on it?", ($m * $acc) . ' N', [($m + $acc) . ' N', ($m * $acc + $m) . ' N', max(1, $m * $acc - $acc) . ' N'], 'Force = mass × acceleration.', 'F = ma.'),
            fn () => $this->mcq('Science and Technology', 'Work and Energy', 'Work done', "A force of {$f} N moves a body {$dd} m. How much work is done?", ($f * $dd) . ' J', [($f + $dd) . ' J', ($f * $dd + $f) . ' J', max(1, $f * $dd - $dd) . ' J'], 'Work = force × distance.', 'W = F × d.'),
            fn () => $this->mcq('Science and Technology', 'Measurement', 'Length conversion', "Convert {$len} m into centimetres.", ($len * 100) . ' cm', [($len * 10) . ' cm', ($len * 1000) . ' cm', ($len + 100) . ' cm'], '1 m = 100 cm.', 'Multiply by 100.'),
            fn () => $this->mcq('Science and Technology', 'Measurement', 'Mass conversion', "Convert {$dd} kg into grams.", ($dd * 1000) . ' g', [($dd * 100) . ' g', ($dd * 10) . ' g', ($dd + 1000) . ' g'], '1 kg = 1000 g.', 'Multiply by 1000.'),
            fn () => $facts[0] ? $this->factMcq('Science and Technology', $facts[($k) % count($facts)]) : $this->factMcq('Science and Technology', $facts[0]),
            fn () => $this->factMcq('Science and Technology', $facts[($k + 1) % count($facts)]),
            fn () => $this->factMcq('Science and Technology', $facts[($k + 3) % count($facts)]),
            fn () => $this->factMcq('Science and Technology', $facts[($k + 5) % count($facts)]),
            fn () => $this->factMcq('Science and Technology', $facts[($k + 7) % count($facts)]),
        ];

        return $templates[$i % $T]();
    }

    private function computer(int $classNumber, int $difficulty, int $i): array
    {
        $T = 8;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 12);
        $kb = $lo + ($k % $span);
        $bytes = $lo + (($k + 3) % $span);
        $dec = $k % 16;
        $bin = str_pad(decbin($dec), 4, '0', STR_PAD_LEFT);
        $mb = $lo + (($k + 5) % $span);
        $facts = [
            ['Computer Basics', 'Hardware', 'Which device is used to type input?', 'keyboard', ['monitor', 'speaker', 'printer'], 'A keyboard inputs text.', 'It has keys.'],
            ['Computer Basics', 'Output', 'Which device shows visual output?', 'monitor', ['keyboard', 'mouse', 'scanner'], 'A monitor displays output.', 'You look at it.'],
            ['Software', 'Types', 'Which is system software?', 'operating system', ['spreadsheet', 'web browser', 'game'], 'An OS manages the computer.', 'Windows and Linux are examples.'],
            ['Internet', 'Safety', 'What should you keep secret online?', 'password', ['username', 'school name', 'favourite colour'], 'Passwords must stay private.', 'Never share login secrets.'],
            ['Programming', 'Logic', 'A step-by-step set of instructions is called what?', 'algorithm', ['hardware', 'monitor', 'virus'], 'An algorithm is ordered steps.', 'Think of a recipe.'],
            ['Data', 'Files', 'What organises files on a computer?', 'folder', ['cable', 'battery', 'screen'], 'Folders hold files.', 'A digital container.'],
        ];

        $templates = [
            fn () => $this->mcq('Computer Science', 'Number System', 'Storage units', "How many bytes are in {$kb} KB?", ($kb * 1024) . ' bytes', [($kb * 1000) . ' bytes', ($kb * 8) . ' bytes', ($kb * 512) . ' bytes'], '1 KB = 1024 bytes.', 'Multiply by 1024.'),
            fn () => $this->mcq('Computer Science', 'Number System', 'Bits and bytes', "How many bits are in {$bytes} bytes?", ($bytes * 8) . ' bits', [($bytes * 4) . ' bits', ($bytes * 16) . ' bits', ($bytes * 1024) . ' bits'], '1 byte = 8 bits.', 'Multiply by 8.'),
            fn () => $this->mcq('Computer Science', 'Number System', 'KB in MB', "How many KB are in {$mb} MB?", ($mb * 1024) . ' KB', [($mb * 1000) . ' KB', ($mb * 8) . ' KB', ($mb * 256) . ' KB'], '1 MB = 1024 KB.', 'Multiply by 1024.'),
            fn () => $this->mcq('Computer Science', 'Number System', 'Decimal to binary', "What is the 4-bit binary of {$dec}?", $bin, [str_pad(decbin(($dec + 1) % 16), 4, '0', STR_PAD_LEFT), str_pad(decbin(($dec + 3) % 16), 4, '0', STR_PAD_LEFT), str_pad(decbin(($dec + 5) % 16), 4, '0', STR_PAD_LEFT)], $dec . ' in binary is ' . $bin . '.', 'Use place values 8-4-2-1.'),
            fn () => $this->mcq('Computer Science', 'Number System', 'Binary to decimal', "What is the decimal value of binary {$bin}?", (string) $dec, [(string) (($dec + 1) % 16), (string) (($dec + 2) % 16), (string) (($dec + 4) % 16)], 'Binary ' . $bin . ' = ' . $dec . '.', 'Add the place values that are 1.'),
            fn () => $this->factMcq('Computer Science', $facts[$k % count($facts)]),
            fn () => $this->factMcq('Computer Science', $facts[($k + 2) % count($facts)]),
            fn () => $this->factMcq('Computer Science', $facts[($k + 4) % count($facts)]),
        ];

        return $templates[$i % $T]();
    }

    private function accountancy(int $classNumber, int $difficulty, int $i): array
    {
        $T = 7;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 12);
        $cost = ($lo + ($k % $span)) * 10;
        $profit = (2 + (($k + 3) % (8 + $difficulty))) * 5;
        $sell = $cost + $profit;
        $loss = (2 + (($k + 5) % (6 + $difficulty))) * 5;
        $life = 2 + (($k + 1) % (4 + $difficulty));
        $deprBase = $life * (($lo + ($k % $span)) * 10);
        $facts = [
            ['Books of Account', 'Journal', 'Which book records transactions first?', 'journal', ['ledger', 'trial balance', 'balance sheet'], 'The journal is the book of original entry.', 'First record.'],
            ['Debit and Credit', 'Rules', 'When cash is received, cash account is...', 'debited', ['credited', 'ignored', 'closed'], 'Cash (an asset) increases on the debit side.', 'Assets increase on debit.'],
            ['Ledger', 'Posting', 'Journal entries are posted to the...', 'ledger', ['invoice', 'voucher', 'cheque'], 'Entries are posted account-wise to the ledger.', 'Account-wise record.'],
            ['Final Accounts', 'Profit', 'Profit arises when income is greater than...', 'expenses', ['assets', 'capital', 'cash'], 'Profit = income − expenses.', 'Compare income and expense.'],
        ];

        $templates = [
            fn () => $this->mcq('Accountancy', 'Profit and Loss', 'Profit', "Cost price is Rs. {$cost} and selling price is Rs. {$sell}. What is the profit?", 'Rs. ' . $profit, ['Rs. ' . ($profit + 10), 'Rs. ' . max(0, $profit - 10), 'Rs. ' . ($cost)], 'Profit = SP − CP.', 'Subtract cost from selling price.'),
            fn () => $this->mcq('Accountancy', 'Profit and Loss', 'Loss', "Cost price is Rs. " . ($cost) . " and selling price is Rs. " . ($cost - $loss) . ". What is the loss?", 'Rs. ' . $loss, ['Rs. ' . ($loss + 10), 'Rs. ' . max(0, $loss - 10), 'Rs. ' . $cost], 'Loss = CP − SP.', 'Subtract selling price from cost.'),
            fn () => $this->mcq('Accountancy', 'Profit and Loss', 'Selling price', "Cost is Rs. {$cost} and the trader wants Rs. {$profit} profit. What should the selling price be?", 'Rs. ' . $sell, ['Rs. ' . ($sell + 10), 'Rs. ' . ($cost - $profit), 'Rs. ' . $cost], 'SP = CP + profit.', 'Add the profit to the cost.'),
            fn () => $this->mcq('Accountancy', 'Depreciation', 'Straight line', "An asset costs Rs. {$deprBase} with no salvage value and a {$life}-year life. What is the yearly depreciation (straight line)?", 'Rs. ' . intdiv($deprBase, $life), ['Rs. ' . (intdiv($deprBase, $life) + 50), 'Rs. ' . max(0, intdiv($deprBase, $life) - 50), 'Rs. ' . $deprBase], 'Depreciation = cost ÷ life.', 'Divide cost by years.'),
            fn () => $this->factMcq('Accountancy', $facts[$k % count($facts)]),
            fn () => $this->factMcq('Accountancy', $facts[($k + 1) % count($facts)]),
            fn () => $this->factMcq('Accountancy', $facts[($k + 2) % count($facts)]),
        ];

        return $templates[$i % $T]();
    }

    private function economics(int $classNumber, int $difficulty, int $i): array
    {
        $T = 7;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 12);
        $price = ($lo + ($k % $span)) * 5;
        $qty = $lo + (($k + 3) % $span);
        $old = ($lo + ($k % $span)) * 10;
        $rise = (1 + (($k + 2) % (4 + $difficulty))) * 5;
        $pop = 4 + (($k) % (6 + $difficulty));
        $total = $pop * (($lo + ($k % $span)) * 100);
        $facts = [
            ['Basic Concepts', 'Needs and wants', 'Which of these is a basic need?', 'food', ['television', 'jewellery', 'video game'], 'Food is essential for survival.', 'Think of survival.'],
            ['Production', 'Factors', 'Which factor of production refers to human effort?', 'labour', ['land', 'capital', 'profit'], 'Labour is human work.', 'Think of workers.'],
            ['Market', 'Demand', 'Demand is desire backed by the ability to...', 'pay', ['dream', 'wait', 'travel'], 'Demand needs willingness and ability to pay.', 'Buying power matters.'],
            ['Money', 'Functions', 'Money mainly works as a medium of...', 'exchange', ['storage only', 'transport', 'production'], 'Money helps exchange goods.', 'Used to buy and sell.'],
        ];

        $templates = [
            fn () => $this->mcq('Economics', 'Market', 'Total revenue', "If price is Rs. {$price} and {$qty} units are sold, what is the total revenue?", 'Rs. ' . ($price * $qty), ['Rs. ' . ($price + $qty), 'Rs. ' . ($price * $qty + $price), 'Rs. ' . ($price * ($qty - 1))], 'Total revenue = price × quantity.', 'Multiply price by quantity.'),
            fn () => $this->mcq('Economics', 'Price', 'Percentage rise', "A price rose from Rs. {$old} by " . intdiv($rise, 5) * 5 . "%. What is the rise in rupees?", 'Rs. ' . intdiv($old * (intdiv($rise, 5) * 5), 100), ['Rs. ' . (intdiv($old * (intdiv($rise, 5) * 5), 100) + 10), 'Rs. ' . max(0, intdiv($old * (intdiv($rise, 5) * 5), 100) - 10), 'Rs. ' . $old], 'Rise = old price × rate ÷ 100.', 'Apply the percentage to the old price.'),
            fn () => $this->mcq('Economics', 'National Income', 'Per capita', "A community's total income is Rs. {$total} and population is {$pop}. What is the per-capita income?", 'Rs. ' . intdiv($total, $pop), ['Rs. ' . (intdiv($total, $pop) + 100), 'Rs. ' . max(0, intdiv($total, $pop) - 100), 'Rs. ' . $total], 'Per-capita income = total income ÷ population.', 'Divide total by people.'),
            fn () => $this->factMcq('Economics', $facts[$k % count($facts)]),
            fn () => $this->factMcq('Economics', $facts[($k + 1) % count($facts)]),
            fn () => $this->factMcq('Economics', $facts[($k + 2) % count($facts)]),
            fn () => $this->factMcq('Economics', $facts[($k + 3) % count($facts)]),
        ];

        return $templates[$i % $T]();
    }

    // ── Language & humanities (word/fact pools + templated comprehension) ────────

    private function english(int $classNumber, int $difficulty, int $i): array
    {
        $T = 11;
        $k = intdiv($i, $T);
        $syn = [['big', 'large', ['small', 'thin', 'short']], ['happy', 'glad', ['sad', 'angry', 'tired']], ['fast', 'quick', ['slow', 'late', 'quiet']], ['begin', 'start', ['stop', 'end', 'close']], ['brave', 'bold', ['weak', 'shy', 'afraid']], ['rich', 'wealthy', ['poor', 'empty', 'cheap']], ['smart', 'clever', ['dull', 'silly', 'lazy']], ['calm', 'peaceful', ['noisy', 'wild', 'busy']], ['huge', 'enormous', ['tiny', 'narrow', 'light']], ['reply', 'answer', ['ask', 'call', 'shout']], ['close', 'shut', ['open', 'lock', 'push']], ['gift', 'present', ['debt', 'loan', 'bill']], ['easy', 'simple', ['hard', 'tough', 'complex']], ['neat', 'tidy', ['messy', 'dirty', 'rough']], ['error', 'mistake', ['fact', 'truth', 'rule']]];
        $ant = [['hot', 'cold', ['warm', 'cool', 'wet']], ['up', 'down', ['top', 'high', 'over']], ['day', 'night', ['noon', 'dawn', 'week']], ['true', 'false', ['real', 'sure', 'fair']], ['open', 'close', ['enter', 'lock', 'push']], ['full', 'empty', ['half', 'wide', 'deep']], ['win', 'lose', ['play', 'tie', 'draw']], ['buy', 'sell', ['pay', 'earn', 'keep']], ['light', 'dark', ['bright', 'shade', 'grey']], ['young', 'old', ['new', 'fresh', 'baby']], ['near', 'far', ['close', 'next', 'here']], ['rise', 'fall', ['climb', 'jump', 'lift']], ['begin', 'end', ['mid', 'pause', 'start']], ['strong', 'weak', ['firm', 'soft', 'thin']], ['accept', 'reject', ['agree', 'allow', 'admit']]];
        $tense = [['go', 'went'], ['eat', 'ate'], ['run', 'ran'], ['see', 'saw'], ['write', 'wrote'], ['take', 'took'], ['give', 'gave'], ['come', 'came'], ['buy', 'bought'], ['bring', 'brought'], ['teach', 'taught'], ['think', 'thought'], ['drink', 'drank'], ['swim', 'swam'], ['sing', 'sang']];
        $plural = [['child', 'children'], ['man', 'men'], ['woman', 'women'], ['tooth', 'teeth'], ['foot', 'feet'], ['mouse', 'mice'], ['leaf', 'leaves'], ['knife', 'knives'], ['city', 'cities'], ['baby', 'babies'], ['box', 'boxes'], ['bus', 'buses'], ['class', 'classes'], ['story', 'stories'], ['life', 'lives']];
        $names = ['Ram', 'Sita', 'Mina', 'Hari', 'Gita', 'Bikash', 'Anita', 'Kumar'];
        $name = $names[$k % count($names)];
        // Numeric word problems are banded by difficulty so each band is distinct.
        [$lo, $span] = $this->band($classNumber, $difficulty, 9);
        $p1 = $lo + ($k % $span);
        $p2 = $lo + (intdiv($k, $span) % $span);
        $buy = 2 + ($k % 9);
        $price = $lo + (($k + 5) % $span);
        $cls = 2 + ($k % (3 + $difficulty));
        $per = $lo + (($k + 2) % $span);

        $sy = $syn[$k % count($syn)];
        $an = $ant[$k % count($ant)];
        $tn = $tense[$k % count($tense)];
        $pl = $plural[$k % count($plural)];

        $templates = [
            fn () => $this->mcq('English', 'Vocabulary', 'Synonyms', "Which word is closest in meaning to '{$sy[0]}'?", $sy[1], $sy[2], "'{$sy[1]}' means the same as '{$sy[0]}'.", 'Look for the same meaning.'),
            fn () => $this->mcq('English', 'Vocabulary', 'Antonyms', "Which word is the opposite of '{$an[0]}'?", $an[1], $an[2], "The opposite of '{$an[0]}' is '{$an[1]}'.", 'Think of the reverse.'),
            fn () => $this->mcq('English', 'Grammar', 'Past tense', "What is the past tense of '{$tn[0]}'?", $tn[1], [$tn[0] . 'ed', $tn[0] . 'd', $tn[0] . 'en'], "The past tense of '{$tn[0]}' is '{$tn[1]}'.", 'It is an irregular verb.'),
            fn () => $this->mcq('English', 'Grammar', 'Plurals', "What is the plural of '{$pl[0]}'?", $pl[1], [$pl[0] . 's', $pl[0] . 'es', $pl[0] . "'s"], "The plural of '{$pl[0]}' is '{$pl[1]}'.", 'It is an irregular plural.'),
            fn () => $this->mcq('English', 'Reading Comprehension', 'Word problem', "{$name} read {$p1} pages in the morning and {$p2} pages at night. How many pages in all?", (string) ($p1 + $p2), [(string) ($p1 + $p2 - 1), (string) ($p1 + $p2 + 2), (string) ($p2)], $name . ' read ' . $p1 . ' + ' . $p2 . ' = ' . ($p1 + $p2) . ' pages.', 'Add both numbers.'),
            fn () => $this->mcq('English', 'Grammar', 'Articles', "Choose the correct article: '___ " . $sy[0] . " idea'.", in_array(strtolower($sy[0][0]), ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a', [in_array(strtolower($sy[0][0]), ['a', 'e', 'i', 'o', 'u'], true) ? 'a' : 'an', 'the', 'no article'], 'Use "an" before a vowel sound.', 'Listen to the first sound.'),
            fn () => $this->mcq('English', 'Grammar', 'Subject-verb agreement', "Choose the correct verb: '{$name} ___ to school every day.'", 'goes', ['go', 'going', 'gone'], 'A singular subject takes "goes".', 'He/She → goes.'),
            fn () => $this->mcq('English', 'Vocabulary', 'Word category', "Which of these is an action word (verb)?", $tn[0], [$sy[0], $an[0], 'happy'], "'{$tn[0]}' is a verb.", 'A verb shows action.'),
            fn () => $this->mcq('English', 'Punctuation', 'Sentence ending', "Which mark ends a question?", 'question mark', ['full stop', 'comma', 'colon'], 'A question ends with "?".', 'Think of asking.'),
            fn () => $this->mcq('English', 'Reading Comprehension', 'Money word problem', "{$name} bought {$buy} pens at Rs. {$price} each. How much did {$name} pay in all?", 'Rs. ' . ($buy * $price), ['Rs. ' . ($buy * $price - $price), 'Rs. ' . ($buy + $price), 'Rs. ' . ($buy * $price + $buy)], $buy . ' × Rs. ' . $price . ' = Rs. ' . ($buy * $price) . '.', 'Multiply the number by the price.'),
            fn () => $this->mcq('English', 'Reading Comprehension', 'Counting word problem', "A school has {$cls} classes with {$per} students in each. How many students are there in all?", (string) ($cls * $per), [(string) ($cls * $per - $per), (string) ($cls + $per), (string) ($cls * $per + $cls)], $cls . ' × ' . $per . ' = ' . ($cls * $per) . ' students.', 'Multiply classes by students per class.'),
        ];

        return $templates[$i % $T]();
    }

    private function nepali(int $classNumber, int $difficulty, int $i): array
    {
        $T = 9;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 8);
        $g1 = $lo + ($k % $span);
        $g2 = 2 + (($k + 3) % max(2, intdiv($span, 2)));
        $h1 = $lo + (($k + 5) % $span);
        $h2 = $lo + (intdiv($k, $span) % $span);
        $syn = [['ठूलो', 'विशाल', ['सानो', 'पातलो', 'छोटो']], ['खुसी', 'प्रसन्न', ['दुःखी', 'रिसाएको', 'थकित']], ['राम्रो', 'सुन्दर', ['नराम्रो', 'फोहोर', 'कुरूप']], ['छिटो', 'द्रुत', ['ढिलो', 'सुस्त', 'अल्छी']], ['बलियो', 'सबल', ['कमजोर', 'पातलो', 'नरम']], ['धेरै', 'प्रशस्त', ['थोरै', 'कम', 'अलि']]];
        $ant = [['उज्यालो', 'अँध्यारो', ['सेतो', 'रातो', 'पहेँलो']], ['दिन', 'रात', ['बिहान', 'साँझ', 'हप्ता']], ['ठूलो', 'सानो', ['लामो', 'चौडा', 'अग्लो']], ['नयाँ', 'पुरानो', ['ताजा', 'फेरि', 'अहिले']], ['माथि', 'तल', ['अगाडि', 'पछाडि', 'बीच']], ['सत्य', 'झूट', ['ठीक', 'सही', 'न्याय']]];
        $shabda = [['विद्यालय', 'नाम'], ['पढ्छ', 'क्रिया'], ['राम्रो', 'विशेषण'], ['छिटो', 'क्रियाविशेषण'], ['ऊ', 'सर्वनाम'], ['र', 'समुच्चयबोधक']];
        $sy = $syn[$k % count($syn)];
        $an = $ant[$k % count($ant)];
        $sh = $shabda[$k % count($shabda)];
        $sentences = [['राम विद्यालय जान्छ।', 'विद्यालय'], ['सीता किताब पढ्छिन्।', 'किताब'], ['मिना पानी पिउँछिन्।', 'पानी'], ['गाई घाँस खान्छ।', 'घाँस'], ['चरा आकाशमा उड्छ।', 'चरा'], ['किसान खेतमा काम गर्छ।', 'किसान']];
        $sn = $sentences[$k % count($sentences)];

        $templates = [
            fn () => $this->mcq('Nepali', 'शब्दभण्डार', 'पर्यायवाची', "'{$sy[0]}' को पर्यायवाची शब्द कुन हो?", $sy[1], $sy[2], "'{$sy[0]}' को अर्थ '{$sy[1]}' हो।", 'उही अर्थ भएको शब्द खोज।', 'ne'),
            fn () => $this->mcq('Nepali', 'शब्दभण्डार', 'विपरीतार्थक', "'{$an[0]}' को विपरीतार्थक शब्द कुन हो?", $an[1], $an[2], "'{$an[0]}' को उल्टो '{$an[1]}' हो।", 'उल्टो अर्थ भएको शब्द खोज।', 'ne'),
            fn () => $this->mcq('Nepali', 'व्याकरण', 'शब्दभेद', "'{$sh[0]}' कुन शब्दभेद अन्तर्गत पर्छ?", $sh[1], ['नाम', 'क्रिया', 'विशेषण'], "'{$sh[0]}' {$sh[1]} हो।", 'शब्दको काम हेर।', 'ne'),
            fn () => $this->mcq('Nepali', 'वाक्य अभ्यास', 'मुख्य शब्द', "वाक्य पढ: '{$sn[0]}' यसमा मुख्य कर्ता/शब्द कुन हो?", $sn[1], ['ढोका', 'कापी', 'बाटो'], "वाक्यमा '{$sn[1]}' मुख्य शब्द हो।", 'वाक्य ध्यान दिएर पढ।', 'ne'),
            fn () => $this->mcq('Nepali', 'व्याकरण', 'शुद्ध वाक्य', 'कुन वाक्य शुद्ध छ?', 'म विद्यालय जान्छु।', ['म विद्यालय जान्छ।', 'म विद्यालय जान्छिन्।', 'म विद्यालय जान्छौ।'], 'कर्ता "म" सँग क्रिया "जान्छु" मिल्छ।', 'कर्ता र क्रिया मिलाऊ।', 'ne'),
            fn () => $this->mcq('Nepali', 'विराम चिन्ह', 'पूर्णविराम', 'सामान्य कथन वाक्यको अन्त्यमा कुन चिन्ह आउँछ?', 'पूर्णविराम', ['प्रश्नवाचक', 'अल्पविराम', 'विस्मयादिबोधक'], 'सामान्य वाक्यमा पूर्णविराम लाग्छ।', 'वाक्यको अन्त्य सम्झ।', 'ne'),
            fn () => $this->mcq('Nepali', 'शब्द बनोट', 'अक्षर गणना', "'{$sn[1]}' शब्दमा कति अक्षर छन्?", (string) mb_strlen($sn[1]), [(string) (mb_strlen($sn[1]) + 1), (string) max(1, mb_strlen($sn[1]) - 1), (string) (mb_strlen($sn[1]) + 2)], "'{$sn[1]}' मा " . mb_strlen($sn[1]) . ' अक्षर छन्।', 'अक्षर गन।', 'ne'),
            fn () => $this->mcq('Nepali', 'व्यावहारिक गणित', 'शब्द समस्या', "रामसँग {$g1} वटा आँप छन्। उनले {$g2} वटा साथीलाई दिए। अब कति आँप बाँकी छन्?", (string) ($g1 - $g2), [(string) ($g1 - $g2 + 1), (string) ($g1 + $g2), (string) max(0, $g1 - $g2 - 1)], $g1 . ' − ' . $g2 . ' = ' . ($g1 - $g2) . ' आँप बाँकी।', 'घटाऊ।', 'ne'),
            fn () => $this->mcq('Nepali', 'व्यावहारिक गणित', 'शब्द समस्या', "एउटा कक्षामा {$h1} जना केटा र {$h2} जना केटी छन्। जम्मा कति विद्यार्थी छन्?", (string) ($h1 + $h2), [(string) ($h1 + $h2 - 1), (string) ($h1 + $h2 + 2), (string) $h1], $h1 . ' + ' . $h2 . ' = ' . ($h1 + $h2) . ' विद्यार्थी।', 'जोड।', 'ne'),
        ];

        return $templates[$i % $T]();
    }

    private function social(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        $T = 7;
        $k = intdiv($i, $T);
        $startYear = 1995 + (($difficulty - 1) * 8) + ($k % 8);
        $years = 3 + (($k + 3) % (12 + $difficulty * 3));
        $units = 3 + ($k % (5 + $difficulty));
        $muni = 2 + (($k + 2) % (3 + $difficulty));
        $facts = [
            ['Geography', 'Provinces', 'How many provinces does Nepal have?', '7', ['5', '6', '8'], 'Nepal is divided into 7 provinces.', 'Federal structure.'],
            ['Geography', 'Physical regions', 'Which region of Nepal has the highest mountains?', 'Himalayan', ['Terai', 'Hilly', 'Inner Terai'], 'The Himalayan region has the highest peaks.', 'Think of the north.'],
            ['Civics', 'Rights and duties', 'Which is a duty of a good citizen?', 'obey the law', ['avoid voting', 'damage property', 'evade tax'], 'Obeying the law is a civic duty.', 'Responsible behaviour.'],
            ['History', 'Unification', 'Who is known for the unification of Nepal?', 'Prithvi Narayan Shah', ['Amshuverma', 'Janak', 'Araniko'], 'Prithvi Narayan Shah unified Nepal.', 'Shah dynasty founder.'],
            ['Human Values', 'Cooperation', 'Which action shows cooperation?', 'working together', ['fighting', 'cheating', 'ignoring'], 'Cooperation means working together.', 'Teamwork.'],
            ['Economy', 'Occupation', 'The main occupation of most Nepali people is...', 'agriculture', ['mining', 'shipping', 'banking'], 'Most people depend on agriculture.', 'Think of farming.'],
            ['Geography', 'Neighbours', 'Nepal lies between India and which country?', 'China', ['Bhutan', 'Bangladesh', 'Pakistan'], 'Nepal is between India and China.', 'To the north.'],
            ['Civics', 'Government', 'In a democracy, who chooses the representatives?', 'the people', ['the army', 'the king', 'judges'], 'People elect representatives by voting.', 'Through elections.'],
        ];
        $fa = $facts[$k % count($facts)];

        $templates = [
            fn () => $this->factMcq($subject, $fa),
            fn () => $this->factMcq($subject, $facts[($k + 1) % count($facts)]),
            fn () => $this->factMcq($subject, $facts[($k + 3) % count($facts)]),
            fn () => $this->factMcq($subject, $facts[($k + 5) % count($facts)]),
            fn () => $this->mcq($subject, 'History', 'Timeline', "If an event happened in {$startYear} BS and another {$years} years later, in which year (BS) was the second event?", (string) ($startYear + $years), [(string) ($startYear + $years + 1), (string) ($startYear + $years - 1), (string) ($startYear)], ($startYear) . ' + ' . $years . ' = ' . ($startYear + $years) . '.', 'Add the years.'),
            fn () => $this->mcq($subject, 'Civics', 'Local government', "A rural municipality has {$units} wards and a town has {$muni} wards. How many wards in total?", (string) ($units + $muni), [(string) ($units + $muni + 1), (string) ($units + $muni - 1), (string) ($units)], $units . ' + ' . $muni . ' = ' . ($units + $muni) . ' wards.', 'Add the wards.'),
            fn () => $this->mcq($subject, 'Geography', 'Map reading', 'On a map, which direction is usually at the top?', 'North', ['South', 'East', 'West'], 'Maps usually show north at the top.', 'Remember NEWS.'),
        ];

        return $templates[$i % $T]();
    }

    private function healthArts(int $classNumber, int $difficulty, int $i): array
    {
        $T = 8;
        $k = intdiv($i, $T);
        [$lo, $span] = $this->band($classNumber, $difficulty, 10);
        $bpm = 60 + (($lo + $k) % 40);
        $mins = 2 + ($k % (4 + $difficulty));
        $players = $lo + ($k % $span);
        $teams = 2 + (($k + 3) % (4 + $difficulty));
        $facts = [
            ['Health', 'Hygiene', 'Which habit best prevents the spread of germs?', 'washing hands with soap', ['eating uncovered food', 'sharing combs', 'skipping baths'], 'Handwashing removes germs.', 'Hygiene first.'],
            ['Health', 'Nutrition', 'Which food group gives the body quick energy?', 'carbohydrates', ['vitamins only', 'water', 'fibre only'], 'Carbohydrates give energy.', 'Rice and bread.'],
            ['Physical Education', 'Fitness', 'Why is regular exercise important?', 'keeps the body fit', ['makes us weak', 'stops growth', 'causes illness'], 'Exercise builds fitness.', 'Movement is health.'],
            ['Creative Arts', 'Colour', 'Mixing blue and yellow paint makes which colour?', 'green', ['purple', 'orange', 'brown'], 'Blue + yellow = green.', 'Primary colour mixing.'],
            ['Creative Arts', 'Colour', 'Mixing red and yellow paint makes which colour?', 'orange', ['green', 'purple', 'grey'], 'Red + yellow = orange.', 'Primary colour mixing.'],
            ['Safety', 'First aid', 'What should you do first for a small cut?', 'clean it', ['rub mud', 'ignore it', 'hide it'], 'Cleaning prevents infection.', 'Hygiene first.'],
            ['Physical Education', 'Sports', 'How many players are in a standard football team on the field?', '11', ['9', '10', '12'], 'A football team fields 11 players.', 'Think of the line-up.'],
            ['Health', 'Disease', 'Which is spread by mosquito bites?', 'malaria', ['cold', 'fracture', 'toothache'], 'Mosquitoes spread malaria.', 'Use nets to prevent it.'],
        ];

        $templates = [
            fn () => $this->factMcq('Health, Physical and Creative Arts', $facts[$k % count($facts)]),
            fn () => $this->factMcq('Health, Physical and Creative Arts', $facts[($k + 1) % count($facts)]),
            fn () => $this->factMcq('Health, Physical and Creative Arts', $facts[($k + 2) % count($facts)]),
            fn () => $this->factMcq('Health, Physical and Creative Arts', $facts[($k + 3) % count($facts)]),
            fn () => $this->factMcq('Health, Physical and Creative Arts', $facts[($k + 5) % count($facts)]),
            fn () => $this->factMcq('Health, Physical and Creative Arts', $facts[($k + 7) % count($facts)]),
            fn () => $this->mcq('Health, Physical and Creative Arts', 'Physical Education', 'Heart rate', "If a heart beats {$bpm} times a minute, how many times does it beat in {$mins} minutes?", (string) ($bpm * $mins), [(string) ($bpm * $mins - $bpm), (string) ($bpm + $mins), (string) ($bpm * $mins + $mins)], $bpm . ' × ' . $mins . ' = ' . ($bpm * $mins) . ' beats.', 'Multiply beats per minute by minutes.'),
            fn () => $this->mcq('Health, Physical and Creative Arts', 'Sports', 'Team count', "There are {$teams} football teams with {$players} players each. How many players in all?", (string) ($teams * $players), [(string) ($teams * $players - $players), (string) ($teams + $players), (string) ($teams * $players + $teams)], $teams . ' × ' . $players . ' = ' . ($teams * $players) . ' players.', 'Multiply teams by players.'),
        ];

        return $templates[$i % $T]();
    }

    private function local(int $classNumber, string $subject, int $difficulty, int $i): array
    {
        $T = 5;
        $k = intdiv($i, $T);
        $facts = [
            ['Local Knowledge', 'Resources', 'Which local resource should we protect?', 'water source', ['plastic waste', 'broken glass', 'smoke'], 'Water sources are valuable resources.', 'Useful natural resource.'],
            ['Local Culture', 'Festivals', 'How should we behave during a local festival?', 'respect customs', ['waste food', 'litter', 'quarrel'], 'Respecting customs supports culture.', 'Be respectful.'],
            ['Community', 'Participation', 'Which action helps the community?', 'cleaning public places', ['throwing waste', 'blocking paths', 'breaking taps'], 'Cleaning helps everyone.', 'Shared spaces.'],
            ['Mother Tongue', 'Identity', 'Why is the mother tongue important?', 'it connects us to our community', ['it wastes time', 'it hides ideas', 'it stops learning'], 'Mother tongue supports identity.', 'Home language.'],
            ['Local Environment', 'Conservation', 'How can we keep our locality clean?', 'use dustbins', ['throw waste in rivers', 'burn plastic', 'leave litter'], 'Dustbins keep places clean.', 'Clean habit.'],
            ['Local Geography', 'Surroundings', 'Where do villagers usually fetch drinking water in many areas?', 'public tap or well', ['from drains', 'from puddles', 'from paint'], 'Taps and wells give clean water.', 'Safe water source.'],
        ];

        $templates = [
            fn () => $this->factMcq($subject, $facts[$k % count($facts)]),
            fn () => $this->factMcq($subject, $facts[($k + 1) % count($facts)]),
            fn () => $this->factMcq($subject, $facts[($k + 2) % count($facts)]),
            fn () => $this->factMcq($subject, $facts[($k + 3) % count($facts)]),
            fn () => $this->factMcq($subject, $facts[($k + 4) % count($facts)]),
        ];

        return $templates[$i % $T]();
    }

    /** Build an MCQ from a [chapter, topic, question, correct, wrong[], explanation, hint] fact row. */
    private function factMcq(string $subject, array $f, string $language = 'en'): array
    {
        return $this->mcq($subject, $f[0], $f[1], $f[2], $f[3], $f[4], $f[5], $f[6], $language);
    }

    private function writeTargetsCsv(string $path, array $targets): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, ['class', 'subject', 'subject_id', 'difficulty', 'target_count', 'actual_count', 'csv_file']);
        foreach ($targets as $target) {
            fputcsv($handle, [$target['class'], $target['subject'], $target['subject_id'], $target['difficulty'], $target['target_count'], $target['actual_count'] ?? '', $target['csv_file']]);
        }
        fclose($handle);
    }

    private function writeManifest(string $folder, int $classNumber, int $perSubject, array $targets): void
    {
        $actual = collect($targets)->sum(fn ($t) => $t['actual_count'] ?? 0);
        File::put($folder . DIRECTORY_SEPARATOR . 'manifest.json', json_encode([
            'class' => $classNumber,
            'questions_per_subject_target' => $perSubject,
            'actual_total' => $actual,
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
            . "Generated bank following the Nepal CDC subject structure for {$band}. Rows stay in `review` status until a teacher approves them.\n\n"
            . "Questions are original and parametric (numbers and items vary), de-duplicated per file.\n");
    }
}
