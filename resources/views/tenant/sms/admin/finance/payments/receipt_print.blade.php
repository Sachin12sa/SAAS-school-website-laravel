<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt {{ $payment->receipt_no }}</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #111; }
    .receipt { width: 320px; margin: 0 auto; padding: 20px; border: 1px dashed #999; }
    .school-name { font-size: 16px; font-weight: 700; color: #1d4ed8; text-align: center; }
    .center { text-align: center; }
    .meta-row { display: flex; justify-content: space-between; margin: 6px 0; font-size: 11px; }
    .divider { border-top: 1px dashed #999; margin: 8px 0; }
    table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 11px; }
    td { padding: 3px 0; vertical-align: top; }
    td.right { text-align: right; }
    .total-row td { font-weight: 700; border-top: 1px dashed #999; padding-top: 6px; }
    .stamp { text-align: center; margin-top: 10px; font-size: 13px; font-weight: 800; color: #16a34a; border: 2px solid #16a34a; display: inline-block; padding: 2px 12px; border-radius: 4px; }
    @media print { body { print-color-adjust: exact; } .no-print { display: none !important; } }
</style>
</head>
<body>
<div class="receipt">
    <div class="school-name">{{ $school_name }}</div>
    @if($school_address)<p class="center" style="font-size:10px;color:#666;margin:2px 0">{{ $school_address }}</p>@endif
    <p class="center" style="font-size:11px;font-weight:600;margin:4px 0">PAYMENT RECEIPT</p>

    <div class="divider"></div>

    <div class="meta-row"><span>Receipt No:</span><strong>{{ $payment->receipt_no }}</strong></div>
    <div class="meta-row"><span>Date:</span><span>{{ bs_date($payment->payment_date, 'd M Y') }}</span></div>
    <div class="meta-row"><span>Invoice:</span><span>{{ $invoice->invoice_no }}</span></div>

    <div class="divider"></div>

    <div class="meta-row"><span>Student:</span><strong>{{ $student->name }}</strong></div>
    @if($student->admission_number)<div class="meta-row"><span>Adm No:</span><span>{{ $student->admission_number }}</span></div>@endif

    <div class="divider"></div>

    <table>
        @foreach($allocations as $alloc)
        <tr>
            <td>{{ $alloc->invoiceLine?->description ?? 'Fee' }}</td>
            <td class="right">Rs. {{ number_format($alloc->allocated_amount, 2) }}</td>
        </tr>
        @endforeach
        <tr class="total-row"><td>TOTAL RECEIVED</td><td class="right">Rs. {{ number_format($payment->amount, 2) }}</td></tr>
    </table>

    <div class="divider"></div>

    <div class="meta-row"><span>Method:</span><span>{{ $payment->method_label }}</span></div>
    @if($payment->transaction_reference)<div class="meta-row"><span>Ref:</span><span>{{ $payment->transaction_reference }}</span></div>@endif
    <div class="meta-row"><span>Balance:</span><strong class="{{ $invoice->balance > 0 ? '' : '' }}">Rs. {{ number_format($invoice->balance, 2) }}</strong></div>

    @if($invoice->isPaid())
    <div style="text-align:center;margin-top:8px">
        <span class="stamp">✓ PAID IN FULL</span>
    </div>
    @endif

    <div class="divider"></div>
    <p class="center" style="font-size:10px;color:#888">Thank you for your payment.</p>
    <p class="center" style="font-size:10px;color:#888">Collected by: {{ $payment->collector?->name ?? 'System' }}</p>
</div>

<div class="no-print" style="text-align:center;margin-top:16px">
    <button onclick="window.print()" style="padding:6px 20px;background:#16a34a;color:#fff;border:none;border-radius:4px;cursor:pointer">🖨️ Print</button>
</div>
</body>
</html>
