@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table
        title="Programs"
        :rows="$getRecord"
        :columns="['#', 'Program', 'Faculty', 'Level', 'Affiliation', 'System', 'Grading', 'Status', 'Actions']"
        :search-url="route('admin.higher-ed.programs.index')"
        :create-url="route('admin.higher-ed.programs.create')"
        create-text="Add Program"
        create-icon="bi-mortarboard-fill"
        create-color="primary"
        :search-fields="[
            ['name' => 'name', 'label' => 'Program Name', 'icon' => 'bi-search', 'placeholder' => 'Search…'],
            ['name' => 'degree_level', 'label' => 'Degree Level', 'type' => 'select', 'icon' => 'bi-filter',
             'options' => ['' => 'All Levels', 'plus_two' => '+2 / Grade 11-12', 'bachelor' => 'Bachelor', 'master' => 'Master', 'phd' => 'PhD', 'diploma' => 'Diploma']],
        ]">

        @forelse($getRecord as $key => $row)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success"
                            style="width:38px;height:38px;border-radius:10px!important">
                            <i class="bi bi-mortarboard-fill" style="font-size:1.1rem"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size:.9rem">{{ $row->name }}</div>
                            @if($row->code)
                                <div class="text-muted" style="font-size:.75rem">{{ $row->code }}</div>
                            @endif
                        </div>
                    </div>
                </td>

                <td class="small">{{ $row->faculty?->name ?? '—' }}</td>

                <td>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary">
                        {{ ucfirst($row->degree_level) }} · {{ $row->duration_years }}yr · {{ $row->total_levels }} {{ $row->academic_system === 'semester' ? 'sem' : 'yr' }}
                    </span>
                </td>

                <td class="small fw-medium">{{ $row->affiliation }}</td>

                <td>
                    <span class="badge {{ $row->academic_system === 'semester' ? 'bg-info' : 'bg-warning' }} bg-opacity-10
                        {{ $row->academic_system === 'semester' ? 'text-info' : 'text-warning' }}">
                        {{ ucfirst($row->academic_system) }}
                    </span>
                </td>

                <td>
                    <span class="badge bg-purple bg-opacity-10" style="color:#6f42c1;background:#f3f0ff">
                        {{ strtoupper($row->grading_system) }}
                    </span>
                </td>

                <td>
                    <x-status :value="$row->status" :map="[
                        1 => ['label' => 'Active',   'bg' => '#E1F5EE', 'color' => '#085041'],
                        0 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                    ]" />
                </td>

                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('admin.higher-ed.programs.show', $row->id) }}"
                            class="btn btn-sm btn-outline-info" title="View levels">
                            <i class="bi bi-eye-fill"></i>
                        </a>
                        <a href="{{ route('admin.higher-ed.programs.edit', $row->id) }}"
                            class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                        <form action="{{ route('admin.higher-ed.programs.destroy', $row->id) }}" method="POST"
                            onsubmit="return confirm('Delete this program?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3-fill"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center py-5 text-muted">No programs found. <a href="{{ route('admin.higher-ed.programs.create') }}">Add one</a>.</td>
            </tr>
        @endforelse
    </x-data-table>
@endsection
