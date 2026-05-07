@extends('tenant.sms.layouts.app')

@section('page-title', 'School Calendar')

@section('style')
    <style>
        .calendar-workspace,
        .calendar-modal {
            --cal-ink: #132033;
            --cal-muted: #64748b;
            --cal-panel: rgba(255, 255, 255, .78);
            --cal-panel-strong: rgba(255, 255, 255, .94);
            --cal-border: rgba(148, 163, 184, .28);
            --cal-soft: rgba(13, 148, 136, .10);
        }

        html.dark .calendar-workspace,
        html.dark .calendar-modal {
            --cal-ink: #eef5ff;
            --cal-muted: #9fb0c8;
            --cal-panel: rgba(15, 23, 42, .78);
            --cal-panel-strong: rgba(15, 23, 42, .94);
            --cal-border: rgba(148, 163, 184, .18);
            --cal-soft: rgba(20, 184, 166, .12);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 330px;
            gap: 18px;
        }

        .calendar-board,
        .calendar-side-card {
            background: var(--cal-panel);
            border: 1px solid var(--cal-border);
            border-radius: 18px;
            box-shadow: 0 20px 46px rgba(15, 23, 42, .14);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            overflow: hidden;
        }

        .calendar-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-bottom: 1px solid var(--cal-border);
            background: rgba(226, 244, 245, .66);
        }

        html.dark .calendar-toolbar {
            background: rgba(30, 41, 59, .72);
        }

        .calendar-toolbar h2,
        .calendar-side-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
            color: var(--cal-ink);
            display: inline-flex;
            align-items: center;
            gap: 9px;
        }

        .calendar-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 18px 0;
        }

        .calendar-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border-radius: 999px;
            background: var(--cal-panel-strong);
            color: var(--cal-muted);
            border: 1px solid var(--cal-border);
            font-size: .76rem;
            font-weight: 700;
        }

        .calendar-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            flex: 0 0 auto;
        }

        #schoolCalendar {
            padding: 18px;
            color: var(--cal-ink);
        }

        .fc .fc-toolbar-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--cal-ink);
        }

        .fc .fc-button-primary {
            background: #0f172a;
            border-color: #0f172a;
            border-radius: 10px;
            font-weight: 700;
            box-shadow: none;
        }

        .fc .fc-button-primary:hover,
        .fc .fc-button-primary:focus {
            background: #0d9488;
            border-color: #0d9488;
        }

        .fc .fc-daygrid-day,
        .fc .fc-scrollgrid,
        .fc .fc-col-header-cell {
            border-color: var(--cal-border);
        }

        .fc .fc-daygrid-day-number,
        .fc .fc-col-header-cell-cushion {
            color: var(--cal-ink);
            text-decoration: none;
            font-weight: 700;
        }

        .fc .fc-day-today {
            background: var(--cal-soft) !important;
        }

        .fc-event {
            border-radius: 9px;
            padding: 2px 4px;
            font-weight: 700;
            cursor: pointer;
        }

        .fc-bs-date {
            display: block;
            margin-top: 1px;
            color: #0d9488;
            font-size: .66rem;
            font-weight: 800;
            line-height: 1;
        }

        html.dark .fc-bs-date {
            color: #5eead4;
        }

        .calendar-side-card {
            padding: 16px;
        }

        .calendar-side-list {
            display: grid;
            gap: 10px;
            margin-top: 13px;
        }

        .calendar-event-row {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr);
            gap: 10px;
            padding: 12px;
            border-radius: 14px;
            background: var(--cal-panel-strong);
            border: 1px solid var(--cal-border);
        }

        .calendar-event-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1rem;
        }

        .calendar-event-title {
            color: var(--cal-ink);
            font-weight: 800;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .calendar-event-meta {
            margin-top: 3px;
            color: var(--cal-muted);
            font-size: .78rem;
            font-weight: 700;
        }

        .calendar-empty {
            padding: 24px;
            text-align: center;
            color: var(--cal-muted);
            font-weight: 700;
            border: 1px dashed var(--cal-border);
            border-radius: 14px;
            margin-top: 13px;
        }

        .calendar-modal .modal-content {
            background: var(--cal-panel-strong);
            color: var(--cal-ink);
            border: 1px solid var(--cal-border);
            border-radius: 18px;
            overflow: hidden;
        }

        .calendar-modal .modal-header,
        .calendar-modal .modal-footer {
            border-color: var(--cal-border);
        }

        .calendar-modal .form-label {
            color: var(--cal-ink);
            font-weight: 800;
            font-size: .82rem;
        }

        .calendar-modal .form-control,
        .calendar-modal .form-select {
            border-radius: 12px;
            border-color: var(--cal-border);
            background: rgba(255, 255, 255, .85);
            color: #111827;
            min-height: 44px;
            font-weight: 700;
        }

        html.dark .calendar-modal .form-control,
        html.dark .calendar-modal .form-select {
            background: rgba(15, 23, 42, .86);
            color: #eef5ff;
        }

        @media (max-width: 1180px) {
            .calendar-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endsection

@section('content')
    @php
        $sectionsByClass = $sections->groupBy('class_id')->map(fn ($items) => $items->map(fn ($section) => [
            'id' => $section->id,
            'name' => $section->name,
        ])->values());
    @endphp

    <x-account.shell title="School Calendar"
        subtitle="Plan holidays, exams, fee deadlines, meetings, and school-wide events from one calendar."
        icon="bi-calendar3-week-fill" accent="#0d9488" :back-url="route('admin.dashboard')">

        <div class="calendar-workspace">
            <div class="calendar-grid">
                <section class="calendar-board">
                    <div class="calendar-toolbar">
                        <h2><i class="bi bi-calendar-week text-success"></i> Calendar Board</h2>
                        <button type="button" class="btn btn-success fw-bold" id="calendarAddBtn">
                            <i class="bi bi-plus-circle me-1"></i>Add Event
                        </button>
                    </div>

                    <div class="calendar-legend">
                        @foreach ($categories as $key => $category)
                            <span class="calendar-chip">
                                <span class="calendar-dot" style="background: {{ $category['color'] }}"></span>
                                {{ $category['label'] }}
                            </span>
                        @endforeach
                    </div>

                    <div id="schoolCalendar"></div>
                </section>

                <aside class="calendar-side-card">
                    <h2 class="calendar-side-title">
                        <i class="bi bi-clock-history text-success"></i> Upcoming
                    </h2>
                    <div class="calendar-side-list">
                        @forelse ($upcoming as $event)
                            <article class="calendar-event-row">
                                <span class="calendar-event-icon" style="background: {{ $event->color }}">
                                    <i class="bi {{ $event->categoryIcon() }}"></i>
                                </span>
                                <div class="min-width-0">
                                    <div class="calendar-event-title">{{ $event->title }}</div>
                                    <div class="calendar-event-meta">
                                        {{ $event->start_date?->format('d M Y, h:i A') }}
                                        @if ($event->start_bs_date)
                                            · {{ $event->start_bs_date }} B.S.
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="calendar-empty">
                                <i class="bi bi-calendar-plus d-block mb-2" style="font-size:1.6rem;"></i>
                                No upcoming events yet.
                            </div>
                        @endforelse
                    </div>
                </aside>
            </div>
        </div>

        <div class="modal fade calendar-modal" id="calendarEventModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="POST" id="calendarEventForm" action="{{ route('admin.calendar.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="_method" id="calendarFormMethod" value="POST">
                        <input type="hidden" name="workspace" value="sms">
                        <input type="hidden" name="confirm_conflict" id="calendarConfirmConflict" value="0">
                        <input type="hidden" name="event_id" id="calendarEventId" value="">

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold" id="calendarModalTitle">
                                <i class="bi bi-calendar-plus text-success me-1"></i>Add Event
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="calendarTitle">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="calendarTitle" name="title" required maxlength="180">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="calendarCategory">Category <span class="text-danger">*</span></label>
                                    <select class="form-select" id="calendarCategory" name="category" required>
                                        @foreach ($categories as $key => $category)
                                            <option value="{{ $key }}" data-color="{{ $category['color'] }}">
                                                {{ $category['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="calendarStart">Start <span class="text-danger">*</span></label>
                                    <input type="datetime-local" class="form-control" id="calendarStart" name="start_date" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="calendarEnd">End</label>
                                    <input type="datetime-local" class="form-control" id="calendarEnd" name="end_date">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="calendarColor">Color</label>
                                    <input type="color" class="form-control form-control-color w-100" id="calendarColor" name="color" value="#0d9488">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="calendarAudience">Audience <span class="text-danger">*</span></label>
                                    <select class="form-select" id="calendarAudience" name="audience" required>
                                        @foreach ($audiences as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 calendar-target calendar-target-role d-none">
                                    <label class="form-label" for="calendarTargetRole">Role</label>
                                    <select class="form-select" id="calendarTargetRole" name="target_role">
                                        <option value="">Select role</option>
                                        <option value="admin">Admin</option>
                                        <option value="staff">Staff</option>
                                        <option value="student">Student</option>
                                        <option value="parent">Parent</option>
                                    </select>
                                </div>
                                <div class="col-md-4 calendar-target calendar-target-class d-none">
                                    <label class="form-label" for="calendarClass">Class</label>
                                    <select class="form-select" id="calendarClass" name="class_id">
                                        <option value="">Select class</option>
                                        @foreach ($classes as $class)
                                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 calendar-target calendar-target-section d-none">
                                    <label class="form-label" for="calendarSection">Section</label>
                                    <select class="form-select" id="calendarSection" name="section_id">
                                        <option value="">Select section</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" role="switch" id="calendarAllDay" name="is_all_day" value="1">
                                        <label class="form-check-label fw-bold" for="calendarAllDay">All day event</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="calendarRepeat">Repeat</label>
                                    <select class="form-select" id="calendarRepeat" name="recurrence_rule">
                                        <option value="none">Does not repeat</option>
                                        <option value="monthly">Every month</option>
                                        <option value="yearly">Every year</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="calendarDescription">Description</label>
                                    <textarea class="form-control" id="calendarDescription" name="description" rows="4" maxlength="2000"></textarea>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="calendarAttachment">Attachment</label>
                                    <input type="file" class="form-control" id="calendarAttachment" name="attachment"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                    <div class="mt-2 d-none" id="calendarAttachmentLink"></div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-danger me-auto d-none" id="calendarDeleteBtn">
                                <i class="bi bi-trash me-1"></i>Delete
                            </button>
                            <button type="button" class="btn btn-outline-secondary fw-bold" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success fw-bold">
                                <i class="bi bi-check2-circle me-1"></i>Save Event
                            </button>
                        </div>
                    </form>

                    <form method="POST" id="calendarDeleteForm" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            </div>
        </div>
    </x-account.shell>
@endsection

@section('script')
    <script src="{{ asset('dist/fullcalender/index.global.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('schoolCalendar');
            if (!calendarEl || typeof FullCalendar === 'undefined') return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const modalEl = document.getElementById('calendarEventModal');
            const modal = new bootstrap.Modal(modalEl);
            const form = document.getElementById('calendarEventForm');
            const deleteForm = document.getElementById('calendarDeleteForm');
            const deleteBtn = document.getElementById('calendarDeleteBtn');
            const methodInput = document.getElementById('calendarFormMethod');
            const titleEl = document.getElementById('calendarModalTitle');
            const categoryEl = document.getElementById('calendarCategory');
            const colorEl = document.getElementById('calendarColor');
            const audienceEl = document.getElementById('calendarAudience');
            const classEl = document.getElementById('calendarClass');
            const sectionEl = document.getElementById('calendarSection');
            const confirmConflictEl = document.getElementById('calendarConfirmConflict');
            const eventIdEl = document.getElementById('calendarEventId');
            const attachmentLinkEl = document.getElementById('calendarAttachmentLink');
            const sectionsByClass = @json($sectionsByClass);
            const storeUrl = @json(route('admin.calendar.store'));
            const conflictUrl = @json(route('admin.calendar.conflicts'));
            const bsDatesUrl = @json(route('admin.calendar.bs-dates'));
            const updateUrl = @json(route('admin.calendar.update', ['calendarEvent' => '__ID__']));
            const deleteUrl = @json(route('admin.calendar.destroy', ['calendarEvent' => '__ID__']));
            let confirmedSubmit = false;
            let bsDateMap = {};

            function localValue(date) {
                if (!date) return '';
                const d = new Date(date);
                d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
                return d.toISOString().slice(0, 16);
            }

            function setClassSections(selectedSection = '') {
                const classId = classEl.value;
                const sections = sectionsByClass[classId] || [];
                sectionEl.innerHTML = '<option value="">Select section</option>';
                sections.forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.name;
                    option.selected = String(section.id) === String(selectedSection);
                    sectionEl.appendChild(option);
                });
            }

            function syncTargets() {
                const audience = audienceEl.value;
                document.querySelectorAll('.calendar-target').forEach(el => el.classList.add('d-none'));
                if (audience === 'role') document.querySelector('.calendar-target-role')?.classList.remove('d-none');
                if (audience === 'class' || audience === 'section') document.querySelector('.calendar-target-class')?.classList.remove('d-none');
                if (audience === 'section') document.querySelector('.calendar-target-section')?.classList.remove('d-none');
            }

            function resetForm(startDate = null) {
                form.reset();
                form.action = storeUrl;
                methodInput.value = 'POST';
                eventIdEl.value = '';
                confirmConflictEl.value = '0';
                titleEl.innerHTML = '<i class="bi bi-calendar-plus text-success me-1"></i>Add Event';
                deleteBtn.classList.add('d-none');
                attachmentLinkEl.classList.add('d-none');
                attachmentLinkEl.innerHTML = '';
                document.getElementById('calendarStart').value = localValue(startDate || new Date());
                document.getElementById('calendarEnd').value = '';
                colorEl.value = categoryEl.selectedOptions[0]?.dataset.color || '#0d9488';
                syncTargets();
                setClassSections();
            }

            function editEvent(info) {
                const event = info.event;
                const props = event.extendedProps || {};
                form.reset();
                form.action = updateUrl.replace('__ID__', event.id);
                methodInput.value = 'PUT';
                eventIdEl.value = event.id;
                confirmConflictEl.value = '0';
                deleteForm.action = deleteUrl.replace('__ID__', event.id);
                titleEl.innerHTML = '<i class="bi bi-pencil-square text-success me-1"></i>Edit Event';
                deleteBtn.classList.remove('d-none');

                document.getElementById('calendarTitle').value = event.title || '';
                document.getElementById('calendarDescription').value = props.description || '';
                categoryEl.value = props.category || 'academic';
                colorEl.value = props.color || categoryEl.selectedOptions[0]?.dataset.color || '#0d9488';
                document.getElementById('calendarStart').value = localValue(event.start);
                document.getElementById('calendarEnd').value = localValue(event.end);
                document.getElementById('calendarAllDay').checked = !!event.allDay;
                document.getElementById('calendarRepeat').value = props.recurrence_rule || 'none';
                audienceEl.value = props.audience || 'all';
                document.getElementById('calendarTargetRole').value = props.target_role || '';
                classEl.value = props.class_id || '';
                setClassSections(props.section_id || '');
                if (props.attachment_url) {
                    attachmentLinkEl.classList.remove('d-none');
                    attachmentLinkEl.innerHTML = '<a class="btn btn-sm btn-outline-success fw-bold" href="' + props.attachment_url + '"><i class="bi bi-paperclip me-1"></i>' + (props.attachment_name || 'Download attachment') + '</a>';
                } else {
                    attachmentLinkEl.classList.add('d-none');
                    attachmentLinkEl.innerHTML = '';
                }
                syncTargets();
                modal.show();
            }

            form.addEventListener('submit', function(e) {
                if (confirmedSubmit || categoryEl.value !== 'exam' || confirmConflictEl.value === '1') {
                    return;
                }

                e.preventDefault();
                const payload = new FormData(form);
                payload.set('_method', 'POST');

                fetch(conflictUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: payload,
                }).then(response => response.json()).then(result => {
                    if (result.conflict && !confirm(result.message || 'This exam overlaps a holiday. Save anyway?')) {
                        return;
                    }
                    confirmConflictEl.value = result.conflict ? '1' : '0';
                    confirmedSubmit = true;
                    form.submit();
                }).catch(() => {
                    confirmedSubmit = true;
                    form.submit();
                });
            });

            categoryEl.addEventListener('change', function() {
                colorEl.value = this.selectedOptions[0]?.dataset.color || '#0d9488';
            });
            audienceEl.addEventListener('change', syncTargets);
            classEl.addEventListener('change', () => setClassSections());
            document.getElementById('calendarAddBtn').addEventListener('click', function() {
                resetForm(new Date());
                modal.show();
            });
            deleteBtn.addEventListener('click', function() {
                if (deleteForm.action && confirm('Delete this calendar event?')) {
                    deleteForm.submit();
                }
            });

            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                height: 'auto',
                editable: true,
                selectable: true,
                nowIndicator: true,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,listWeek'
                },
                events: @json(route('admin.calendar.events', ['workspace' => 'sms'])),
                datesSet: function(info) {
                    const url = bsDatesUrl + '?start=' + encodeURIComponent(info.startStr) + '&end=' + encodeURIComponent(info.endStr);
                    fetch(url, { headers: { 'Accept': 'application/json' } })
                        .then(response => response.json())
                        .then(data => {
                            bsDateMap = data || {};
                            paintBsDates();
                        }).catch(() => {});
                },
                dateClick: function(info) {
                    const clicked = new Date(info.date);
                    clicked.setHours(9, 0, 0, 0);
                    resetForm(clicked);
                    modal.show();
                },
                eventClick: editEvent,
                eventDrop: updateByDrag,
                eventResize: updateByDrag,
            });

            function paintBsDates() {
                calendarEl.querySelectorAll('.fc-daygrid-day[data-date]').forEach(cell => {
                    const date = cell.getAttribute('data-date');
                    const number = cell.querySelector('.fc-daygrid-day-number');
                    if (!number || !bsDateMap[date]) return;
                    number.querySelector('.fc-bs-date')?.remove();
                    const bs = document.createElement('span');
                    bs.className = 'fc-bs-date';
                    bs.textContent = bsDateMap[date];
                    number.appendChild(bs);
                });
            }

            function updateByDrag(info) {
                fetch(updateUrl.replace('__ID__', info.event.id), {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        drag_update: 1,
                        start_date: info.event.start ? info.event.start.toISOString() : null,
                        end_date: info.event.end ? info.event.end.toISOString() : null,
                        is_all_day: info.event.allDay ? 1 : 0,
                    }),
                }).then(response => {
                    if (!response.ok) throw new Error('Unable to update event');
                    return response.json();
                }).catch(() => {
                    info.revert();
                    alert('The event could not be moved. Please try again.');
                });
            }

            resetForm(new Date());
            calendar.render();
        });
    </script>
@endsection
