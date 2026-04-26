@extends('tenant.sms.layouts.app')

@section('content')
    <x-form-page title="Add Class" subtitle="Back to Class List" :back-url="route('admin.sms.classes.index')"
        :action="route('admin.sms.classes.store')" method="POST" icon="bi-building-fill" icon-color="primary"
        submit-text="Create Class" submit-icon="bi-check-circle-fill" submit-color="btn-primary">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3 d-flex align-items-center gap-2">
                <i class="bi bi-building-fill text-primary" style="font-size:14px"></i>
                <h6 class="mb-0 fw-semibold">Class Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <x-form-input name="name" label="Class Name" placeholder="e.g. Class 10, Grade 5, Nursery"
                            :required="true" />
                    </div>
                    <div class="col-md-4">
                        <x-form-select name="status" label="Status" :required="true" :selected="old('status', 0)"
                            :options="[['id' => '0', 'name' => 'Active'], ['id' => '1', 'name' => 'Inactive']]" />
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-diagram-3-fill text-success" style="font-size:14px"></i>
                    <h6 class="mb-0 fw-semibold">Initial Sections</h6>
                </div>
                <button type="button" class="btn btn-sm btn-outline-success" id="add-section-row">
                    <i class="bi bi-plus-circle me-1"></i>Add Section
                </button>
            </div>
            <div class="card-body">
                <div id="section-rows" class="row g-3">
                    @foreach (old('sections', [['name' => '', 'capacity' => '']]) as $index => $section)
                        <div class="col-12 section-row">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-7">
                                    <x-form-input name="sections[{{ $index }}][name]" label="Section Name"
                                        :value="$section['name'] ?? ''" placeholder="e.g. A, B, Morning" />
                                </div>
                                <div class="col-md-4">
                                    <x-form-input name="sections[{{ $index }}][capacity]" type="number"
                                        label="Capacity" :value="$section['capacity'] ?? ''" placeholder="e.g. 40" />
                                </div>
                                <div class="col-md-1">
                                    <button type="button" class="btn btn-outline-danger w-100 remove-section-row">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <template id="section-row-template">
            <div class="col-12 section-row">
                <div class="row g-3 align-items-end">
                    <div class="col-md-7">
                        <label class="form-label fw-semibold small text-secondary mb-1">Section Name</label>
                        <input type="text" data-name="sections[__INDEX__][name]"
                            class="form-control shadow-sm" placeholder="e.g. A, B, Morning">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-secondary mb-1">Capacity</label>
                        <input type="number" data-name="sections[__INDEX__][capacity]"
                            class="form-control shadow-sm" placeholder="e.g. 40" min="1">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-danger w-100 remove-section-row">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </x-form-page>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const rows = document.getElementById('section-rows');
            const template = document.getElementById('section-row-template');
            const addButton = document.getElementById('add-section-row');

            function nextIndex() {
                return rows.querySelectorAll('.section-row').length;
            }

            addButton?.addEventListener('click', function () {
                const index = nextIndex();
                const fragment = template.content.cloneNode(true);

                fragment.querySelectorAll('[data-name]').forEach(function (input) {
                    input.name = input.dataset.name.replace('__INDEX__', index);
                    input.removeAttribute('data-name');
                });

                rows.appendChild(fragment);
            });

            rows?.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-section-row');
                if (!button) return;

                const row = button.closest('.section-row');
                if (rows.querySelectorAll('.section-row').length === 1) {
                    row.querySelectorAll('input').forEach(input => input.value = '');
                    return;
                }

                row.remove();
            });
        });
    </script>
@endpush
