@extends('tenant.sms.layouts.app')

@section('content')
    @php
        $canManageSubject = auth()->user()?->canAccess('subject_manage') ?? false;
        $columns = ['#', 'Subject', 'Code', 'Credit Hours', 'Marks Setup', 'Type', 'Calculate', 'Status'];
        if ($canManageSubject) {
            $columns[] = 'Actions';
        }
    @endphp
    <x-data-table title="Subject List" :rows="$getRecord" :columns="$columns"
        :search-url="route('admin.sms.subjects.index')" :export-url="route('admin.sms.subjects.export')"
        :create-url="$canManageSubject ? route('admin.sms.subjects.create') : null" create-text="Add New Subject" create-icon="bi-journal-plus"
        create-color="primary" empty-msg="No subjects found" :search-fields="[
            ['name' => 'name', 'label' => 'Subject Name', 'icon' => 'bi-search', 'placeholder' => 'Search by subject name...'],
            ['name' => 'code', 'label' => 'Subject Code', 'icon' => 'bi-upc-scan', 'placeholder' => 'Search by code...'],
            [
                'name' => 'type',
                'label' => 'Subject Type',
                'type' => 'select',
                'icon' => 'bi-tag',
                'options' => ['0' => 'Theory', '1' => 'Practical'],
                'placeholder' => '-- All Types --',
            ],
            [
                'name' => 'calculate_marks',
                'label' => 'Calculate',
                'type' => 'select',
                'icon' => 'bi-calculator',
                'options' => ['1' => 'Yes', '0' => 'No'],
                'placeholder' => '-- All --',
            ],
            [
                'name' => 'status',
                'label' => 'Status',
                'type' => 'select',
                'icon' => 'bi-toggle-on',
                'options' => ['0' => 'Active', '1' => 'Inactive'],
                'placeholder' => '-- All Status --',
            ],
            ['name' => 'date', 'label' => 'Created Date', 'type' => 'date', 'icon' => 'bi-calendar-event'],
        ]">

        @foreach ($getRecord as $key => $value)
            <tr class="align-middle">
                <td class="ps-4 text-muted small">{{ $getRecord->firstItem() + $key }}</td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0 bg-primary bg-opacity-10 text-primary"
                            style="width:30px;height:30px;font-size:.8rem;">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <div>
                            <div class="fw-semibold small text-dark">{{ $value->name }}</div>
                            @if ($value->author)
                                <div class="text-muted" style="font-size:.72rem;">{{ $value->author }}</div>
                            @endif
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-light text-dark border px-2 py-1">
                        {{ $value->code }}
                    </span>
                </td>
                <td>
                    <div class="small text-dark">
                        <span class="fw-semibold">T:</span> {{ rtrim(rtrim(number_format((float) $value->theory_credit_hour, 2), '0'), '.') }}
                    </div>
                    <div class="small text-muted">
                        <span class="fw-semibold">P:</span> {{ rtrim(rtrim(number_format((float) $value->practical_credit_hour, 2), '0'), '.') }}
                    </div>
                    <div class="small text-primary">
                        <span class="fw-semibold">Total:</span> {{ rtrim(rtrim(number_format((float) $value->credit_hour, 2), '0'), '.') }}
                    </div>
                </td>
                <td>
                    <div class="small text-dark">
                        <span class="fw-semibold">Theory:</span>
                        {{ rtrim(rtrim(number_format((float) ($value->theory_full_marks ?? 75), 2), '0'), '.') }}
                        /
                        {{ rtrim(rtrim(number_format((float) ($value->theory_pass_marks ?? (($value->theory_full_marks ?? 75) * .35)), 2), '0'), '.') }}
                    </div>
                    <div class="small text-muted">
                        <span class="fw-semibold">Practical:</span>
                        {{ rtrim(rtrim(number_format((float) ($value->practical_full_marks ?? 25), 2), '0'), '.') }}
                        /
                        {{ rtrim(rtrim(number_format((float) ($value->practical_pass_marks ?? (($value->practical_full_marks ?? 25) * .40)), 2), '0'), '.') }}
                    </div>
                </td>
                <td>
                    @if ($value->type == 0)
                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1">
                            <i class="bi bi-book me-1"></i>Theory
                        </span>
                    @else
                        <span class="badge bg-warning bg-opacity-10 text-warning px-2 py-1">
                            <i class="bi bi-eyedropper me-1"></i>Practical
                        </span>
                    @endif
                </td>
                <td>
                    @if ($value->calculate_marks)
                        <span class="badge bg-success bg-opacity-10 text-success px-2 py-1">Yes</span>
                    @else
                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1">No</span>
                    @endif
                </td>
                <td>
                    <x-status :value="$value->status" :map="[
                        0 => ['label' => 'Active', 'bg' => '#E1F5EE', 'color' => '#085041'],
                        1 => ['label' => 'Inactive', 'bg' => '#FCEBEB', 'color' => '#A32D2D'],
                    ]" />
                </td>
                @if($canManageSubject)
                    <td class="text-center pe-4">
                        <div class="d-flex align-items-center justify-content-center gap-1">
                            <a href="{{ route('admin.sms.subjects.edit', $value->id) }}"
                                class="btn btn-sm btn-outline-primary border p-1 px-2" style="border-radius: 6px;">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <x-confirm-modal :action="route('admin.sms.subjects.destroy', $value->id)" :message="'Delete subject ' . $value->name . '?'" method="DELETE">
                                <button type="button" class="btn btn-sm btn-outline-danger border p-1 px-2"
                                    style="border-radius: 6px;">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </x-confirm-modal>
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-data-table>
@endsection
