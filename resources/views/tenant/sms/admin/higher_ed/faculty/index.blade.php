@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table
        title="Faculties"
        :rows="$getRecord"
        :columns="['#', 'Faculty Name', 'Programs', 'Description', 'Status', 'Actions']"
        :search-url="route('admin.higher-ed.faculties.index')"
        :create-url="route('admin.higher-ed.faculties.create')"
        create-text="Add Faculty"
        create-icon="bi-diagram-3-fill"
        create-color="primary"
        :search-fields="[
            ['name' => 'name', 'label' => 'Faculty Name', 'icon' => 'bi-search', 'placeholder' => 'Search by name…'],
        ]">

        @forelse($getRecord as $key => $row)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary"
                            style="width:38px;height:38px;border-radius:10px!important">
                            <i class="bi bi-diagram-3-fill" style="font-size:1.1rem"></i>
                        </div>
                        <span class="fw-bold text-dark" style="font-size:.9rem">{{ $row->name }}</span>
                    </div>
                </td>

                <td>
                    <span class="badge bg-info bg-opacity-10 text-info">{{ $row->programs_count ?? $row->programs()->count() }} programs</span>
                </td>

                <td class="text-muted small">{{ Str::limit($row->description, 50) ?? '—' }}</td>

                <td>
                    <x-status :value="$row->status" :map="[
                        1 => ['label' => 'Active',   'bg' => '#E1F5EE', 'color' => '#085041'],
                        0 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                    ]" />
                </td>

                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('admin.higher-ed.faculties.edit', $row->id) }}"
                            class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                        <form action="{{ route('admin.higher-ed.faculties.destroy', $row->id) }}" method="POST"
                            onsubmit="return confirm('Delete this faculty?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3-fill"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center py-5 text-muted">No faculties found. <a href="{{ route('admin.higher-ed.faculties.create') }}">Add one</a>.</td>
            </tr>
        @endforelse
    </x-data-table>
@endsection
