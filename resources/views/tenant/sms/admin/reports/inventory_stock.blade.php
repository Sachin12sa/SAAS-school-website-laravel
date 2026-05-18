@extends('tenant.sms.layouts.app')
@section('page-title','Inventory Stock Report')
@section('content')
<div class="container-fluid p-4">
<x-page-header title="Inventory Stock Report"/>
<div class="row g-3 mb-3">@foreach([['Products',$summary['products']],['Units',number_format($summary['units'],2)],['Stock Value','Rs. '.number_format($summary['stock_value'],2)],['Low Stock',$summary['low_stock']]] as [$l,$v])<div class="col-md-3"><div class="card p-3"><small class="text-muted">{{ $l }}</small><strong class="fs-4">{{ $v }}</strong></div></div>@endforeach</div>
<div class="card mb-3"><div class="card-body"><form class="row g-2"><div class="col-md-4"><select name="category_id" class="form-select"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-primary">Filter</button></div></form></div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Product</th><th>Category</th><th>Qty</th><th>Purchase Price</th><th>Stock Value</th></tr></thead><tbody>@forelse($products as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->category?->name }}</td><td>{{ number_format((float)$p->stock_qty,2) }}</td><td>Rs. {{ number_format((float)$p->purchase_price,2) }}</td><td>Rs. {{ number_format((float)$p->stock_qty*(float)$p->purchase_price,2) }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted">No products found.</td></tr>@endforelse</tbody></table></div></div>
</div>
@endsection
