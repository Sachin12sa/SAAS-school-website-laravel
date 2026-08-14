@extends('tenant.sms.layouts.app')

@section('content')
@php
    // Same shape every other list in the school uses — the columns array drives
    // the header, the slot supplies the rows.
    $canCreate = auth()->user()?->can('create', \App\Models\Assessment\Assessment::class) ?? false;

    $columns = ['#', 'Assessment', 'Type', 'Term', 'Dates', 'Subjects', 'Status'];
    if ($canCreate) { $columns[] = 'Actions'; }
@endphp

<x-data-table
    title="Assessments"
    :rows="$assessments"
    :columns="$columns"
    :search-url="route('admin.assessment.index')"
    :export-url="route('admin.assessment.export')"
    :create-url="$canCreate ? route('admin.assessment.create') : null"
    create-text="Create Assessment"
    create-icon="bi-clipboard2-plus-fill"
    create-color="primary"
    empty-msg="No assessments found"
    :search-fields="[
        ['name' => 'q', 'label' => 'Assessment Name', 'icon' => 'bi-search', 'placeholder' => 'Search by name...'],
        [
            'name' => 'type', 'label' => 'Type', 'type' => 'select', 'icon' => 'bi-grid-3x3-gap',
            'options' => $types, 'placeholder' => '-- All Types --',
        ],
        [
            'name' => 'status', 'label' => 'Status', 'type' => 'select', 'icon' => 'bi-flag',
            'options' => $statuses, 'placeholder' => '-- All Status --',
        ],
        [
            'name' => 'term', 'label' => 'Term', 'type' => 'select', 'icon' => 'bi-calendar3',
            'options' => $termOptions, 'placeholder' => '-- All Terms --',
        ],
        ['name' => 'from', 'label' => 'Starts From', 'type' => 'bsdate', 'icon' => 'bi-calendar-event'],
        ['name' => 'to',   'label' => 'Starts Before', 'type' => 'bsdate', 'icon' => 'bi-calendar-event'],
    ]">

    @foreach ($assessments as $key => $assessment)
        <tr class="align-middle">
            <td class="ps-4 text-muted small">
                {{ $assessments->firstItem() + $key }}
            </td>

            <td>
                <a href="{{ route('admin.assessment.show', $assessment->id) }}"
                   class="fw-semibold text-decoration-none">{{ $assessment->name }}</a>
                @if ($assessment->entryIsLocked())
                    <i class="bi bi-lock-fill text-muted ms-1" title="Mark entry closed"></i>
                @endif
                @if ($assessment->description)
                    <div class="text-muted" style="font-size:.72rem">{{ Str::limit($assessment->description, 60) }}</div>
                @endif
            </td>

            <td>
                <span class="badge bg-primary bg-opacity-10 text-primary">{{ $assessment->type->label() }}</span>
            </td>

            <td class="small text-muted">{{ $assessment->term->name ?? '—' }}</td>

            <td class="small text-muted">
                {{ bs_date($assessment->start_date, 'd M Y') }}
                @if ($assessment->end_date)
                    <div style="font-size:.72rem">to {{ bs_date($assessment->end_date, 'd M Y') }}</div>
                @endif
            </td>

            <td class="text-center">
                <span class="badge bg-secondary bg-opacity-10 text-secondary">
                    {{ $assessment->subjects_count }}
                </span>
            </td>

            <td>
                {{-- Lifecycle stage, in the house badge style. --}}
                @php
                    $tone = match ($assessment->status->value) {
                        'draft'      => 'secondary',
                        'calculated' => 'info',
                        'verified'   => 'primary',
                        'approved'   => 'warning',
                        'published'  => 'success',
                        'withheld'   => 'danger',
                        default      => 'secondary',
                    };
                @endphp
                <span class="badge bg-{{ $tone }} bg-opacity-10 text-{{ $tone }}">
                    {{ $assessment->status->label() }}
                </span>
            </td>

            @if ($canCreate)
                <td class="text-center pe-4">
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            Actions
                        </button>
                        {{-- A dropdown rather than a row of buttons: an assessment
                             has eight or nine useful destinations and a row of them
                             pushes the table sideways. --}}
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.assessment.show', $assessment->id) }}">
                                <i class="bi bi-eye me-2"></i>Open</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.assessment.entry', $assessment->id) }}">
                                <i class="bi bi-pencil-square me-2"></i>Marks register</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.assessment.schedule', $assessment->id) }}">
                                <i class="bi bi-calendar-week me-2"></i>Schedule</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('admin.assessment.ledger', $assessment->id) }}">
                                <i class="bi bi-journal-text me-2"></i>Ledger</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.assessment.marksheet', $assessment->id) }}">
                                <i class="bi bi-file-earmark-text me-2"></i>Marksheets</a></li>
                            <li><a class="dropdown-item" target="_blank"
                                   href="{{ route('admin.assessment.report-card', $assessment->id) }}">
                                <i class="bi bi-printer me-2"></i>Report cards</a></li>
                            <li><a class="dropdown-item" target="_blank"
                                   href="{{ route('admin.assessment.admit-card', $assessment->id) }}">
                                <i class="bi bi-person-vcard me-2"></i>Admit cards</a></li>
                        </ul>
                    </div>
                </td>
            @endif
        </tr>
    @endforeach

</x-data-table>
@endsection
