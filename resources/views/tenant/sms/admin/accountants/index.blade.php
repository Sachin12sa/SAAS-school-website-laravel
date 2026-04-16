@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table title="Accountants" :rows="$getRecord" :columns="['#', 'Accountant', 'Contact', 'Qualification', 'Joined', 'Status', 'Actions']" :create-url="route('sms.admin.accountants.create')" create-text="Add accountant"
        create-icon="bi-calculator-fill" :search-url="route('sms.admin.accountants.index')" :export-url="route('sms.admin.accountants.export')" :search-fields="[
            ['name' => 'name', 'label' => 'Name', 'icon' => 'bi-person', 'placeholder' => 'Search name…'],
            ['name' => 'email', 'label' => 'Email', 'icon' => 'bi-envelope', 'placeholder' => 'Search email…'],
        ]">
        @forelse($getRecord as $key => $row)
            <tr>
                <td class="ps-4 text-muted small">{{ $key + 1 }}</td>

                {{-- Avatar + Name --}}
                <td>
                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-shrink-0">
                            @if (!empty($row->profile_pic))
                                <img src="{{ asset('storage/' . $row->profile_pic) }}" class="rounded-circle shadow-sm border"
                                    style="width:42px;height:42px;object-fit:cover">
                            @else
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary fw-bold shadow-sm"
                                    style="width:42px;height:42px;font-size:.9rem;flex-shrink:0">
                                    {{ strtoupper(substr($row->name, 0, 1)) }}{{ strtoupper(substr($row->last_name ?? '', 0, 1)) }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="fw-semibold text-dark small">{{ $row->name }} {{ $row->middle_name }}
                                {{ $row->last_name }}</div>
                            @if ($row->qualification)
                                <div class="text-muted" style="font-size:.72rem">{{ $row->qualification }}</div>
                            @endif
                        </div>
                    </div>
                </td>

                <td>
                    <div class="small text-muted"><i class="bi bi-envelope me-1"></i>{{ $row->email }}</div>
                    @if ($row->mobile_number)
                        <div class="small text-muted mt-1"><i class="bi bi-phone me-1"></i>{{ $row->mobile_number }}</div>
                    @endif
                </td>

                <td class="small">{{ $row->qualification ?? '—' }}</td>

                <td>
                    @if ($row->date_of_joining)
                        <div class="small text-dark">{{ \Carbon\Carbon::parse($row->date_of_joining)->format('d M Y') }}
                        </div>
                    @else
                        <span class="text-muted small">—</span>
                    @endif
                </td>

                <td><x-status :value="$row->status ?? 1" /></td>

                <td class="text-center pe-4">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <a href="{{ route('sms.admin.accountants.edit', $row->id) }}"
                            class="btn btn-sm btn-outline-primary px-3">
                            <i class="bi bi-pencil-fill me-1"></i>Edit
                        </a>
                        <x-confirm-modal :action="route('sms.admin.accountants.destroy', $row->id)" :message="'Delete ' . $row->name . ' ' . $row->last_name . '? This cannot be undone.'" method="DELETE">
                            <button type="button" class="btn btn-sm btn-outline-danger px-2">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </x-confirm-modal>
                    </div>
                </td>
            </tr>
        @empty
        @endforelse
    </x-data-table>
@endsection
