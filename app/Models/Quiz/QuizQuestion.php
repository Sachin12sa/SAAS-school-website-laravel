<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QuizQuestion extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'uuid', 'tenant_id', 'school_id', 'class_id', 'subject_id', 'chapter_id', 'topic_id',
        'difficulty_score', 'question_type', 'question_text', 'question_html', 'question_image_path',
        'question_image_url', 'question_image_alt', 'options_json', 'correct_answer_json', 'explanation',
        'hint', 'estimated_time', 'points', 'language', 'status', 'visibility', 'usage_count',
        'accuracy_rate', 'report_count', 'quality_score', 'created_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'options_json' => 'array',
        'correct_answer_json' => 'array',
        'approved_at' => 'datetime',
        'accuracy_rate' => 'decimal:2',
        'quality_score' => 'decimal:2',
    ];

    /**
     * Defensive: never expose the answer key when a question is serialized
     * directly (e.g. ->toArray()/toJson()). Scoring/review use the column
     * explicitly via $question->correct_answer_json, which still works.
     */
    protected $hidden = [
        'correct_answer_json',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $question) {
            $question->uuid ??= (string) Str::uuid();
        });
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function getQuestionImageSrcAttribute(): ?string
    {
        if ($this->question_image_url) {
            $path = parse_url($this->question_image_url, PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/quiz-question-images/')) {
                return $path;
            }

            return $this->question_image_url;
        }

        if ($this->question_image_path) {
            return asset('storage/' . ltrim($this->question_image_path, '/'));
        }

        return null;
    }
}
