@props(['subjectOptions', 'teachers', 'slotData'])

<script>
    const subjectOptions = @json($subjectOptions->map(fn($subject) => ['id' => $subject->subject_id, 'name' => $subject->subject_name])->values());
    const teacherOptions = @json($teachers->map(fn($teacher) => ['id' => $teacher->id, 'name' => trim($teacher->name . ' ' . $teacher->last_name)])->values());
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

    function teacherSelect(index, selected) {
        let html = '<select name="timetable[' + index + '][teacher_id]" class="form-select teacher-select"><option value="">Select teacher</option>';
        teacherOptions.forEach(teacher => {
            html += '<option value="' + teacher.id + '"' + (String(selected || '') === String(teacher.id) ? ' selected' : '') + '>' + escapeHtml(teacher.name) + '</option>';
        });
        return html + '</select>';
    }

    function addScheduleRow(row = {}) {
        const index = $('#schedule-rows tr').length;
        const isBreak = Number(row.is_break || 0) === 1;
        const trClass = isBreak ? 'break-row' : '';
        const html = `
            <tr class="${trClass}">
                <td class="text-center">
                    <input type="hidden" name="timetable[${index}][is_break]" class="break-value" value="${isBreak ? 1 : 0}">
                    <input type="checkbox" class="form-check-input break-toggle" ${isBreak ? 'checked' : ''}>
                </td>
                <td>
                    <div class="subject-wrap" style="${isBreak ? 'display:none;' : ''}">${subjectSelect(index, row.subject_id || '')}</div>
                    <input type="text" name="timetable[${index}][title]" class="form-control break-title" value="${escapeAttr(row.title || 'Break')}" placeholder="Break title" style="${isBreak ? '' : 'display:none;'}">
                </td>
                <td>
                    <div class="teacher-wrap" style="${isBreak ? 'display:none;' : ''}">${teacherSelect(index, row.teacher_id || '')}</div>
                    <span class="badge bg-warning text-dark break-note" style="${isBreak ? '' : 'display:none;'}">No teacher needed</span>
                </td>
                <td><input type="time" name="timetable[${index}][start_time]" class="form-control start-time" value="${row.start_time || ''}"></td>
                <td><input type="time" name="timetable[${index}][end_time]" class="form-control end-time" value="${row.end_time || ''}"></td>
                <td><input type="text" name="timetable[${index}][room_number]" class="form-control room-number" value="${escapeAttr(row.room_number || '')}" placeholder="Room / Ground"></td>
                <td><button type="button" class="btn btn-danger btn-sm btn-row-remove remove-row"><i class="bi bi-x-lg"></i></button></td>
            </tr>`;
        $('#schedule-rows').append(html);
    }

    $('#add-row').on('click', () => addScheduleRow());
    $('#add-break').on('click', () => addScheduleRow({ is_break: 1, title: 'Break' }));

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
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

    $('#apply-rule').on('click', function() {
        let current = $('#rule_start').val();
        const duration = parseInt($('#rule_duration').val() || '0', 10);
        const interval = parseInt($('#rule_interval').val() || '0', 10);
        const room = $('#rule_room').val();

        if (!current || duration <= 0) {
            alert('Set starting time and duration first.');
            return;
        }

        $('#schedule-rows tr').each(function() {
            const end = addMinutes(current, duration);
            $(this).find('.start-time').val(current);
            $(this).find('.end-time').val(end);
            if (room) $(this).find('.room-number').val(room);
            current = addMinutes(end, interval);
        });
    });

    function reindexRows() {
        $('#schedule-rows tr').each(function(index) {
            $(this).find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/timetable\[\d+]/, 'timetable[' + index + ']'));
                }
            });
        });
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
