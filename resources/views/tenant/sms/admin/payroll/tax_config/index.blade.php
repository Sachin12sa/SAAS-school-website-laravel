@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-percent text-danger me-2"></i>Nepal Tax Configuration</h4>
    <p class="text-muted small mb-0">Manage income tax slabs per fiscal year. Leave as seeded defaults or override for your school.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-4">
    <div class="col-xl-4">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>Add Tax Slab</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.payroll.tax-config.store') }}">@csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Fiscal Year *</label>
                            <input type="text" name="fiscal_year" class="form-control" placeholder="2081-82" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Tax Rate % *</label>
                            <input type="number" name="rate" class="form-control" step="0.01" min="0" max="100" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Gender *</label>
                            <select name="gender" class="form-select" required>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Marital Status *</label>
                            <select name="marital_status" class="form-select" required>
                                <option value="single">Individual</option>
                                <option value="couple">Couple</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Slab Min (Rs.) *</label>
                            <input type="number" name="slab_min" class="form-control" step="1" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Slab Max (Rs.)</label>
                            <input type="number" name="slab_max" class="form-control" step="1" min="0" placeholder="Leave blank for unlimited">
                        </div>
                    </div>
                    <button class="btn btn-danger w-100"><i class="bi bi-save me-1"></i>Add Slab</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-8">
        @foreach($configs->groupBy(fn($c, $k) => explode('|', $k)[0]) as $fy => $fyGroup)
        <div class="hr-panel mb-3">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-table me-1"></i>FY {{ $fy }} — Tax Slabs</h6></div>
            <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
                <thead><tr><th class="ps-3">Gender</th><th>Marital</th><th>Slab Min</th><th>Slab Max</th><th>Rate %</th><th>Active</th></tr></thead>
                <tbody>
                @foreach($fyGroup as $config)
                <tr>
                    <td class="ps-3">{{ ucfirst($config->gender) }}</td>
                    <td>{{ ucfirst($config->marital_status) }}</td>
                    <td>Rs. {{ number_format($config->slab_min, 0) }}</td>
                    <td>{{ $config->slab_max ? 'Rs. '.number_format($config->slab_max, 0) : 'Unlimited' }}</td>
                    <td class="fw-bold">{{ $config->rate }}%</td>
                    <td>
                        <form method="POST" action="{{ route('admin.payroll.tax-config.update', $config) }}">@csrf @method('PUT')
                            <input type="hidden" name="rate" value="{{ $config->rate }}">
                            <input type="hidden" name="is_active" value="{{ $config->is_active ? 0 : 1 }}">
                            <button class="btn btn-xs {{ $config->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                {{ $config->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table></div></div>
        </div>
        @endforeach
        @if($configs->isEmpty())
        <div class="alert alert-info">No tax slabs configured. Run <code>php artisan db:seed --class=PayrollTaxConfigSeeder</code> to seed Nepal defaults.</div>
        @endif
    </div>
</div>
</div></div>
@endsection
