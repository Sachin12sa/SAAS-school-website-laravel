@extends('tenant.sms.layouts.app')
@php $header_title = 'Bus Pass'; @endphp

@section('content')
<div class="container py-4">

    {{-- Action Bar (hidden on print) --}}
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-pass-fill me-2 text-primary"></i>Bus Pass</h4>
            <p class="text-muted small mb-0">Printable transport identity card for the student</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="bi bi-printer me-1"></i>Print Pass
            </button>
            <a href="{{ route('admin.transport.allotments') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    {{-- Bus Pass Card --}}
    <div class="d-flex justify-content-center">
        <div class="bus-pass-card">
            {{-- Header stripe --}}
            <div class="pass-header">
                <div class="pass-school-name">
                    {{ \App\Models\SiteSetting::get('school_name', 'School') }}
                </div>
                <div class="pass-title-label">BUS PASS</div>
            </div>

            {{-- Body --}}
            <div class="pass-body">
                {{-- Photo --}}
                <div class="pass-photo-wrap">
                    @php $photoUrl = $allotment->student->profileUrl() ?? null; @endphp
                    @if($photoUrl)
                        <img src="{{ $photoUrl }}" alt="Student Photo" class="pass-photo">
                    @else
                        <div class="pass-photo-placeholder">
                            <i class="bi bi-person-fill"></i>
                        </div>
                    @endif
                </div>

                {{-- Details --}}
                <div class="pass-details">
                    <div class="pass-student-name">
                        {{ $allotment->student->name ?? '' }} {{ $allotment->student->last_name ?? '' }}
                    </div>

                    <table class="pass-info-table">
                        <tr>
                            <td class="pass-info-label">Bus No.</td>
                            <td class="pass-info-value">{{ $allotment->bus->bus_number ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td class="pass-info-label">Route</td>
                            <td class="pass-info-value">{{ $allotment->route->route_name ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td class="pass-info-label">Type</td>
                            <td class="pass-info-value">{{ ucfirst($allotment->allotment_type ?? 'both') }}</td>
                        </tr>
                        @php
                            $session = \App\Models\AcademicSessionModel::getCurrent();
                        @endphp
                        <tr>
                            <td class="pass-info-label">Valid For</td>
                            <td class="pass-info-value">{{ $session?->session_name ?? date('Y') . '-' . (date('Y') + 1) }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Footer --}}
            <div class="pass-footer">
                <div class="pass-barcode">
                    <small>ID: {{ str_pad($allotment->id, 6, '0', STR_PAD_LEFT) }}</small>
                </div>
                <div class="pass-authority">Authorised Signature</div>
            </div>
        </div>
    </div>

</div>

<style>
/* Screen styles */
.bus-pass-card {
    width: 340px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,.18);
    background: #ffffff;
    font-family: 'Segoe UI', Arial, sans-serif;
    border: 1px solid #e0e0e0;
}

.pass-header {
    background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 60%, #1e40af 100%);
    color: #fff;
    padding: 16px 20px 12px;
    text-align: center;
}

.pass-school-name {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    opacity: .9;
    margin-bottom: 4px;
}

.pass-title-label {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
}

.pass-body {
    display: flex;
    gap: 16px;
    padding: 18px 20px;
    align-items: flex-start;
}

.pass-photo-wrap {
    flex-shrink: 0;
}

.pass-photo {
    width: 80px;
    height: 95px;
    object-fit: cover;
    border-radius: 6px;
    border: 2px solid #1d4ed8;
}

.pass-photo-placeholder {
    width: 80px;
    height: 95px;
    border-radius: 6px;
    border: 2px solid #1d4ed8;
    background: #eff6ff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    color: #93c5fd;
}

.pass-details {
    flex: 1;
    min-width: 0;
}

.pass-student-name {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
    line-height: 1.2;
}

.pass-info-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.pass-info-table tr td {
    padding: 3px 0;
    vertical-align: top;
}

.pass-info-label {
    color: #64748b;
    font-weight: 600;
    width: 60px;
    white-space: nowrap;
}

.pass-info-value {
    color: #1e293b;
    font-weight: 500;
    padding-left: 6px;
}

.pass-footer {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 10px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 11px;
    color: #94a3b8;
}

.pass-authority {
    border-top: 1px solid #94a3b8;
    padding-top: 4px;
    color: #64748b;
    font-size: 10px;
}

/* Print styles */
@media print {
    .no-print { display: none !important; }

    body { margin: 0; padding: 0; background: #fff; }

    .container { padding: 0; }

    .bus-pass-card {
        box-shadow: none;
        border: 1.5px solid #1d4ed8;
        width: 340px;
        margin: 20px auto;
        page-break-inside: avoid;
    }
}
</style>
@endsection
