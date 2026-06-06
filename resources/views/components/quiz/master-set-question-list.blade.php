@props(['competition'])

<div class="rounded-xl overflow-hidden" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
    <div class="px-5 py-4 flex items-center justify-between" style="border-bottom:1px solid rgba(255,255,255,.06)">
        <div>
            <h3 class="font-semibold text-sm" style="color:#e8e8f0">Selected Questions</h3>
            <div class="text-xs mt-1" style="color:#6b6b80">{{ $competition->questions->count() }} fixed questions in this master set</div>
        </div>
    </div>

    <div class="divide-y" style="border-color:rgba(255,255,255,.06)">
        @forelse($competition->questions as $question)
            <div class="p-4 flex gap-4">
                <div class="font-mono text-xs shrink-0" style="color:#a5b4fc">#{{ $question->pivot->position }}</div>
                @if($question->question_image_src)
                    <img src="{{ $question->question_image_src }}" alt="{{ $question->question_image_alt ?: 'Question image' }}"
                        class="rounded-lg shrink-0" style="width:80px;height:60px;object-fit:cover;border:1px solid rgba(255,255,255,.08)">
                @endif
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-sm" style="color:#e8e8f0">{{ $question->question_text }}</div>
                    <div class="mt-2 flex flex-wrap gap-2 text-[10px] font-mono">
                        <span class="px-2 py-1 rounded" style="background:rgba(0,212,160,.1);color:#00d4a0">Difficulty {{ $question->difficulty_score }}/10</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Chapter {{ $question->chapter_id ?? 'Any' }}</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(129,140,248,.1);color:#a5b4fc">Topic {{ $question->topic_id ?? 'Any' }}</span>
                        <span class="px-2 py-1 rounded" style="background:rgba(255,255,255,.05);color:#9ca3af">{{ ucfirst($question->status) }}</span>
                    </div>
                </div>
            </div>
        @empty
            <div class="px-4 py-12 text-center text-sm" style="color:#6b6b80">No questions attached.</div>
        @endforelse
    </div>
</div>
