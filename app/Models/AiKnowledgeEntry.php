<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Knowledge base entry for the AI Knowledge Base feature (Max plan).
 *
 * Schools populate this with their own policies, rules, FAQs, and procedures.
 * The AI Q&A endpoint reads all active entries and answers admin questions
 * based on the stored content — no vector search needed at this scale.
 */
class AiKnowledgeEntry extends Model
{
    use HasTenantScope;

    protected $table = 'ai_knowledge_entries';

    protected $fillable = [
        'tenant_id', 'title', 'category', 'content', 'is_active', 'created_by',
        'embedding', 'embedding_model', 'embedded_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active'   => 'boolean',
            'embedding'   => 'array',     // JSON array of floats (the vector)
            'embedded_at' => 'datetime',
        ];
    }

    /** True when this entry has a usable embedding vector for semantic search. */
    public function hasEmbedding(): bool
    {
        return is_array($this->embedding) && count($this->embedding) > 0;
    }

    /** Canonical categories shown in the UI. */
    public const CATEGORIES = [
        'general'    => 'General',
        'fees'       => 'Fee Policy',
        'attendance' => 'Attendance Rules',
        'rules'      => 'School Rules',
        'hr'         => 'HR / Staff Policy',
        'exams'      => 'Exam & Grading',
    ];

    /** Only active entries. */
    public function scopeActive($q) { return $q->where('is_active', true); }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
