<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QuizTopic extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'chapter_id', 'class_id', 'subject_id', 'name', 'slug',
        'sort_order', 'status', 'created_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $topic) {
            $topic->slug = $topic->slug ?: Str::slug($topic->name);
        });
    }

    public function chapter()
    {
        return $this->belongsTo(QuizChapter::class, 'chapter_id');
    }
}
