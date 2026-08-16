@extends('tenant.sms.layouts.app')

{{--
    Bulk marks import — upload, then check, then commit.

    The preview is the point of the screen. An exam officer is about to write
    marks for a whole class in one action, and the only honest way to offer that
    is to show exactly what will be written, line by line, with every refused
    row named and explained, before anything is saved.
--}}

@section('style')
<style>
    .im-step        { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:var(--as-muted); font-weight:700; }
    .im-drop        { border:2px dashed var(--as-faint); border-radius:.75rem; background:var(--as-sunken); }
    .im-key         { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:.78rem; }
    .im-table       { min-width:640px; font-size:.85rem; }
    .im-table thead th { background:var(--as-sunken); font-size:.7rem; text-transform:uppercase; letter-spacing:.03em; color:var(--as-sub); }
    .im-table td    { vertical-align:middle; }
    /* A refused row must be unmistakable at a glance — it is the whole reason
       this screen exists. */
    tr.im-bad       { background:var(--as-fail-bg); }
    tr.im-bad td    { border-color:var(--as-fail); }
    .im-why         { font-size:.78rem; color:var(--as-fail); }
    .im-cell-bad    { color:var(--as-fail); font-weight:600; }
    .im-absent      { font-size:.7rem; font-weight:700; letter-spacing:.03em; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Import Marks</h5>
            <div class="text-muted small">
                {{ $assessment->name }} &middot; {{ $subject->subject?->name ?? 'Subject' }}
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.assessment.import.template', ['assessment' => $assessment->id, 'subject' => $subject->id]) }}"
               class="btn btn-sm btn-outline-primary">
                <i class="bi bi-download me-1"></i>Download template
            </a>
            <a href="{{ route('admin.assessment.entry', ['assessment' => $assessment->id, 'subject' => $subject->id]) }}"
               class="btn btn-sm btn-outline-secondary">Back to marks entry</a>
        </div>
    </div>

    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif
    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif

    @if ($locked)
        {{-- Say so before the upload, not after they have picked a file. --}}
        <div class="alert alert-warning py-2 small mb-3">
            <i class="bi bi-lock-fill me-1"></i>
            Mark entry is closed for this assessment, so nothing can be imported into it.
        </div>
    @endif

    {{-- ── Step 1: choose the subject and the file ─────────────────────────── --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="im-step mb-2">Step 1 — choose a file</div>

            <form method="POST"
                  action="{{ route('admin.assessment.import.preview', $assessment->id) }}"
                  enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Subject</label>
                    <select name="subject" class="form-select form-select-sm"
                            onchange="window.location='{{ route('admin.assessment.import', $assessment->id) }}?subject='+this.value">
                        @foreach ($subjects as $s)
                            <option value="{{ $s->id }}" @selected($s->id === $subject->id)>
                                {{ $s->subject?->name ?? 'Subject #'.$s->id }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label small fw-semibold">CSV file</label>
                    <input type="file" name="file" accept=".csv,text/csv"
                           class="form-control form-control-sm @error('file') is-invalid @enderror" required>
                    @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-3">
                    <button class="btn btn-sm btn-primary w-100" @disabled($locked)>
                        <i class="bi bi-search me-1"></i>Check the file
                    </button>
                </div>
            </form>

            <hr class="my-3">

            {{-- The column list is the contract. Stating it here saves the
                 round trip of uploading a file just to be told its shape. --}}
            <div class="small text-muted">
                <div class="mb-1">
                    The file needs an <span class="im-key">admission_number</span> or
                    <span class="im-key">roll_number</span> column, plus one column per paper:
                </div>
                <ul class="mb-2 ps-3">
                    @foreach ($columns as $col)
                        <li>
                            <span class="im-key">{{ $col['label'] }}</span>
                            — out of {{ rtrim(rtrim(number_format($col['max'], 2), '0'), '.') }}
                        </li>
                    @endforeach
                </ul>
                <div>
                    In a marks column write a number, or <span class="im-key">AB</span> for absent,
                    <span class="im-key">EX</span> for exempt, <span class="im-key">NA</span> if it does not apply.
                    Leave it blank to skip that student — a blank never erases a mark already entered.
                </div>
            </div>
        </div>
    </div>

    {{-- ── Step 2: what will be written ────────────────────────────────────── --}}
    @if ($preview)
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <div class="im-step mb-1">Step 2 — check, then import</div>
                        <div>
                            <span class="badge bg-success-subtle text-success-emphasis">
                                {{ $preview['valid'] }} ready
                            </span>
                            @if ($preview['invalid'])
                                <span class="badge bg-danger-subtle text-danger-emphasis">
                                    {{ $preview['invalid'] }} will be skipped
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($preview['valid'] > 0)
                        <form method="POST" action="{{ route('admin.assessment.import.commit', $assessment->id) }}"
                              onsubmit="this.querySelector('button').disabled=true">
                            @csrf
                            <input type="hidden" name="subject" value="{{ $subject->id }}">
                            <input type="hidden" name="token" value="{{ $preview['token'] }}">
                            <button class="btn btn-sm btn-success" @disabled($locked)>
                                <i class="bi bi-check2-circle me-1"></i>
                                Import {{ $preview['valid'] }} {{ Str::plural('student', $preview['valid']) }}
                            </button>
                        </form>
                    @endif
                </div>

                @if ($preview['invalid'])
                    <div class="alert alert-warning py-2 small">
                        The rows highlighted below will <strong>not</strong> be imported. Fix them in the
                        file and upload it again — importing now writes only the rows that are ready.
                    </div>
                @endif

                @if ($preview['valid'] === 0)
                    <div class="alert alert-danger py-2 small mb-0">
                        Nothing in this file can be imported yet. Fix the rows below and upload it again.
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle im-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:60px">Line</th>
                                <th>Student</th>
                                @foreach ($preview['columns'] as $col)
                                    <th class="text-end">{{ $col['label'] }}</th>
                                @endforeach
                                <th style="width:40%">Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($preview['rows'] as $row)
                                <tr class="{{ $row['error'] ? 'im-bad' : '' }}">
                                    <td class="text-muted">{{ $row['line'] }}</td>
                                    <td>
                                        @if ($row['name'])
                                            {{ $row['name'] }}
                                            <div class="im-key text-muted">{{ $row['key'] }}</div>
                                        @else
                                            <span class="im-key">{{ $row['key'] ?: '—' }}</span>
                                        @endif
                                    </td>

                                    @foreach ($row['cells'] as $cell)
                                        <td class="text-end {{ $cell['error'] ? 'im-cell-bad' : '' }}">
                                            @if ($cell['raw'] === '')
                                                <span class="text-muted">—</span>
                                            @elseif ($cell['status'] && ! $cell['status']->expectsValue())
                                                <span class="badge bg-secondary im-absent">
                                                    {{ strtoupper($cell['status']->label()) }}
                                                </span>
                                            @else
                                                {{ $cell['raw'] }}
                                            @endif
                                        </td>
                                    @endforeach

                                    <td>
                                        @if ($row['error'])
                                            <span class="im-why">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $row['error'] }}
                                            </span>
                                        @else
                                            <span class="text-success small"><i class="bi bi-check2 me-1"></i>Ready</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
