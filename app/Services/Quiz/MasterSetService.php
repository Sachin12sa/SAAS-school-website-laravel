<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizMasterSet;
use App\Models\Quiz\QuizTemplate;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MasterSetService
{
    public function create(
        QuizTemplate $template,
        Collection $questions,
        array $data,
        ?User $creator = null
    ): QuizMasterSet {
        return DB::transaction(function () use ($template, $questions, $data, $creator) {
            $masterSet = QuizMasterSet::create([
                'tenant_id' => $data['tenant_id'] ?? tenant('id'),
                'template_id' => $template->id,
                'mode' => $template->mode,
                'title' => $data['title'],
                'class_id' => $data['class_id'] ?? null,
                'subject_id' => $data['subject_id'] ?? null,
                'scope' => $data['scope'],
                'scope_id' => $data['scope_id'] ?? null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'created_by' => $creator?->id,
            ]);

            $questions->values()->each(function ($question, int $index) use ($masterSet) {
                $masterSet->questions()->attach($question->id, ['position' => $index + 1]);
            });

            return $masterSet->load('questions');
        });
    }
}
