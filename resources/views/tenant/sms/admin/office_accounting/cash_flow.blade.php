@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Cash Flow</h4><small class="text-muted">Money in vs out, last {{ $months }} months (cash basis)</small></div>
        <div class="col-auto d-flex gap-2">
            <form method="GET" class="d-flex gap-2">
                <select name="months" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach([3,6,12,24] as $m)<option value="{{ $m }}" @selected($months==$m)>{{ $m }} months</option>@endforeach
                </select>
            </form>
            <a href="{{ route('admin.office-accounting.command-center') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
        </div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Inflow</small><div class="fw-bold text-success">Rs. {{ number_format(array_sum($cashflow['inflow']),0) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Outflow</small><div class="fw-bold text-danger">Rs. {{ number_format(array_sum($cashflow['outflow']),0) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Net Cash Flow</small><div class="fw-bold text-primary">Rs. {{ number_format(array_sum($cashflow['inflow'])-array_sum($cashflow['outflow']),0) }}</div></div></div></div>
        </div>
        <div class="card border-0 shadow-sm rounded-3 mb-3"><div class="card-body"><canvas id="cf" height="90"></canvas></div></div>
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-0"><h6 class="mb-0 fw-bold">Monthly Breakdown</h6></div>
            <div class="table-responsive"><table class="table table-hover mb-0" style="font-size:.88rem">
                <thead class="table-light"><tr><th>Month</th><th class="text-end">Inflow</th><th class="text-end">Outflow</th><th class="text-end">Net</th></tr></thead>
                <tbody>
                    @foreach($cashflow['labels'] as $i => $label)
                    @php $in=$cashflow['inflow'][$i]; $out=$cashflow['outflow'][$i]; $net=$in-$out; @endphp
                    <tr><td class="fw-semibold">{{ $label }}</td>
                        <td class="text-end text-success">Rs. {{ number_format($in,2) }}</td>
                        <td class="text-end text-danger">Rs. {{ number_format($out,2) }}</td>
                        <td class="text-end fw-semibold {{ $net>=0?'text-primary':'text-danger' }}">Rs. {{ number_format($net,2) }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
    </div></div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('cf'),{type:'line',data:{labels:@json($cashflow['labels']),datasets:[
{label:'Inflow',data:@json($cashflow['inflow']),borderColor:'#16a34a',backgroundColor:'rgba(22,163,74,.1)',fill:true,tension:.3},
{label:'Outflow',data:@json($cashflow['outflow']),borderColor:'#dc2626',backgroundColor:'rgba(220,38,38,.1)',fill:true,tension:.3}]},
options:{responsive:true,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true}}}});
</script>
@endsection
