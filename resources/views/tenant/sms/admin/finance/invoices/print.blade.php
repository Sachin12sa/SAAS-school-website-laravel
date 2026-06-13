<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice {{ $invoice->invoice_no }}</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #111; background: #fff; }
    .page { max-width: 800px; margin: 0 auto; padding: 30px; }
    .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid #1d4ed8; }
    .school-name { font-size: 20px; font-weight: 700; color: #1d4ed8; }
    .school-info { font-size: 11px; color: #666; margin-top: 4px; }
    .invoice-title { font-size: 24px; font-weight: 800; color: #1d4ed8; text-align: right; }
    .invoice-meta { font-size: 11px; color: #555; text-align: right; margin-top: 4px; }
    .billing-row { display: flex; gap: 24px; margin-bottom: 24px; }
    .billing-box { flex: 1; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; }
    .billing-box h4 { font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 8px; }
    .billing-box p { font-size: 13px; font-weight: 600; margin-bottom: 2px; }
    .billing-box small { font-size: 11px; color: #666; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    thead th { background: #1d4ed8; color: #fff; padding: 8px 10px; font-size: 12px; text-align: left; }
    thead th.text-right { text-align: right; }
    tbody td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; font-size: 12px; vertical-align: middle; }
    tbody td.text-right { text-align: right; }
    tbody tr:last-child td { border-bottom: none; }
    .total-row td { padding: 8px 10px; font-size: 13px; background: #f8fafc; }
    .total-row.grand td { font-weight: 700; font-size: 15px; color: #1d4ed8; background: #eff6ff; }
    .status-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; }
    .status-paid { background: #dcfce7; color: #166534; }
    .status-partial { background: #fef9c3; color: #854d0e; }
    .status-published { background: #dbeafe; color: #1e40af; }
    .footer { margin-top: 24px; padding-top: 16px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: flex-end; }
    .footer-note { font-size: 11px; color: #666; max-width: 300px; }
    .bank-details { font-size: 11px; color: #333; }
    .bank-details strong { display: block; margin-bottom: 4px; }
    .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%,-50%) rotate(-30deg); font-size: 80px; font-weight: 900; color: rgba(22,163,74,.08); pointer-events: none; z-index: 0; }
    @media print {
        body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .no-print { display: none !important; }
        .page { padding: 0; }
    }
</style>
</head>
<body>
@if($invoice->isPaid())<div class="watermark">PAID</div>@endif

<div class="page">
    {{-- Header --}}
    <div class="header">
        <div>
            <div class="school-name">{{ \App\Models\SiteSetting::get('school_name', 'Shikshara School') }}</div>
            <div class="school-info">
                {{ \App\Models\SiteSetting::get('school_address', '') }}<br>
                {{ \App\Models\SiteSetting::get('school_phone', '') }}
                @if(\App\Models\SiteSetting::get('school_email')) · {{ \App\Models\SiteSetting::get('school_email') }} @endif
            </div>
        </div>
        <div>
            <div class="invoice-title">INVOICE</div>
            <div class="invoice-meta">
                <strong>{{ $invoice->invoice_no }}</strong><br>
                Issued: {{ bs_date($invoice->published_at, 'd M Y') ?? bs_date($invoice->created_at, 'd M Y') }}
                @if($invoice->due_date)<br>Due: {{ bs_date($invoice->due_date, 'd M Y') }}@endif
            </div>
        </div>
    </div>

    {{-- Billing Info --}}
    <div class="billing-row">
        <div class="billing-box">
            <h4>Bill To</h4>
            <p>{{ $invoice->student?->name }}</p>
            <small>{{ $invoice->student?->admission_number ? 'Adm: '.$invoice->student->admission_number : '' }}</small><br>
            <small>{{ $invoice->classModel?->name }}</small><br>
            <small>{{ $invoice->academicSession?->name }}</small>
        </div>
        <div class="billing-box">
            <h4>Invoice Details</h4>
            <small>Invoice No: <strong>{{ $invoice->invoice_no }}</strong></small><br>
            <small>Period: {{ $invoice->paymentPeriod?->name ?? '—' }}</small><br>
            <small>Status: <span class="status-badge status-{{ $invoice->status }}">{{ strtoupper($invoice->status) }}</span></small>
        </div>
    </div>

    {{-- Line Items --}}
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Description</th>
                <th class="text-right">Amount</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Net Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->lines as $i => $line)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $line->description }}</td>
                <td class="text-right">Rs. {{ number_format($line->unit_amount, 2) }}</td>
                <td class="text-right">{{ $line->discount_amount > 0 ? '− Rs. '.number_format($line->discount_amount, 2) : '—' }}</td>
                <td class="text-right"><strong>Rs. {{ number_format($line->net_amount, 2) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            @if($invoice->discount_total > 0)
            <tr class="total-row">
                <td colspan="4" style="text-align:right">Total Discount:</td>
                <td style="text-align:right;color:#dc2626">− Rs. {{ number_format($invoice->discount_total, 2) }}</td>
            </tr>
            @endif
            <tr class="total-row grand">
                <td colspan="4" style="text-align:right">Total Payable:</td>
                <td style="text-align:right">Rs. {{ number_format($invoice->net_amount, 2) }}</td>
            </tr>
            @if($invoice->paid_amount > 0)
            <tr class="total-row">
                <td colspan="4" style="text-align:right;color:#16a34a">Amount Paid:</td>
                <td style="text-align:right;color:#16a34a">Rs. {{ number_format($invoice->paid_amount, 2) }}</td>
            </tr>
            @endif
            @if($invoice->balance > 0)
            <tr class="total-row" style="background:#fef2f2">
                <td colspan="4" style="text-align:right;color:#dc2626;font-weight:700">Balance Due:</td>
                <td style="text-align:right;color:#dc2626;font-weight:700">Rs. {{ number_format($invoice->balance, 2) }}</td>
            </tr>
            @endif
        </tfoot>
    </table>

    {{-- Footer --}}
    <div class="footer">
        <div class="footer-note">
            {{ \App\Models\SiteSetting::get('invoice_footer', 'Thank you. Please retain this invoice for your records.') }}
        </div>
        @if($bankProfiles)
        <div class="bank-details">
            <strong>Bank Transfer Details</strong>
            {{ $bankProfiles->bank_name }}<br>
            A/C Name: {{ $bankProfiles->account_name }}<br>
            A/C No: {{ $bankProfiles->account_number }}<br>
            @if($bankProfiles->branch)Branch: {{ $bankProfiles->branch }}@endif
        </div>
        @endif
    </div>

    <div class="no-print" style="text-align:center;margin-top:20px">
        <button onclick="window.print()" style="padding:8px 24px;background:#1d4ed8;color:#fff;border:none;border-radius:6px;font-size:14px;cursor:pointer">
            🖨️ Print Invoice
        </button>
    </div>
</div>
</body>
</html>
