<?php

namespace Database\Seeders;

use App\Models\Quiz\QuizTemplate;
use Illuminate\Database\Seeder;

class QuizTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->templates() as $template) {
            QuizTemplate::withoutGlobalScope('tenant')->updateOrCreate(
                [
                    'tenant_id' => null,
                    'mode' => $template['mode'],
                    'question_count' => $template['question_count'],
                ],
                $template
            );
        }
    }

    private function templates(): array
    {
        return [
            [
                'tenant_id' => null,
                'name' => 'Practice 20',
                'mode' => 'practice',
                'question_count' => 20,
                'difficulty_rules_json' => [
                    ['min' => 1, 'max' => 3, 'count' => 10],
                    ['min' => 4, 'max' => 5, 'count' => 7],
                    ['min' => 6, 'max' => 7, 'count' => 3],
                ],
                'time_per_question' => 60,
                'attempt_limit' => 2,
                'attempt_window' => 'day',
                'leaderboard_enabled' => false,
                'anti_cheat_enabled' => false,
                'is_active' => true,
            ],
            [
                'tenant_id' => null,
                'name' => 'Practice 30',
                'mode' => 'practice',
                'question_count' => 30,
                'difficulty_rules_json' => [
                    ['min' => 1, 'max' => 3, 'count' => 15],
                    ['min' => 4, 'max' => 5, 'count' => 10],
                    ['min' => 6, 'max' => 7, 'count' => 5],
                ],
                'time_per_question' => 60,
                'attempt_limit' => 2,
                'attempt_window' => 'day',
                'leaderboard_enabled' => false,
                'anti_cheat_enabled' => false,
                'is_active' => true,
            ],
            [
                'tenant_id' => null,
                'name' => 'Practice 50',
                'mode' => 'practice',
                'question_count' => 50,
                'difficulty_rules_json' => [
                    ['min' => 1, 'max' => 3, 'count' => 25],
                    ['min' => 4, 'max' => 5, 'count' => 17],
                    ['min' => 6, 'max' => 7, 'count' => 8],
                ],
                'time_per_question' => 60,
                'attempt_limit' => 2,
                'attempt_window' => 'day',
                'leaderboard_enabled' => false,
                'anti_cheat_enabled' => false,
                'is_active' => true,
            ],
            [
                'tenant_id' => null,
                'name' => 'School Competition',
                'mode' => 'school_competition',
                'question_count' => 50,
                'difficulty_rules_json' => [
                    ['min' => 3, 'max' => 4, 'count' => 10],
                    ['min' => 5, 'max' => 6, 'count' => 20],
                    ['min' => 7, 'max' => 8, 'count' => 15],
                    ['min' => 9, 'max' => 9, 'count' => 5],
                ],
                'time_per_question' => 45,
                'attempt_limit' => 2,
                'attempt_window' => 'week',
                'leaderboard_scope' => 'school',
                'leaderboard_enabled' => true,
                'anti_cheat_enabled' => true,
                'is_active' => true,
            ],
            [
                'tenant_id' => null,
                'name' => 'Global Championship',
                'mode' => 'global_championship',
                'question_count' => 50,
                'difficulty_rules_json' => [
                    ['min' => 5, 'max' => 6, 'count' => 10],
                    ['min' => 7, 'max' => 8, 'count' => 20],
                    ['min' => 9, 'max' => 9, 'count' => 15],
                    ['min' => 10, 'max' => 10, 'count' => 5],
                ],
                'time_per_question' => 40,
                'attempt_limit' => 1,
                'attempt_window' => 'event',
                'leaderboard_scope' => 'global',
                'leaderboard_enabled' => true,
                'anti_cheat_enabled' => true,
                'is_active' => true,
            ],
        ];
    }
}
