@extends('tenant.sms.layouts.app')
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><h3 class="mb-1">Online Admission</h3><p class="text-muted mb-0">Applications submitted from the public website arrive here automatically.</p></div>
        <div class="d-flex gap-2 flex-wrap">
            @foreach(['pending'=>'Pending','reviewing'=>'Reviewing','accepted'=>'Accepted','rejected'=>'Rejected'] as $key=>$label)
                <span class="badge text-bg-light border">{{ $label }}: {{ $counts[$key] ?? 0 }}</span>
            @endforeach
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="card mb-3"><div class="card-body"><form class="row g-2" method="GET"><div class="col-md-5"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search student, parent, email, phone"></div><div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option>@foreach(['pending','reviewing','accepted','rejected'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div></form></div></div>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Applicant</th><th>Guardian</th><th>Applying For</th><th>Details from website</th><th>Status</th><th>Submitted</th></tr></thead><tbody>@forelse($admissions as $row)<tr><td><strong>{{ $row->student_name }}</strong><div class="small text-muted">{{ optional($row->date_of_birth)->format('Y-m-d') }} {{ $row->gender ? '· '.ucfirst($row->gender) : '' }}</div></td><td>{{ $row->parent_name }}<div class="small text-muted">{{ $row->parent_email }}<br>{{ $row->parent_phone }}</div></td><td>{{ $row->applying_for_class }}</td><td style="min-width:260px"><div class="small">{{ $row->address }}</div>@if($row->message)<details class="small mt-1"><summary>More submitted data</summary><div class="mt-2" style="white-space:pre-line">{{ $row->message }}</div></details>@endif</td><td><form method="POST" action="{{ route('admin.admission.online.update', $row) }}">@csrf @method('PUT')<select class="form-select form-select-sm" name="status" onchange="this.form.submit()">@foreach(['pending','reviewing','accepted','rejected'] as $status)<option value="{{ $status }}" @selected($row->status===$status)>{{ ucfirst($status) }}</option>@endforeach</select></form></td><td class="small text-muted">{{ $row->created_at?->format('d M Y, h:i A') }}</td></tr>@empty<tr><td colspan="6" class="text-center py-5 text-muted">No website admissions yet.</td></tr>@endforelse</tbody></table></div></div><div class="mt-3">{{ $admissions->links() }}</div>
</div>
@endsection
