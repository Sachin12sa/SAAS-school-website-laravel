<?php

namespace App\Models\Quiz;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QuizChapter extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'class_id', 'subject_id', 'name', 'slug', 'sort_order', 'status', 'created_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $chapter) {
            $chapter->slug = $chapter->slug ?: Str::slug($chapter->name);
        });
    }

    public function topics()
    {
        return $this->hasMany(QuizTopic::class, 'chapter_id')->orderBy('sort_order')->orderBy('name');
    }
}
