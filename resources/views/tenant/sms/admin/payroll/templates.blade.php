@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid"><h4 class="fw-semibold mb-1"><i class="bi bi-diagram-3-fill text-danger me-2"></i>Salary Templates</h4><p class="text-muted small mb-0">Create reusable salary grades with allowances and deductions.</p></div></div>
<div class="app-content"><div class="container-fluid"><x-alert />
<div class="row g-4">
    <div class="col-xl-5">
        <form method="POST" action="{{ route('admin.payroll.templates.store') }}" class="hr-panel">@csrf
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>Create Template</h6></div>
            <div class="panel-body">
                <div class="mb-3"><label class="form-label fw-semibold small">Salary Grade *</label><input name="name" class="form-control" placeholder="Grade A" required></div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold small">Basic Salary *</label><input name="basic_salary" type="number" step="0.01" min="0" class="form-control calc" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold small">Overtime Rate / Hour</label><input name="overtime_rate" type="number" step="0.01" min="0" class="form-control"></div>
                </div>
                <hr>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between mb-2"><strong class="small">Allowances</strong><button type="button" class="btn btn-sm btn-outline-success" onclick="addTplRow('allowances')"><i class="bi bi-plus"></i></button></div>
                        <div id="allowancesRows"><div class="input-group mb-2"><input name="allowances[0][title]" class="form-control" placeholder="Allowance"><input name="allowances[0][amount]" type="number" step="0.01" class="form-control calc" placeholder="Amount"></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between mb-2"><strong class="small">Deductions</strong><button type="button" class="btn btn-sm btn-outline-danger" onclick="addTplRow('deductions')"><i class="bi bi-plus"></i></button></div>
                        <div id="deductionsRows"><div class="input-group mb-2"><input name="deductions[0][title]" class="form-control" placeholder="Deduction"><input name="deductions[0][amount]" type="number" step="0.01" class="form-control calc" placeholder="Amount"></div></div>
                    </div>
                </div>
                <div class="mt-3 rounded-3 bg-light p-3 d-flex justify-content-between"><span class="fw-semibold">Estimated Net Salary</span><strong id="netPreview">Rs. 0.00</strong></div>
                <button class="btn btn-danger w-100 mt-3"><i class="bi bi-save me-1"></i>Save Template</button>
            </div>
        </form>
    </div>
    <div class="col-xl-7">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Template List</h6></div>
            <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
                <thead><tr><th class="ps-3">Grade</th><th>Basic</th><th>Allowance</th><th>Deduction</th><th>Net</th><th class="text-center">Action</th></tr></thead>
                <tbody>@forelse($templates as $template)<tr>
                    <td class="ps-3 fw-semibold">{{ $template->name }}</td><td>Rs. {{ number_format($template->basic_salary,2) }}</td><td class="text-success">Rs. {{ number_format($template->total_allowances,2) }}</td><td class="text-danger">Rs. {{ number_format($template->total_deductions,2) }}</td><td class="fw-bold">Rs. {{ number_format($template->net_salary,2) }}</td>
                    <td class="text-center"><x-confirm-modal :action="route('admin.payroll.templates.destroy',$template)" message="Delete salary template?" method="DELETE"><button class="btn btn-sm btn-outline-danger" type="button"><i class="bi bi-trash"></i></button></x-confirm-modal></td>
                </tr>@empty<tr><td colspan="6" class="text-center py-4 text-muted">No salary templates yet.</td></tr>@endforelse</tbody>
            </table></div></div>
            <div class="card-footer">{{ $templates->links() }}</div>
        </div>
    </div>
</div></div></div>
@endsection
@push('scripts')
<script>
let c={allowances:1,deductions:1};function addTplRow(t){let i=c[t]++,p=t==='allowances'?'Allowance':'Deduction';document.getElementById(t+'Rows').insertAdjacentHTML('beforeend',`<div class="input-group mb-2"><input name="${t}[${i}][title]" class="form-control" placeholder="${p}"><input name="${t}[${i}][amount]" type="number" step="0.01" class="form-control calc" placeholder="Amount"></div>`)}
document.addEventListener('input',()=>{let nums=[...document.querySelectorAll('.calc')].map(i=>Number(i.value||0));let basic=nums[0]||0,allow=[...document.querySelectorAll('input[name^="allowances"][name$="[amount]"]')].reduce((s,i)=>s+Number(i.value||0),0),ded=[...document.querySelectorAll('input[name^="deductions"][name$="[amount]"]')].reduce((s,i)=>s+Number(i.value||0),0);document.getElementById('netPreview').textContent='Rs. '+Math.max(basic+allow-ded,0).toLocaleString(undefined,{minimumFractionDigits:2})});
</script>
@endpush

