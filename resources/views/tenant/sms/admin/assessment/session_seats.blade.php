@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .st-meta { font-size:.72rem; color:var(--as-muted); }
    .st-row { font-size:.85rem; }
    @media print {
        .no-print, .app-header, .app-sidebar, .app-footer { display:none !important; }
        body { background:var(--as-card); }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h5 class="mb-0 fw-bold">Seat Plan</h5>
            <div class="st-meta">
                {{ $assessment->name }} — {{ $session->assessmentSubject->subject->name ?? 'Subject' }}
                · {{ bs_date($session->session_date, 'd M Y') }} {{ substr($session->starts_at, 0, 5) }}
                · Hall {{ $session->hall->hall_no ?? '—' }}
            </div>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
            <a href="{{ route('admin.assessment.schedule', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        </div>
    </div>

    <div class="card">
        <table class="table table-sm table-bordered mb-0 st-row">
            <thead class="table-light">
                <tr><th style="width:80px">Seat</th><th>Student</th><th>Roll</th><th>Admission no.</th><th style="width:160px">Signature</th></tr>
            </thead>
            <tbody>
            @forelse ($seats as $seat)
                <tr>
                    <td class="fw-bold">{{ $seat->seat_no }}</td>
                    <td>{{ trim(($seat->student->name ?? '').' '.($seat->student->last_name ?? '')) }}</td>
                    <td>{{ $seat->student->roll_number ?? '—' }}</td>
                    <td>{{ $seat->student->admission_number ?? '—' }}</td>
                    <td></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No seats allocated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
