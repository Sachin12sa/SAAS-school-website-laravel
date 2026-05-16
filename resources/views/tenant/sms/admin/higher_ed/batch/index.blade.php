@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table
        title="Batches"
        :rows="$batches"
        :columns="['#', 'Batch Name', 'Program', 'Year Range', 'Status', 'Actions']"
        :search-url="route('admin.higher-ed.batches.index')"
        :create-url="route('admin.higher-ed.batches.create')"
        create-text="Add Batch"
        create-icon="bi-collection-fill"
        create-color="success"
        :search-fields="[
            ['name' => 'program_id', 'label' => 'Program', 'type' => 'select', 'icon' => 'bi-mortarboard',
             'options' => ['' => 'All Programs'] + $programs->pluck('name','id')->toArray()],
        ]">

        @forelse($batches as $key => $row)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $batches->firstItem() + $key }}</td>

                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success"
                            style="width:38px;height:38px;border-radius:10px!important">
                            <i class="bi bi-collection-fill" style="font-size:1rem"></i>
                        </div>
                        <span class="fw-bold text-dark" style="font-size:.9rem">{{ $row->name }}</span>
                    </div>
                </td>

                <td class="small">{{ $row->program?->name ?? '—' }}</td>

                <td class="small text-muted">{{ $row->start_year }} – {{ $row->end_year ?? 'ongoing' }}</td>

                <td>
                    @php $statusMap = ['active' => ['bg'=>'#E1F5EE','color'=>'#085041','label'=>'Active'],
                                       'completed' => ['bg'=>'#EEF0F2','color'=>'#495057','label'=>'Completed'],
                                       'upcoming' => ['bg'=>'#FFF8E1','color'=>'#7B6100','label'=>'Upcoming']]; @endphp
                    <span class="badge fw-normal px-2 py-1"
                        style="background:{{ $statusMap[$row->status]['bg'] }};color:{{ $statusMap[$row->status]['color'] }}">
                        {{ $statusMap[$row->status]['label'] }}
                    </span>
                </td>

                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('admin.higher-ed.batches.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                        <form action="{{ route('admin.higher-ed.batches.destroy', $row->id) }}" method="POST"
                            onsubmit="return confirm('Delete this batch?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3-fill"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center py-5 text-muted">No batches found. <a href="{{ route('admin.higher-ed.batches.create') }}">Add one</a>.</td>
            </tr>
        @endforelse
    </x-data-table>
@endsection
