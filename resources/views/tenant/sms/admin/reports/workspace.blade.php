@extends('tenant.sms.layouts.app')
@section('page-title','Reports Center')
@section('style')
<style>
.report-ws{--rp-card:rgba(255,255,255,.74);--rp-border:rgba(15,23,42,.1);--rp-text:#0f172a;--rp-muted:#64748b;padding:24px;display:grid;grid-template-columns:260px minmax(0,1fr);gap:16px}
html.dark .report-ws{--rp-card:rgba(15,23,42,.74);--rp-border:rgba(255,255,255,.12);--rp-text:#f8fafc;--rp-muted:rgba(226,232,240,.68)}
.rp-side,.rp-panel,.rp-stat{background:var(--rp-card);border:1px solid var(--rp-border);border-radius:18px;box-shadow:var(--vs-glass-shadow);backdrop-filter:blur(18px)}
.rp-side{padding:14px}.rp-group{margin-bottom:14px}.rp-group h6{color:var(--rp-muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.08em}.rp-link{display:flex;gap:10px;padding:11px;border-radius:12px;text-decoration:none;color:var(--rp-text);font-weight:750}.rp-link.active,.rp-link:hover{background:rgba(14,165,233,.12);color:#0284c7}.rp-main{display:grid;gap:16px}.rp-head{display:flex;justify-content:space-between;gap:12px;align-items:start}.rp-head h1{margin:0;color:var(--rp-text)}.rp-head p{margin:4px 0 0;color:var(--rp-muted)}.rp-actions{display:flex;gap:8px;flex-wrap:wrap}.rp-panel{padding:18px}.rp-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.rp-stat{padding:14px}.rp-stat span{display:block;color:var(--rp-muted);font-size:.78rem}.rp-stat strong{display:block;color:var(--rp-text);font-size:1.25rem}.rp-grid{display:grid;grid-template-columns:minmax(280px,.45fr) minmax(0,1fr);gap:16px}.rp-table td,.rp-table th{vertical-align:middle}.rp-tools{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px;align-items:end}.rp-saved{display:grid;gap:8px}.rp-saved-item{display:flex;gap:6px;align-items:center}.rp-saved-item a{flex:1;text-decoration:none}.rp-columns{display:flex;gap:12px;flex-wrap:wrap}.rp-columns label{display:flex;align-items:center;gap:6px}.no-print{}
@media(max-width:1100px){.report-ws{grid-template-columns:1fr}.rp-grid{grid-template-columns:1fr}.rp-stats{grid-template-columns:repeat(2,1fr)}}
@media print{.no-print,.rp-side{display:none!important}.report-ws{display:block;padding:0}.rp-panel,.rp-stat{box-shadow:none}}
</style>
@endsection
@section('content')
<div class="report-ws" id="reportsWorkspace">
<aside class="rp-side no-print">
@foreach($definitions->groupBy('group') as $group => $items)<div class="rp-group"><h6>{{ $group }}</h6>@foreach($items as $key=>$def)<a data-report-nav class="rp-link {{ $activeKey===$key?'active':'' }}" href="{{ route('admin.reports.index',['report'=>$key]) }}"><i class="bi {{ $def['icon'] }}"></i>{{ $def['title'] }}</a>@endforeach</div>@endforeach
<div class="rp-group">
    <h6>Saved views</h6>
    <div class="rp-saved">
        @forelse($savedViews as $view)
            <div class="rp-saved-item">
                <a data-report-nav class="rp-link {{ $selectedView?->id === $view->id ? 'active' : '' }}" href="{{ route('admin.reports.index', array_merge($view->filters ?? [], ['report'=>$view->report_key,'view'=>$view->id,'chart_type'=>$view->chart_type])) }}">
                    <i class="bi bi-bookmark-star-fill"></i>{{ $view->name }}
                </a>
                <form method="POST" action="{{ route('admin.reports.views.destroy',$view) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
            </div>
        @empty
            <small class="text-muted">No saved views yet.</small>
        @endforelse
    </div>
</div>
</aside>
<main class="rp-main" id="reportMain">
<div class="rp-head"><div><h1>{{ $active['title'] }}</h1><p>{{ $active['description'] }}</p></div><div class="rp-actions no-print"><a data-export-link class="btn btn-outline-success" href="{{ route('admin.reports.export', array_merge(request()->query(), ['report'=>$activeKey,'format'=>'csv'])) }}">CSV</a><a data-export-link class="btn btn-outline-success" href="{{ route('admin.reports.export', array_merge(request()->query(), ['report'=>$activeKey,'format'=>'excel'])) }}">Excel</a><a data-export-link class="btn btn-outline-danger" href="{{ route('admin.reports.export', array_merge(request()->query(), ['report'=>$activeKey,'format'=>'pdf'])) }}">PDF</a><button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button></div></div>
<div class="rp-panel no-print"><form class="row g-2 align-items-end" id="reportFilterForm"><input type="hidden" name="report" value="{{ $activeKey }}">
@if(in_array('search',$active['filters']))<div class="col-md-3"><label class="form-label">Search</label><input name="search" value="{{ request('search') }}" class="form-control"></div>@endif
@if(in_array('class_id',$active['filters']))<div class="col-md-2"><label class="form-label">Class</label><select name="class_id" class="form-select"><option value="">All</option>@foreach($filtersData['classes'] as $c)<option value="{{ $c->id }}" @selected(request('class_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>@endif
@if(in_array('section_id',$active['filters']))<div class="col-md-2"><label class="form-label">Section</label><select name="section_id" class="form-select"><option value="">All</option>@foreach($filtersData['sections'] as $s)<option value="{{ $s->id }}" @selected(request('section_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>@endif
@if(in_array('status',$active['filters']))<div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option>
@if($activeKey==='student_records')
<option value="1" @selected(request('status')==='1')>Active</option><option value="0" @selected(request('status')==='0')>Inactive</option>
@elseif($activeKey==='homework_report')
@foreach(['pending'=>'Pending','completed'=>'Completed','incomplete'=>'Incomplete'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach
@elseif($activeKey==='assignment_report')
@foreach(['pending'=>'Pending','reviewed'=>'Reviewed','accepted'=>'Accepted','needs_revision'=>'Needs revision'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach
@endif
</select></div>@endif
@if(in_array('category_id',$active['filters']))<div class="col-md-3"><label class="form-label">Category</label><select name="category_id" class="form-select"><option value="">All</option>@foreach($filtersData['categories'] as $c)<option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>@endif
@if(in_array('hostel_id',$active['filters']))<div class="col-md-3"><label class="form-label">Hostel</label><select name="hostel_id" class="form-select"><option value="">All</option>@foreach($filtersData['hostels'] as $h)<option value="{{ $h->id }}" @selected(request('hostel_id')==$h->id)>{{ $h->name }}</option>@endforeach</select></div>@endif
@if(in_array('date_from',$active['filters']))<div class="col-md-2"><label class="form-label">From</label><input type="date" name="date_from" value="{{ $filtersData['date_from'] }}" class="form-control"></div>@endif
@if(in_array('date_to',$active['filters']))<div class="col-md-2"><label class="form-label">To</label><input type="date" name="date_to" value="{{ $filtersData['date_to'] }}" class="form-control"></div>@endif
@if(in_array('payment_method',$active['filters']))<div class="col-md-2"><label class="form-label">Method</label><select name="payment_method" class="form-select"><option value="">All</option>@foreach(['cash','bank','online'] as $m)<option value="{{ $m }}" @selected(request('payment_method')===$m)>{{ ucfirst($m) }}</option>@endforeach</select></div>@endif
@if(in_array('month',$active['filters']))<div class="col-md-3"><label class="form-label">Month</label><input type="month" name="month" value="{{ $filtersData['month'] }}" class="form-control"></div>@endif
@if(in_array('bus_id',$active['filters']))<div class="col-md-3"><label class="form-label">Bus</label><select name="bus_id" class="form-select"><option value="">All</option>@foreach($filtersData['buses'] as $b)<option value="{{ $b->id }}" @selected(request('bus_id')==$b->id)>{{ $b->bus_number }}</option>@endforeach</select></div>@endif
{{-- New filter: exam_id --}}
@if(in_array('exam_id',$active['filters']))<div class="col-md-3"><label class="form-label">Exam <span class="text-danger">*</span></label><select name="exam_id" class="form-select" required><option value="">— Select Exam —</option>@foreach($filtersData['exams'] ?? [] as $e)<option value="{{ $e->id }}" @selected(request('exam_id')==$e->id)>{{ $e->name }}</option>@endforeach</select></div>@endif
{{-- New filter: department_id --}}
@if(in_array('department_id',$active['filters']))<div class="col-md-3"><label class="form-label">Department</label><select name="department_id" class="form-select"><option value="">All</option>@foreach($filtersData['departments'] ?? [] as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach</select></div>@endif
{{-- New filter: designation_id --}}
@if(in_array('designation_id',$active['filters']))<div class="col-md-3"><label class="form-label">Designation</label><select name="designation_id" class="form-select"><option value="">All</option>@foreach($filtersData['designations'] ?? [] as $d)<option value="{{ $d->id }}" @selected(request('designation_id')==$d->id)>{{ $d->name }}</option>@endforeach</select></div>@endif
@if(in_array('status', $active['filters'] ?? []) && in_array($activeKey, ['staff_records']))<div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option><option value="1" @selected(request('status')==='1')>Active</option><option value="0" @selected(request('status')==='0')>Inactive</option></select></div>@endif
<div class="col-md-2"><label class="form-label">Chart</label><select name="chart_type" class="form-select">@foreach(['bar'=>'Bar','line'=>'Line','doughnut'=>'Doughnut'] as $value=>$label)<option value="{{ $value }}" @selected($chartType===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-2"><button class="btn btn-primary w-100">Run Report</button></div></form></div>
@if(!empty($reportError ?? ''))
<div class="alert alert-warning mb-0"><i class="bi bi-exclamation-triangle me-2"></i>{{ $reportError }}</div>
@endif
<div class="rp-panel no-print">
    <div class="rp-tools">
        <div>
            <label class="form-label d-block">Visible columns</label>
            <div class="rp-columns">
                @foreach($columns as $column)
                    <label><input class="form-check-input rp-column-toggle" type="checkbox" value="{{ $column }}" @checked(in_array($column,$visibleColumns,true))> {{ $column }}</label>
                @endforeach
            </div>
        </div>
        <form method="POST" action="{{ route('admin.reports.views.store') }}" id="saveViewForm" class="d-flex gap-2 align-items-end">
            @csrf
            <input type="hidden" name="report_key" value="{{ $activeKey }}">
            <input type="hidden" name="chart_type" value="{{ $chartType }}" id="savedChartType">
            @foreach(request()->except(['visible_columns']) as $key=>$value)
                @if(!is_array($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <div><label class="form-label">Save current view</label><input class="form-control" name="name" placeholder="e.g. Monthly unpaid fines" required></div>
            <button class="btn btn-outline-primary">Save</button>
        </form>
    </div>
</div>
<div class="rp-stats">@foreach($summary as $s)<div class="rp-stat"><span>{{ $s['label'] }}</span><strong>{{ $s['value'] }}</strong></div>@endforeach</div>
<div class="rp-grid">
    <section class="rp-panel">
        <h6>{{ $chart['title'] }}</h6>
        <canvas id="reportChart" height="220"></canvas>
    </section>
    <section class="rp-panel">
        <div class="table-responsive">
            <table class="table rp-table mb-0" id="reportTable">
                <thead>
                    <tr>
                        @foreach($columns as $c)
                            <th data-column="{{ $c }}">{{ $c }}</th>
                        @endforeach
                        @if($activeKey === 'student_records')
                            <th class="no-print">Detail</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @if($activeKey === 'student_records')
                        @forelse($rows as $r)
                            <tr><td>{{ trim($r->name.' '.$r->last_name) }}</td><td>{{ $r->admission_number }}</td><td>{{ $r->roll_number }}</td><td>{{ $r->myClass?->name }}</td><td>{{ $r->mySection?->name }}</td><td>{{ $r->status ? 'Active' : 'Inactive' }}</td><td class="no-print"><a href="{{ route('admin.students.show',$r) }}" class="btn btn-sm btn-outline-primary">View Details</a></td></tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'student_attendance')
                        @forelse($rows as $r)
                            <tr><td>{{ trim(($r->student?->name ?? '').' '.($r->student?->last_name ?? '')) }}</td><td>{{ $r->classRoom?->name }}</td><td>{{ \App\Models\StudentAttendanceModel::typeMeta((int)$r->attendance_type)['label'] ?? $r->attendance_type }}</td><td>{{ $r->attendance_date }}</td><td>{{ $r->remarks }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'fee_collection')
                        @forelse($rows as $r)
                            <tr><td>{{ trim(($r->student?->name ?? '').' '.($r->student?->last_name ?? '')) }}</td><td>{{ $r->feeType?->name }}</td><td>Rs. {{ number_format((float)$r->paid_amount,2) }}</td><td>{{ ucfirst($r->payment_method) }}</td><td>{{ $r->payment_date }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'employee_attendance')
                        @forelse($rows as $r)
                            <tr><td>{{ trim(($r->teacher?->name ?? '').' '.($r->teacher?->last_name ?? '')) }}</td><td>{{ \App\Models\TeacherAttendanceModel::typeMeta((int)$r->attendance_type)['label'] }}</td><td>{{ $r->attendance_date }}</td><td>{{ $r->remarks }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif(in_array($activeKey, ['homework_report','assignment_report']))
                        @forelse($rows as $r)
                            <tr><td>{{ trim($r->student_name.' '.$r->student_last_name) }}</td><td>{{ $r->title }}</td><td>{{ ucfirst(str_replace('_',' ',$r->status)) }}</td><td>{{ $r->marks }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'library_fines')
                        @forelse($rows as $r)
                            <tr><td>{{ trim(($r->member?->name ?? '').' '.($r->member?->last_name ?? '')) }}</td><td>{{ $r->book?->title }}</td><td>Rs. {{ number_format((float)$r->fine_amount,2) }}</td><td>{{ ucfirst($r->fine_status) }}</td><td>{{ $r->return_date }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'inventory_stock')
                        @forelse($rows as $r)
                            <tr><td>{{ $r->name }}</td><td>{{ $r->category?->name }}</td><td>{{ number_format((float)$r->stock_qty,2) }}</td><td>Rs. {{ number_format((float)$r->purchase_price,2) }}</td><td>Rs. {{ number_format((float)$r->stock_qty*(float)$r->purchase_price,2) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'hostel_occupancy')
                        @forelse($rows as $r)
                            <tr><td>{{ $r->hostel?->name }}</td><td>{{ $r->room_no }}</td><td>{{ $r->capacity }}</td><td>{{ $r->occupied_count }}</td><td>{{ max(0,$r->capacity-$r->occupied_count) }}</td><td>{{ $r->capacity ? round(($r->occupied_count/$r->capacity)*100,1) : 0 }}%</td></tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'fee_collection')
                        @forelse($rows as $r)
                            <tr>
                                <td>{{ trim(($r->student?->name ?? '').' '.($r->student?->last_name ?? '')) }}</td>
                                <td>{{ $r->feeType?->name }}</td>
                                <td>Rs. {{ number_format((float)$r->final_amount,2) }}</td>
                                <td>Rs. {{ number_format((float)$r->paid_amount,2) }}</td>
                                <td><span class="badge {{ $r->status==='paid'?'bg-success-subtle text-success':'bg-warning-subtle text-warning' }}">{{ ucfirst($r->status) }}</span></td>
                                <td>{{ ucfirst($r->payment_method ?: '—') }}</td>
                                <td>{{ $r->payment_date ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'exam_results')
                        @forelse($rows as $r)
                            <tr>
                                <td>{{ trim($r->name.' '.$r->last_name) }}</td>
                                <td>{{ $r->class_name ?? '—' }}</td>
                                <td>{{ number_format($r->total_obtained,1) }} / {{ number_format($r->total_full_marks,0) }}</td>
                                <td>{{ number_format($r->percentage,1) }}%</td>
                                <td>{{ $r->gpa ? number_format($r->gpa,2) : '—' }}</td>
                                <td><span class="badge {{ $r->is_absent?'bg-secondary':($r->is_pass?'bg-success':'bg-danger') }}">{{ $r->is_absent?'AB':($r->is_pass?'Pass':'Fail') }}</span></td>
                                <td>{{ $r->class_rank ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">{{ isset($payload['_error']) ? 'Select an exam to view results.' : 'No results generated yet. Use Generate Position first.' }}</td></tr>
                        @endforelse
                    @elseif($activeKey === 'staff_records')
                        @forelse($rows as $r)
                            <tr>
                                <td>{{ trim($r->name.' '.$r->last_name) }}</td>
                                <td class="font-monospace small">{{ $r->username }}</td>
                                <td>{{ $r->designation?->name ?? '—' }}</td>
                                <td>{{ $r->department?->name ?? '—' }}</td>
                                <td>{{ $r->mobile_number }}</td>
                                <td><span class="badge {{ $r->status?'bg-success-subtle text-success':'bg-secondary-subtle text-secondary' }}">{{ $r->status?'Active':'Inactive' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">No staff records found.</td></tr>
                        @endforelse
                    @elseif($activeKey === 'fee_defaulters')
                        @forelse($rows as $r)
                            <tr>
                                <td>{{ trim(($r->student?->name ?? '').' '.($r->student?->last_name ?? '')) }}</td>
                                <td>{{ $r->student?->myClass?->name ?? '—' }}</td>
                                <td>{{ $r->feeType?->name }}</td>
                                <td class="text-danger fw-semibold">Rs. {{ number_format((float)$r->final_amount-(float)$r->paid_amount,2) }}</td>
                                <td class="{{ ($r->due_date && $r->due_date < now()->toDateString()) ? 'text-danger' : '' }}">{{ $r->due_date ?? '—' }}</td>
                                <td><span class="badge bg-warning-subtle text-warning">{{ ucfirst($r->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted text-success">✓ No fee defaulters found!</td></tr>
                        @endforelse
                    @elseif($activeKey === 'transport_finance')
                        @forelse($rows as $r)
                            <tr><td>{{ $r->route }}</td><td>{{ $r->students }}</td><td>Rs. {{ number_format($r->billed,2) }}</td><td>Rs. {{ number_format($r->collected,2) }}</td><td>Rs. {{ number_format($r->pending,2) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @else
                        @forelse($rows as $r)
                            <tr><td colspan="{{ count($columns) }}" class="text-muted">{{ is_object($r) ? json_encode($r) : $r }}</td></tr>
                        @empty
                            <tr><td colspan="{{ count($columns) }}" class="text-center text-muted">No records found.</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>
        @if(method_exists($rows,'links'))
            <div class="pt-3 no-print">{{ $rows->links() }}</div>
        @endif
    </section>
</div>
</main>
<script type="application/json" id="reportMetaColumns">@json($columns)</script>
<script type="application/json" id="reportMetaVisibleColumns">@json($visibleColumns)</script>
<script type="application/json" id="reportMetaChartType">@json($chartType)</script>
<script type="application/json" id="reportMetaChartLabels">@json($chart['labels'])</script>
<script type="application/json" id="reportMetaChartValues">@json($chart['values'])</script>
<script type="application/json" id="reportMetaChartTitle">@json($chart['title'])</script>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let reportChartInstance;
function initReportsWorkspace(root=document){
    const table=root.querySelector('#reportTable');
    if(!table) return;
    const reportColumns=JSON.parse(root.querySelector('#reportMetaColumns').textContent);
    const visibleColumns=new Set(JSON.parse(root.querySelector('#reportMetaVisibleColumns').textContent));
    const chartType=JSON.parse(root.querySelector('#reportMetaChartType').textContent);
    function applyColumns(){
        reportColumns.forEach((column,index)=>{
            const show=visibleColumns.has(column);
            table.querySelectorAll('tr').forEach(row=>{ const cell=row.children[index]; if(cell) cell.style.display=show?'':'none'; });
        });
        root.querySelectorAll('[data-export-link]').forEach(link=>{
            const url=new URL(link.href, window.location.origin);
            url.searchParams.delete('visible_columns[]');
            visibleColumns.forEach(column=>url.searchParams.append('visible_columns[]',column));
            link.href=url.toString();
        });
    }
    root.querySelectorAll('.rp-column-toggle').forEach(input=>{
        input.addEventListener('change',()=>{
            input.checked?visibleColumns.add(input.value):visibleColumns.delete(input.value);
            applyColumns();
        });
    });
    root.querySelector('#saveViewForm')?.addEventListener('submit', function(){
        this.querySelectorAll('input[name="visible_columns[]"]').forEach(node=>node.remove());
        visibleColumns.forEach(column=>{
            const input=document.createElement('input');
            input.type='hidden'; input.name='visible_columns[]'; input.value=column; this.appendChild(input);
        });
    });
    applyColumns();
    reportChartInstance?.destroy();
    reportChartInstance=new Chart(root.querySelector('#reportChart'),{
        type:chartType,
        data:{labels:JSON.parse(root.querySelector('#reportMetaChartLabels').textContent),datasets:[{label:JSON.parse(root.querySelector('#reportMetaChartTitle').textContent),data:JSON.parse(root.querySelector('#reportMetaChartValues').textContent),backgroundColor:['#0ea5e9','#8b5cf6','#f59e0b','#10b981','#ef4444'],borderColor:'#0ea5e9'}]},
        options:{responsive:true,plugins:{legend:{display:chartType==='doughnut'}}}
    });
}
async function swapReport(url, push=true){
    const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}});
    const html=await response.text();
    const doc=new DOMParser().parseFromString(html,'text/html');
    const next=doc.querySelector('#reportsWorkspace');
    if(!next) return window.location.href=url;
    document.querySelector('#reportsWorkspace').replaceWith(next);
    initReportsWorkspace(document);
    if(push) history.pushState({},'',url);
}
document.addEventListener('click', event=>{
    const link=event.target.closest('[data-report-nav]');
    if(!link) return;
    event.preventDefault();
    swapReport(link.href);
});
document.addEventListener('submit', event=>{
    if(event.target.id!=='reportFilterForm') return;
    event.preventDefault();
    const url=new URL(event.target.action || window.location.href, window.location.origin);
    url.search=new URLSearchParams(new FormData(event.target)).toString();
    swapReport(url.toString());
});
window.addEventListener('popstate',()=>swapReport(window.location.href,false));
initReportsWorkspace(document);
</script>
@endpush
