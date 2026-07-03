@extends('central.superadmin.layouts.app')
@section('heading', 'Import Quiz Questions')
@section('subheading', 'Bulk feed class-wise global MCQs into the Super Admin question bank')

@section('content')
@if($errors->any())
    <div class="mb-5 px-4 py-3 rounded-xl text-xs" style="background:rgba(255,77,77,.08);border:1px solid rgba(255,77,77,.2);color:#ff8a8a">
        {{ $errors->first() }}
    </div>
@endif

@if(session('success'))
    <div class="mb-5 px-4 py-3 rounded-xl text-xs font-mono" style="background:rgba(52,200,142,.08);border:1px solid rgba(52,200,142,.2);color:#34c88e">
        {{ session('success') }}
    </div>
@endif

@if(session('import_errors'))
    <div class="mb-5 rounded-xl p-4" style="background:rgba(255,193,7,.08);border:1px solid rgba(255,193,7,.22)">
        <div class="text-xs font-semibold mb-2" style="color:#facc15">Rows skipped</div>
        <div class="space-y-1 text-xs font-mono" style="color:#fef3c7">
            @foreach(session('import_errors') as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('superadmin.quiz.questions.import.store') }}" enctype="multipart/form-data"
        class="lg:col-span-2 rounded-xl p-6" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        @csrf

        <label class="block">
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">CSV File</span>
            <input type="file" name="file" accept=".csv,text/csv" required
                class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
        </label>

        <label class="block mt-4">
            <span class="block mb-1 text-[10px] uppercase tracking-widest" style="color:#6b6b80">Default Status</span>
            <select name="default_status" class="w-full px-3 py-2 rounded-lg text-sm outline-none" style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0">
                <option value="published">Published</option>
                <option value="review">Review</option>
                <option value="draft">Draft</option>
            </select>
        </label>

        <div class="mt-6 flex flex-wrap gap-3">
            <button class="px-5 py-2 rounded-lg text-sm font-semibold" style="background:#34c88e;color:#071311">Import Questions</button>
            <a href="{{ route('superadmin.quiz.questions.import.template') }}" class="px-5 py-2 rounded-lg text-sm"
                style="border:1px solid rgba(129,140,248,.35);color:#a5b4fc;text-decoration:none">Download Template</a>
            <a href="{{ route('superadmin.quiz.questions.index') }}" class="px-5 py-2 rounded-lg text-sm"
                style="border:1px solid rgba(255,255,255,.08);color:#e8e8f0;text-decoration:none">Back</a>
        </div>
    </form>

    <aside class="rounded-xl p-5" style="background:#111118;border:1px solid rgba(255,255,255,.07)">
        <div class="text-sm font-semibold mb-3" style="color:#e8e8f0">Required Columns</div>
        <div class="space-y-2 text-xs" style="color:#9ca3af">
            <div><span style="color:#a5b4fc">class_id</span> means market grade 1-10. <span style="color:#a5b4fc">subject_id</span> and <span style="color:#a5b4fc">difficulty_score</span> organize the question pool.</div>
            <div>Use <span style="color:#a5b4fc">chapter_id</span>/<span style="color:#a5b4fc">topic_id</span> or provide <span style="color:#a5b4fc">chapter_name</span>/<span style="color:#a5b4fc">topic_name</span> to auto-create curriculum records.</div>
            <div><span style="color:#a5b4fc">question_text</span>, <span style="color:#a5b4fc">option_a</span>, <span style="color:#a5b4fc">option_b</span>, and <span style="color:#a5b4fc">correct_answer</span> are required.</div>
            <div>Difficulty must be numeric from 1 to 10. Correct answer must be A, B, C, or D.</div>
            <div>Optional row status can be draft, review, or published. Empty status uses the default selected here.</div>
            <div>For image questions, add <span style="color:#a5b4fc">question_image_url</span> and optional <span style="color:#a5b4fc">question_image_alt</span> in the CSV.</div>
        </div>

        <div class="mt-5 pt-4" style="border-top:1px solid rgba(255,255,255,.07)">
            <div class="text-xs font-semibold mb-2" style="color:#e8e8f0">Available IDs</div>
            <div class="text-[11px] space-y-1" style="color:#9ca3af">
                <div>Grades: {{ collect($selectors['classes'] ?? [])->take(10)->pluck('label')->implode(', ') ?: 'Grade 1-10' }}</div>
                <div>Subjects: {{ collect($selectors['subjects'] ?? [])->take(8)->pluck('label')->implode(', ') ?: 'Add subjects first or type IDs manually.' }}</div>
            </div>
        </div>
    </aside>
</div>
@endsection
