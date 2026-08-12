{{--
    The Examination menu — rendered identically in the admin sidebar and the
    staff one.

    It lives in one file because the two sidebars carry near-identical copies of
    this list, and keeping them in step by hand has already failed twice: an
    item was added to admin only, and later a whole section was removed from one
    and not the other. One source, both callers.

    Structure: eight flat items, ordered by how often they are used — daily
    work at the top, yearly setup last.

    CAS is NOT in here. It keeps its own section in Exam Master, where schools
    already know to look. Folding it in was an architectural preference of mine
    that cost three rounds of breakage and made a working feature hard to find;
    the engine still treats CAS as an assessment type internally, which is what
    actually matters, and the navigation now matches what people expect.
--}}
@php
    $v2A   = request()->is('admin/assessment*');
    $v2Seg = request()->segment(3);

    // Which top-level item a URL belongs to. Every per-assessment screen
    // (/assessment/12/entry, /12/ledger, /12/report-card…) still lights up the
    // item its work belongs to, so this maps the path rather than each item's
    // own URL.
    $v2Key = match (true) {
        $v2Seg === 'dashboard'                      => 'dashboard',
        $v2Seg === 'marks'                          => 'marks',
        $v2Seg === 'schedule'                       => 'schedule',
        // CAS/Evaluation screens live under assessment/evaluation/* and belong
        // to the item whose job they do.
        $v2Seg === 'evaluation'                     => match (request()->segment(4)) {
            'curriculum', 'settings'                => 'setup',
            'report'                                => 'reports',
            default                                 => 'marks',
        },
        $v2Seg === 'results'                        => 'results',
        in_array($v2Seg, ['reports', 'transcript']) => 'reports',
        in_array($v2Seg, ['analytics', 'ledger'])   => 'analytics',
        str_starts_with((string) $v2Seg, 'setup')   => 'setup',
        // No third segment, /create, or a numeric id — all "an assessment".
        default                                     => 'index',
    };

    $canConfigure = auth()->user()?->can('manage-assessment-configuration') ?? false;

    // [key, route, icon, label, children]
    // children: [route name, label, url pattern that marks it active]
    $v2Items = [
        ['dashboard', 'admin.assessment.dashboard',  'bi-speedometer2',      'Dashboard',          []],
        ['index',     'admin.assessment.index',      'bi-clipboard2-check',  'Assessments',        []],
        ['marks',     'admin.assessment.marks',      'bi-pencil-fill',       'Marks & Evaluation', []],
        ['schedule',  'admin.assessment.schedule.hub','bi-calendar-week',    'Schedule',           []],
        ['results',   'admin.assessment.results',    'bi-patch-check-fill',  'Results',            []],
        ['reports',   'admin.assessment.reports',    'bi-file-earmark-text', 'Reports',            []],
        ['analytics', 'admin.assessment.analytics',  'bi-graph-up-arrow',    'Analytics',          []],
    ];

    // Setup changes school-wide academic policy, so it sits last and is
    // admin-gated by the same gate its controller enforces.
    if ($canConfigure) {
        // Grading systems, report card designs, curriculum and CAS format are
        // all reachable from the Setup page itself, which lists them with
        // context. They do not need to be nav items too.
        $v2Items[] = ['setup', 'admin.assessment.setup', 'bi-sliders', 'Setup', []];
    }
@endphp

<ul class="nav nav-treeview">
    @foreach ($v2Items as [$k, $r, $i, $l, $children])
        @php $isHere = $v2A && $v2Key === $k; @endphp

        @if ($children === [])
            <li class="nav-item">
                <a href="{{ route($r) }}" class="nav-link {{ $isHere ? 'active' : '' }}">
                    <i class="nav-icon bi {{ $i }}"></i><p>{{ $l }}</p>
                </a>
            </li>
        @else
            <li class="nav-item {{ $isHere ? 'menu-open' : '' }}">
                {{-- href="#", not the hub's URL: AdminLTE's treeview toggles on
                     the parent link, so giving it a real destination navigates
                     away instead of opening the sub-menu — the children then
                     look missing. Every other expandable section in this
                     sidebar is written the same way. The hub itself is the
                     first child, so it is still one click. --}}
                <a href="#" class="nav-link {{ $isHere ? 'active' : '' }}">
                    <i class="nav-icon bi {{ $i }}"></i>
                    <p>{{ $l }} <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    @foreach ($children as [$childRoute, $childLabel, $childPath])
                        <li class="nav-item">
                            <a href="{{ route($childRoute) }}"
                               class="nav-link {{ request()->is($childPath) ? 'active' : '' }}">
                                <i class="nav-icon bi bi-dot"></i><p>{{ $childLabel }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </li>
        @endif
    @endforeach
</ul>
