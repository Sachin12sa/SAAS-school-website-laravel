@extends('emails.layouts.base', [
    'headerTitle' => $status === 'active' ? 'Account Reactivated' : 'Account Suspended',
    'headerSubtitle' => $status === 'active' ? 'Welcome back!' : 'Action may be required',
    'accentFrom' => $status === 'active' ? '#0C447C' : '#7c2d12',
    'accentTo' => $status === 'active' ? '#185FA5' : '#b91c1c',
])

@section('content')
    <p class="greeting">Hello {{ $tenant->name }},</p>

    @if($status === 'active')
        <p class="lead">
            Good news — your school's account on Shikshara has been <strong>reactivated</strong>.
            You and your staff can log in and continue using the platform as normal.
        </p>
    @else
        <p class="lead">
            Your school's account on Shikshara has been <strong>suspended</strong>.
            Access to the admin panel and portals is temporarily unavailable for staff, students, and parents.
        </p>
    @endif

    @if($reason)
    <div class="notice {{ $status === 'active' ? 'notice-info' : 'notice-warning' }}">
        <strong>Note:</strong> {{ $reason }}
    </div>
    @endif

    @if($status === 'active')
    <div style="text-align:center;">
        <a href="{{ $tenant->primaryUrl() }}" class="btn">Go to Dashboard →</a>
    </div>
    @else
    <p class="lead">
        If you believe this is a mistake or would like to resolve any outstanding issues, please reply to
        this email or contact our support team.
    </p>
    @endif
@endsection
