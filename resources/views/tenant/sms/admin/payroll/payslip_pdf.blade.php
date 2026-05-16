<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1a1a2e; margin: 0; padding: 20px; }
    .header { text-align: center; margin-bottom: 16px; border-bottom: 2px solid #dc3545; padding-bottom: 10px; }
    .header h2 { margin: 0; font-size: 18px; color: #dc3545; }
    .header p { margin: 2px 0; color: #555; font-size: 11px; }
    .meta { display: flex; justify-content: space-between; margin-bottom: 12px; background: #f8f9fa; padding: 10px; border-radius: 4px; }
    .meta div { font-size: 11px; }
    .meta strong { display: block; color: #333; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th { background: #343a40; color: #fff; padding: 6px 10px; font-size: 11px; text-align: left; }
    td { padding: 5px 10px; border-bottom: 1px solid #e9ecef; font-size: 11px; }
    .text-right { text-align: right; }
    .total-row td { font-weight: bold; background: #f8f9fa; }
    .net-row td { font-size: 14px; font-weight: bold; color: #dc3545; background: #fff5f5; padding: 8px 10px; }
    .stat-grid { display: flex; gap: 8px; margin-bottom: 12px; }
    .stat-box { flex: 1; border: 1px solid #dee2e6; border-radius: 4px; padding: 6px 8px; text-align: center; }
    .stat-box .label { font-size: 10px; color: #888; }
    .stat-box .value { font-size: 13px; font-weight: bold; }
    .footer { text-align: center; font-size: 10px; color: #aaa; margin-top: 20px; border-top: 1px solid #dee2e6; padding-top: 8px; }
    .sign-row { display: flex; justify-content: space-between; margin-top: 30px; }
    .sign-box { text-align: center; width: 140px; border-top: 1px solid #555; padding-top: 4px; font-size: 10px; color: #555; }
</style>
</head>
<body>

<div class="header">
    <h2>{{ tenant('name') ?? 'School' }}</h2>
    <p>Salary Slip for {{ \Carbon\Carbon::createFromDate($payslip->salary_year, $payslip->salary_month, 1)->format('F Y') }}</p>
</div>

<div class="meta">
    <div>
        <strong>Employee</strong>{{ $payslip->employee->name ?? '—' }}
        @if($payslip->employee->designation)<br><span style="color:#888">{{ $payslip->employee->designation->name ?? '' }}</span>@endif
    </div>
    <div>
        <strong>Payslip No</strong>{{ $payslip->payslip_no }}
        <strong style="margin-top:4px">Period</strong>{{ $payslip->payroll_period ?? $payslip->salary_year.'-'.str_pad($payslip->salary_month,2,'0',STR_PAD_LEFT) }}
    </div>
    <div>
        <strong>Date of Joining</strong>{{ $payslip->employee->date_of_joining ? \Carbon\Carbon::parse($payslip->employee->date_of_joining)->format('d M Y') : '—' }}
        <strong style="margin-top:4px">Status</strong>{{ ucfirst($payslip->status) }}
    </div>
</div>

<div class="stat-grid">
    <div class="stat-box"><div class="label">Working Days</div><div class="value">{{ $payslip->working_days }}</div></div>
    <div class="stat-box"><div class="label">Present</div><div class="value" style="color:#28a745">{{ $payslip->present_days }}</div></div>
    <div class="stat-box"><div class="label">Leave</div><div class="value" style="color:#ffc107">{{ $payslip->leave_days }}</div></div>
    <div class="stat-box"><div class="label">Absent</div><div class="value" style="color:#dc3545">{{ $payslip->absent_days }}</div></div>
    <div class="stat-box"><div class="label">Basic Salary</div><div class="value">Rs. {{ number_format($payslip->basic_salary, 0) }}</div></div>
</div>

<table>
    <tr><th>Earnings</th><th class="text-right">Amount</th><th>Deductions</th><th class="text-right">Amount</th></tr>
    @php
        $earns = $payslip->earnings;
        $deds  = $payslip->deductions;
        $max   = max($earns->count(), $deds->count());
    @endphp
    @for($i = 0; $i < $max; $i++)
    <tr>
        <td>{{ $earns[$i]->title ?? '' }}</td>
        <td class="text-right">{{ isset($earns[$i]) ? 'Rs. '.number_format($earns[$i]->amount, 2) : '' }}</td>
        <td>{{ $deds[$i]->title ?? '' }}</td>
        <td class="text-right" style="color:#dc3545">{{ isset($deds[$i]) ? 'Rs. '.number_format($deds[$i]->amount, 2) : '' }}</td>
    </tr>
    @endfor
    <tr class="total-row">
        <td>Total Earnings</td><td class="text-right" style="color:#28a745">Rs. {{ number_format($payslip->total_earnings, 2) }}</td>
        <td>Total Deductions</td><td class="text-right" style="color:#dc3545">Rs. {{ number_format($payslip->total_deductions, 2) }}</td>
    </tr>
</table>

<table>
    <tr class="net-row"><td colspan="3">Net Salary Payable</td><td class="text-right">Rs. {{ number_format($payslip->net_salary, 2) }}</td></tr>
</table>

@if($payslip->employee->bank_name)
<p style="font-size:11px;color:#555"><strong>Bank:</strong> {{ $payslip->employee->bank_name }} — A/C {{ $payslip->employee->account_no }}</p>
@endif

<div class="sign-row">
    <div class="sign-box">Employee Signature</div>
    <div class="sign-box">Accountant</div>
    <div class="sign-box">Principal / HOD</div>
</div>

<div class="footer">This is a computer-generated payslip. No signature required if digitally verified. — {{ tenant('name') }}</div>
</body>
</html>
