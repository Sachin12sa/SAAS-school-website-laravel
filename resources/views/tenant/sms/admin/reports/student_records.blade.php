@extends('tenant.sms.layouts.app')
@section('page-title','Student Records Report')
@section('content')
<div class="container-fluid p-4">
<x-page-header title="Student Records Report" subtitle="Filter, visualize, export, and drill into student records from one report."/>
<div class="d-flex gap-2 justify-content-end mb-3 no-print">
<a class="btn btn-outline-success" href="{{ route('admin.reports.student-records.export', array_merge(request()->query(), ['format'=>'csv'])) }}"><i class="bi bi-download me-1"></i>CSV</a>
<button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
</div>
<div class="row g-3 mb-3">@foreach([['Students',$summary['students']],['Active',$summary['active']],['Inactive',$summary['inactive']],['Classes',$summary['classes']]] as [$l,$v])<div class="col-md-3"><div class="card p-3"><small class="text-muted">{{ $l }}</small><strong class="fs-4">{{ $v }}</strong></div></div>@endforeach</div>
<div class="card mb-3 no-print"><div class="card-body"><form class="row g-2 align-items-end"><div class="col-md-3"><label class="form-label">Search</label><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Name / admission / roll"></div><div class="col-md-3"><label class="form-label">Class</label><select name="class_id" class="form-select"><option value="">All</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label">Section</label><select name="section_id" class="form-select"><option value="">All</option>@foreach($sections as $s)<option value="{{ $s->id }}" @selected(request('section_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option><option value="1" @selected(request('status')==='1')>Active</option><option value="0" @selected(request('status')==='0')>Inactive</option></select></div><div class="col-md-2"><button class="btn btn-primary w-100">Run Report</button></div></form></div></div>
<div class="row g-3 mb-3"><div class="col-lg-5"><div class="card p-3"><h6>Students by class</h6><canvas id="studentClassChart" height="220"></canvas></div></div><div class="col-lg-7"><div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Student</th><th>Admission</th><th>Class</th><th>Section</th><th>Status</th><th class="no-print">Detail</th></tr></thead><tbody>@forelse($records as $r)<tr><td>{{ trim($r->name.' '.$r->last_name) }}</td><td>{{ $r->admission_number }}</td><td>{{ $r->myClass?->name }}</td><td>{{ $r->mySection?->name }}</td><td>{{ $r->status ? 'Active' : 'Inactive' }}</td><td class="no-print"><a href="{{ route('admin.students.show',$r) }}" class="btn btn-sm btn-outline-primary">View Details</a></td></tr>@empty<tr><td colspan="6" class="text-center text-muted">No students found.</td></tr>@endforelse</tbody></table></div><div class="card-footer no-print">{{ $records->links() }}</div></div></div></div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('studentClassChart'),{type:'bar',data:{labels:@json($classDistribution->pluck('label')),datasets:[{label:'Students',data:@json($classDistribution->pluck('value')),backgroundColor:'#0ea5e9'}]},options:{responsive:true,plugins:{legend:{display:false}}}});
</script>
@endpush
