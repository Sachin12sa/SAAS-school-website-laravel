@if($tasks->isNotEmpty())
    <table class="section-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Subject</th>
                <th>Given</th>
                <th>Due</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tasks as $task)
                <tr>
                    <td>{{ $dash($task->title ?: \Illuminate\Support\Str::limit(strip_tags($task->description), 48)) }}</td>
                    <td>{{ $dash($task->subject?->name) }}</td>
                    <td>{{ $dash(optional($task->homework_date)->format('Y-m-d')) }}</td>
                    <td>{{ $dash(optional($task->submission_date)->format('Y-m-d')) }}</td>
                    <td>
                        @if(in_array($task->id, $submittedTaskIds, true))
                            <span class="badge text-bg-success">Submitted</span>
                        @elseif($task->submission_date && $task->submission_date->isPast())
                            <span class="badge text-bg-danger">Due</span>
                        @else
                            <span class="badge text-bg-warning">Pending</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <div class="empty-state">{{ $empty }}</div>
@endif
