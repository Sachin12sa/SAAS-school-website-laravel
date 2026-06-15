@props(['subjectOptions', 'teachers', 'slotData', 'classrooms' => collect(), 'timeSlots' => collect()])

@php
    $teacherPayload = $teachers->map(function ($teacher) {
        $contract = $teacher->activeStaffContract;

        return [
            'id' => $teacher->id,
            'name' => trim($teacher->name.' '.$teacher->last_name),
            'contract' => $contract?->employment_type ? str_replace('_', ' ', ucfirst($contract->employment_type)) : 'No contract',
            'target_minutes' => (int) ($contract?->target_minutes_per_week ?? 0),
            'assigned_minutes' => (int) ($teacher->assigned_minutes ?? 0),
            'assigned_periods' => (int) ($teacher->assigned_periods ?? 0),
            'has_contract' => (bool) $contract,
            'availability_is_set' => (bool) $teacher->availability_is_set,
            'availability_is_available' => $teacher->availability_is_available,
            'availability_start_time' => $teacher->availability_start_time,
            'availability_end_time' => $teacher->availability_end_time,
            'availability_max_periods' => $teacher->availability_max_periods,
        ];
    })->values();

    $periodTemplatePayload = $timeSlots->map(fn ($slot) => [
        'id' => $slot->id,
        'name' => $slot->name,
        'day_type' => $slot->day_type ?? 'normal',
        'start_time' => substr($slot->start_time, 0, 5),
        'end_time' => substr($slot->end_time, 0, 5),
        'is_break' => (bool) $slot->is_break,
    ])->values();
@endphp

<script>
    const subjectOptions = @json($subjectOptions->map(fn($subject) => ['id' => $subject->subject_id, 'name' => $subject->subject_name])->values());
    const teacherOptions = @json($teacherPayload);
    const classroomOptions = @json($classrooms->map(fn($room) => ['id' => $room->id, 'name' => $room->name, 'type' => $room->type])->values());
    const periodTemplates = @json($periodTemplatePayload);
    const existingRows = @json($slotData);

    $('#class_id').on('change', function() {
        const classId = $(this).val();
        const $section = $('#section_id');
        $section.html('<option value="">Loading...</option>');

        if (!classId) {
            $section.html('<option value="">Select section</option>');
            return;
        }

        $.post('{{ route('admin.class-timetables.sections') }}', {
            _token: '{{ csrf_token() }}',
            class_id: classId
        }, function(res) {
            let html = '<option value="">Select section</option>';
            if (!res.sections || res.sections.length === 0) {
                html = '<option value="0">No section</option>';
            } else {
                res.sections.forEach(section => {
                    html += '<option value="' + section.id + '">Section ' + section.name + '</option>';
                });
            }
            $section.html(html);
        });
    });

    function subjectSelect(index, selected) {
        let html = '<select name="timetable[' + index + '][subject_id]" class="form-select subject-select"><option value="">Select subject</option>';
        subjectOptions.forEach(subject => {
            html += '<option value="' + subject.id + '"' + (String(selected || '') === String(subject.id) ? ' selected' : '') + '>' + escapeHtml(subject.name) + '</option>';
        });
        return html + '</select>';
    }

    function teacherSelect(index, selected, row = {}) {
        let html = '<select name="timetable[' + index + '][teacher_id]" class="form-select teacher-select"><option value="">Select teacher</option>';
        teacherOptions.forEach(teacher => {
            const target = teacher.target_minutes ? formatHours(teacher.target_minutes) : 'No target';
            const assigned = formatHours(teacher.assigned_minutes);
            const availability = teacherAvailabilityStatus(teacher, row.start_time || '', row.end_time || '');
            const label = teacher.name + ' · ' + availability.label + ' · ' + assigned + ' assigned / ' + target;
            html += '<option value="' + teacher.id + '"' + (String(selected || '') === String(teacher.id) ? ' selected' : '') + ' data-availability="' + escapeAttr(availability.label) + '">' + escapeHtml(label) + '</option>';
        });
        return html + '</select><div class="teacher-load small text-muted mt-1"></div>';
    }

    function classroomSelect(index, selected, roomNumber) {
        let html = '<select name="timetable[' + index + '][classroom_id]" class="form-select classroom-select"><option value="">Manual / No room</option>';
        classroomOptions.forEach(room => {
            html += '<option value="' + room.id + '"' + (String(selected || '') === String(room.id) ? ' selected' : '') + '>' + escapeHtml(room.name) + '</option>';
        });
        html += '</select>';
        html += '<input type="text" name="timetable[' + index + '][room_number]" class="form-control room-number mt-1" value="' + escapeAttr(roomNumber || '') + '" placeholder="Optional manual room text">';
        return html;
    }

    function addScheduleRow(row = {}) {
        const index = $('#schedule-rows tr').length;
        const isBreak = Number(row.is_break || 0) === 1;
        const trClass = isBreak ? 'break-row' : '';
        const html = `
            <tr class="${trClass}" data-row-index="${index}">
                <td class="text-center">
                    <input type="hidden" name="timetable[${index}][time_slot_id]" class="time-slot-id" value="${row.time_slot_id || ''}">
                    <input type="hidden" name="timetable[${index}][is_break]" class="break-value" value="${isBreak ? 1 : 0}">
                    <input type="checkbox" class="form-check-input break-toggle" ${isBreak ? 'checked' : ''}>
                </td>
                <td>
                    <div class="subject-wrap" style="${isBreak ? 'display:none;' : ''}">${subjectSelect(index, row.subject_id || '')}</div>
                    <input type="text" name="timetable[${index}][title]" class="form-control break-title" value="${escapeAttr(row.title || 'Break')}" placeholder="Break title" style="${isBreak ? '' : 'display:none;'}">
                </td>
                <td>
                    <div class="teacher-wrap" style="${isBreak ? 'display:none;' : ''}">${teacherSelect(index, row.teacher_id || '', row)}</div>
                    <span class="badge bg-warning text-dark break-note" style="${isBreak ? '' : 'display:none;'}">No teacher needed</span>
                </td>
                <td><input type="time" name="timetable[${index}][start_time]" class="form-control start-time" value="${row.start_time || ''}"></td>
                <td><input type="time" name="timetable[${index}][end_time]" class="form-control end-time" value="${row.end_time || ''}"></td>
                <td>${classroomSelect(index, row.classroom_id || '', row.room_number || '')}</td>
                <td>
                    <div class="d-flex gap-1 justify-content-center">
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-row-remove duplicate-row" title="Duplicate row"><i class="bi bi-copy"></i></button>
                        <button type="button" class="btn btn-danger btn-sm btn-row-remove remove-row" title="Remove row"><i class="bi bi-x-lg"></i></button>
                    </div>
                </td>
            </tr>`;
        $('#schedule-rows').append(html);
        updateTeacherLoad($('#schedule-rows tr').last());
    }

    $('#add-row').on('click', () => addScheduleRow());
    $('#add-break').on('click', () => addScheduleRow({ is_break: 1, title: 'Break' }));
    $('#clear-rows').on('click', function() {
        if ($('#schedule-rows tr').length && confirm('Clear all timetable rows on this screen?')) {
            $('#schedule-rows').empty();
            hideScheduleAlert();
        }
    });

    $('#load-template').on('click', function() {
        const dayType = $('#template_day_type').val() || 'normal';
        const templates = periodTemplates.filter(slot => slot.day_type === dayType);

        if (!templates.length) {
            alert('No active period template found for this day type. Add it from Smart Timetable Setup first.');
            return;
        }

        if ($('#schedule-rows tr').length && !confirm('Replace current rows with the selected period template?')) {
            return;
        }

        $('#schedule-rows').empty();
        const room = $('#rule_room').val();
        const roomName = $('#rule_room option:selected').data('name') || '';

        templates.forEach(slot => {
            addScheduleRow({
                time_slot_id: slot.id,
                start_time: slot.start_time,
                end_time: slot.end_time,
                is_break: slot.is_break ? 1 : 0,
                title: slot.is_break ? slot.name : '',
                classroom_id: slot.is_break ? '' : room,
                room_number: slot.is_break ? '' : roomName
            });
        });
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        reindexRows();
    });

    $(document).on('click', '.duplicate-row', function() {
        const row = readRow($(this).closest('tr'));
        addScheduleRow(row);
        reindexRows();
    });

    $(document).on('change', '.break-toggle', function() {
        const $row = $(this).closest('tr');
        const isBreak = $(this).is(':checked');
        $row.toggleClass('break-row', isBreak);
        $row.find('.break-value').val(isBreak ? 1 : 0);
        $row.find('.subject-wrap,.teacher-wrap').toggle(!isBreak);
        $row.find('.break-title,.break-note').toggle(isBreak);
    });

    $(document).on('change', '.teacher-select', function() {
        updateTeacherLoad($(this).closest('tr'));
    });

    $(document).on('change', '.start-time,.end-time', function() {
        updateTeacherOptions($(this).closest('tr'));
    });

    $('#schedule-form').on('submit', async function(event) {
        event.preventDefault();
        hideScheduleAlert();
        clearRowErrors();

        const clientErrors = validateRowsBeforeSave();
        if (clientErrors.length) {
            showScheduleAlert(clientErrors, 'danger');
            return;
        }

        const button = $('#save-schedule');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving');

        try {
            const response = await fetch(this.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(this),
            });

            const data = await response.json().catch(() => ({}));
            if (response.status === 422) {
                const messages = Object.values(data.errors || {}).flat();
                showScheduleAlert(messages.length ? messages : [data.message || 'Please fix the highlighted timetable rows.'], 'danger');
                return;
            }

            if (!response.ok) {
                showScheduleAlert([data.message || 'Could not save timetable. Please try again.'], 'danger');
                return;
            }

            showScheduleAlert([data.message || 'Timetable saved.'], 'success');
            if (data.redirect) {
                window.history.replaceState({}, '', data.redirect);
            }
        } catch (error) {
            showScheduleAlert(['Could not reach the server (' + (error?.message || 'network error') + '). Check your connection and try again.'], 'danger');
        } finally {
            button.prop('disabled', false).html('<i class="bi bi-plus-circle-fill me-1"></i>Save');
        }
    });

    $('#apply-rule').on('click', function() {
        let current = $('#rule_start').val();
        const duration = parseInt($('#rule_duration').val() || '0', 10);
        const interval = parseInt($('#rule_interval').val() || '0', 10);
        const room = $('#rule_room').val();
        const roomName = $('#rule_room option:selected').data('name') || '';

        if (!current || duration <= 0) {
            alert('Set starting time and duration first.');
            return;
        }

        $('#schedule-rows tr').each(function() {
            const end = addMinutes(current, duration);
            $(this).find('.start-time').val(current);
            $(this).find('.end-time').val(end);
            if (room) {
                $(this).find('.classroom-select').val(room);
                $(this).find('.room-number').val(roomName);
            }
            current = addMinutes(end, interval);
        });
    });

    // ── Copy this day's schedule to other days ───────────────────────────────
    // confirmedCopyDays = the selection the admin has actually committed via the
    // popup. Opening/cancelling the popup never changes it; only Confirm does.
    let confirmedCopyDays = [];

    function setDayChecks(values) {
        $('.copy-day-check').each(function() {
            $(this).prop('checked', values.includes($(this).val()));
        });
    }

    function checkedDayValues() {
        return $('.copy-day-check:checked').map(function() { return this.value; }).get();
    }

    function applyConfirmedCopyDays() {
        setDayChecks(confirmedCopyDays);

        if (confirmedCopyDays.length) {
            const names = $('.copy-day-check:checked').map(function() {
                return $(this).closest('.tt-day-chip').find('span').text().trim();
            }).get();
            $('#copy_other_days_toggle').prop('checked', true);
            $('#copy-days-summary').text('→ also: ' + names.join(', '));
        } else {
            $('#copy_other_days_toggle').prop('checked', false);
            $('#copy-days-summary').text('');
        }
    }

    function openCopyDaysModal() {
        // Show the last confirmed selection; if none yet, pre-tick all as a convenience.
        setDayChecks(confirmedCopyDays.length ? confirmedCopyDays : $('.copy-day-check').map(function() { return this.value; }).get());
        $('#copy-days-modal').removeClass('d-none');
    }

    function closeCopyDaysModal() {
        $('#copy-days-modal').addClass('d-none');
    }

    function cancelCopyDays() {
        // Revert any unconfirmed ticks and close.
        applyConfirmedCopyDays();
        closeCopyDaysModal();
    }

    $('#copy_other_days_toggle').on('change', function() {
        if ($(this).is(':checked')) {
            openCopyDaysModal();
        } else {
            confirmedCopyDays = [];
            applyConfirmedCopyDays();
        }
    });

    $('#copy-days-all').on('click', () => $('.copy-day-check').prop('checked', true));
    $('#copy-days-none').on('click', () => $('.copy-day-check').prop('checked', false));

    $('#copy-days-confirm').on('click', function() {
        confirmedCopyDays = checkedDayValues();
        applyConfirmedCopyDays();
        closeCopyDaysModal();
    });

    $('#copy-days-cancel').on('click', cancelCopyDays);

    $('#copy-days-modal').on('click', function(event) {
        if (event.target === this) {
            cancelCopyDays();
        }
    });

    function reindexRows() {
        $('#schedule-rows tr').each(function(index) {
            $(this).attr('data-row-index', index);
            $(this).find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/timetable\[\d+]/, 'timetable[' + index + ']'));
                }
            });
        });
    }

    function readRow($row) {
        return {
            time_slot_id: $row.find('.time-slot-id').val(),
            is_break: Number($row.find('.break-value').val() || 0),
            subject_id: $row.find('.subject-select').val(),
            teacher_id: $row.find('.teacher-select').val(),
            title: $row.find('.break-title').val(),
            start_time: $row.find('.start-time').val(),
            end_time: $row.find('.end-time').val(),
            classroom_id: $row.find('.classroom-select').val(),
            room_number: $row.find('.room-number').val()
        };
    }

    function validateRowsBeforeSave() {
        const errors = [];
        $('#schedule-rows tr').each(function(index) {
            const $row = $(this);
            const row = readRow($row);
            const rowLabel = 'Row ' + (index + 1);
            const isBreak = Number(row.is_break || 0) === 1;

            if (!row.start_time || !row.end_time) {
                errors.push(rowLabel + ': start time and end time are required.');
                markRowError($row);
            } else if (row.start_time >= row.end_time) {
                errors.push(rowLabel + ': end time must be after start time.');
                markRowError($row);
            }

            if (isBreak) {
                if (!row.title) {
                    errors.push(rowLabel + ': break title is required.');
                    markRowError($row);
                }
            } else {
                if (!row.subject_id) {
                    errors.push(rowLabel + ': subject is required.');
                    markRowError($row);
                }
                if (!row.teacher_id) {
                    errors.push(rowLabel + ': teacher is required.');
                    markRowError($row);
                } else {
                    const teacher = teacherOptions.find(item => String(item.id) === String(row.teacher_id));
                    const availability = teacherAvailabilityStatus(teacher, row.start_time, row.end_time);
                    if (!availability.available) {
                        errors.push(rowLabel + ': ' + (teacher?.name || 'Selected teacher') + ' is not available. ' + availability.reason);
                        markRowError($row);
                    }
                }
            }
        });

        if (!$('#schedule-rows tr').length) {
            errors.push('Add at least one period before saving.');
        }

        return errors;
    }

    function markRowError($row) {
        $row.addClass('row-has-error');
    }

    function clearRowErrors() {
        $('#schedule-rows tr').removeClass('row-has-error');
    }

    function showScheduleAlert(messages, type = 'danger') {
        const box = $('#schedule-alert');
        box.removeClass('d-none tt-alert-danger tt-alert-success')
            .addClass(type === 'success' ? 'tt-alert-success' : 'tt-alert-danger')
            .html(messages.map(message => '<div>' + escapeHtml(message) + '</div>').join(''));
        document.getElementById('schedule-alert')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function hideScheduleAlert() {
        $('#schedule-alert').addClass('d-none').empty();
    }

    function updateTeacherLoad($row) {
        const teacherId = $row.find('.teacher-select').val();
        const teacher = teacherOptions.find(item => String(item.id) === String(teacherId));
        const target = $row.find('.teacher-load');

        if (!teacher || !target.length) {
            target.text('');
            return;
        }

        const targetText = teacher.target_minutes ? formatHours(teacher.target_minutes) + ' target' : 'No target set';
        const row = readRow($row);
        const availability = teacherAvailabilityStatus(teacher, row.start_time, row.end_time);
        target
            .toggleClass('text-danger', !availability.available)
            .toggleClass('text-success', availability.available)
            .text(availability.label + ' · ' + teacher.contract + ' · ' + formatHours(teacher.assigned_minutes) + ' assigned · ' + targetText + ' · ' + teacher.assigned_periods + ' periods');
    }

    function updateTeacherOptions($row) {
        const index = Number($row.attr('data-row-index') || 0);
        const selected = $row.find('.teacher-select').val();
        const row = readRow($row);
        $row.find('.teacher-wrap').html(teacherSelect(index, selected, row));
        updateTeacherLoad($row);
    }

    function teacherAvailabilityStatus(teacher, startTime, endTime) {
        if (!teacher) {
            return { available: false, label: 'Unknown availability', reason: 'Teacher could not be checked.' };
        }

        if (!teacher.has_contract) {
            return { available: true, label: 'No contract rule', reason: '' };
        }

        // No availability configured for this day = no restriction. We assume the
        // teacher is free rather than blocking the whole timetable from being saved.
        if (!teacher.availability_is_set) {
            return { available: true, label: 'Availability not set (assumed free)', reason: '' };
        }

        if (!teacher.availability_is_available) {
            return { available: false, label: 'Off day', reason: 'This teacher is marked unavailable on this day in Staff Availability. Change their availability or pick another teacher.' };
        }

        if (startTime && teacher.availability_start_time && startTime < teacher.availability_start_time) {
            return { available: false, label: 'Available after ' + teacher.availability_start_time, reason: 'Available after ' + teacher.availability_start_time + '.' };
        }

        if (endTime && teacher.availability_end_time && endTime > teacher.availability_end_time) {
            return { available: false, label: 'Available until ' + teacher.availability_end_time, reason: 'Available until ' + teacher.availability_end_time + '.' };
        }

        const windowText = teacher.availability_start_time || teacher.availability_end_time
            ? 'Available ' + (teacher.availability_start_time || 'start') + '-' + (teacher.availability_end_time || 'end')
            : 'Available';

        return { available: true, label: windowText, reason: '' };
    }

    function formatHours(minutes) {
        const value = Number(minutes || 0) / 60;
        return value.toFixed(value % 1 === 0 ? 0 : 1) + 'h';
    }

    function addMinutes(time, minutes) {
        const parts = time.split(':').map(Number);
        const date = new Date(2000, 0, 1, parts[0], parts[1] || 0);
        date.setMinutes(date.getMinutes() + minutes);
        return String(date.getHours()).padStart(2, '0') + ':' + String(date.getMinutes()).padStart(2, '0');
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/`/g, '&#096;');
    }

    if (existingRows.length) {
        existingRows.forEach(row => addScheduleRow(row));
    } else if (subjectOptions.length && '{{ request('class_id') }}' && '{{ request('week_id') }}') {
        addScheduleRow();
    }
</script>
