@extends('tenant.sms.layouts.app')
@section('page-title','Hostel Occupancy Report')
@section('content')
<div class="container-fluid p-4"><x-page-header title="Hostel Occupancy Report"/>
<div class="row g-3 mb-3">@foreach([['Rooms',$summary['rooms']],['Capacity',$summary['capacity']],['Occupied',$summary['occupied']],['Occupancy',$summary['occupancy_rate'].'%']] as [$l,$v])<div class="col-md-3"><div class="card p-3"><small class="text-muted">{{ $l }}</small><strong class="fs-4">{{ $v }}</strong></div></div>@endforeach</div>
<div class="card mb-3"><div class="card-body"><form class="row g-2"><div class="col-md-4"><select name="hostel_id" class="form-select"><option value="">All hostels</option>@foreach($hostels as $h)<option value="{{ $h->id }}" @selected(request('hostel_id')==$h->id)>{{ $h->name }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-primary">Filter</button></div></form></div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Hostel</th><th>Room</th><th>Capacity</th><th>Occupied</th><th>Available</th><th>Occupancy</th></tr></thead><tbody>@forelse($rooms as $r)@php($rate=$r->capacity?round(($r->occupied_count/$r->capacity)*100,1):0)<tr><td>{{ $r->hostel?->name }}</td><td>{{ $r->room_no }}</td><td>{{ $r->capacity }}</td><td>{{ $r->occupied_count }}</td><td>{{ max(0,$r->capacity-$r->occupied_count) }}</td><td>{{ $rate }}%</td></tr>@empty<tr><td colspan="6" class="text-center text-muted">No rooms found.</td></tr>@endforelse</tbody></table></div></div></div>
@endsection
