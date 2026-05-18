@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table
        title="Program Enrollments"
        :rows="$getRecord"
        :columns="['#', 'Student', 'Program', 'Batch', 'Enroll No.', 'Symbol No.', 'Current Level', 'Status', 'Actions']"
        :search-url="route('admin.higher-ed.enrollments.index')"
        :create-url="route('admin.higher-ed.enrollments.create')"
        create-text="Enroll Student"
        create-icon="bi-person-plus-fill"
        create-color="primary"
        :search-fields="[
            ['name' => 'search', 'label' => 'Student Name', 'icon' => 'bi-search', 'placeholder' => 'Search by name…'],
            ['name' => 'symbol', 'label' => 'Symbol No.', 'icon' => 'bi-hash', 'placeholder' => 'Search by symbol no…'],
            ['name' => 'program_id', 'label' => 'Program', 'type' => 'select', 'icon' => 'bi-mortarboard',
             'options' => ['' => 'All Programs'] + $programs->pluck('name','id')->toArray()],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'icon' => 'bi-filter',
             'options' => ['' => 'All', 'active' => 'Active', 'completed' => 'Completed', 'dropped' => 'Dropped', 'transferred' => 'Transferred']],
        ]">

        @forelse($getRecord as $key => $row)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                <td>
                    <div class="fw-bold text-dark" style="font-size:.9rem">{{ $row->student?->name }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ $row->student?->email }}</div>
                </td>

                <td class="small fw-medium">{{ $row->program?->name }}</td>
                <td class="small text-muted">{{ $row->batch?->name }}</td>
                <td class="small text-muted">{{ $row->enrollment_number ?? '—' }}</td>

                <td class="small">
                    @php $currentLevel = $row->levelEnrollments->where('status','enrolled')->last(); @endphp
                    @if($currentLevel?->symbol_number)
                        <span class="badge bg-primary bg-opacity-10 text-primary font-monospace">
                            {{ $currentLevel->symbol_number }}
                        </span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>

                <td>
                    @if($currentLevel)
                        <span class="badge bg-info bg-opacity-10 text-info">{{ $currentLevel->level?->label }}</span>
                    @else
                        <span class="text-muted small">—</span>
                    @endif
                </td>

                <td>
                    @php $statusColors = ['active'=>['#E1F5EE','#085041'],'completed'=>['#EEF0F2','#495057'],'dropped'=>['#FCEBEB','#A32D2D'],'transferred'=>['#FFF8E1','#7B6100']]; @endphp
                    <span class="badge fw-normal px-2 py-1"
                        style="background:{{ $statusColors[$row->status][0] }};color:{{ $statusColors[$row->status][1] }}">
                        {{ ucfirst($row->status) }}
                    </span>
                </td>

                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('admin.higher-ed.enrollments.show', $row->id) }}" class="btn btn-sm btn-outline-info" title="View">
                            <i class="bi bi-eye-fill"></i>
                        </a>
                        <a href="{{ route('admin.higher-ed.enrollments.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center py-5 text-muted">No enrollments found. <a href="{{ route('admin.higher-ed.enrollments.create') }}">Enroll a student</a>.</td>
            </tr>
        @endforelse
    </x-data-table>
@endsection
