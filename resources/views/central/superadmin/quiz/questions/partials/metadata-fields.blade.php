@php
    $values = $values ?? [];
    $requiredFields = $requiredFields ?? ['class_id', 'subject_id'];
    $fieldConfig = [
        'class_id' => ['label' => 'Grade', 'list' => 'quiz-class-options', 'placeholder' => 'Choose Grade 1-10'],
        'subject_id' => ['label' => 'Subject', 'list' => 'quiz-subject-options', 'placeholder' => 'Choose or type subject ID'],
        'chapter_id' => ['label' => 'Chapter', 'list' => 'quiz-chapter-options', 'placeholder' => 'Optional chapter ID'],
        'topic_id' => ['label' => 'Topic', 'list' => 'quiz-topic-options', 'placeholder' => 'Optional topic ID'],
    ];
@endphp

@foreach($fieldConfig as $name => $config)
    <label class="block">
        <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">{{ $config['label'] }}</span>
        <input type="number" min="1" @if($name === 'class_id') max="10" @endif name="{{ $name }}" list="{{ $config['list'] }}"
            value="{{ old($name, $values[$name] ?? '') }}"
            placeholder="{{ $config['placeholder'] }}"
            @if(in_array($name, $requiredFields, true)) required @endif
            class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
    </label>
@endforeach

@include('central.superadmin.quiz.questions.partials.metadata-datalists')
