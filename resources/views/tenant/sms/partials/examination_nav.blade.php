{{--
    The Examination menu — rendered identically in the admin sidebar and the
    staff one.

    It lives in one file because the two sidebars carry near-identical copies of
    this list, and keeping them in step by hand has already failed twice: an
    item was added to admin only, and later a whole section was removed from one
    and not the other. One source, both callers.

    Structure: eight items, ordered by how often they are used — daily work at
    the top, yearly setup last. Three of them expand, because they own screens a
    school needs to reach directly:

      Marks & Evaluation   marks grid · CAS entry · remedial worklist
      Reports              marksheets · CDC Annex 3 · CDC Annex 4
      Setup                rules · grading · report cards · curriculum · CAS format

    Expanding those is not a breach of the rule that a new assessment TYPE must
    never add a nav item. It adds none: CAS gained no top-level entry. What it
    fixes is the opposite failure — absorbing CAS so thoroughly that nobody
    could find it. A feature that exists but cannot be found is not shipped.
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
        ['marks',     'admin.assessment.marks',      'bi-pencil-fill',       'Marks & Evaluation', [
            ['admin.assessment.marks', 'Marks entry',            'admin/assessment/marks'],
            ['admin.cas.assess',       'CAS / Evaluation entry', 'admin/assessment/evaluation/assess'],
            ['admin.cas.remedial',     'Remedial worklist',      'admin/assessment/evaluation/remedial'],
        ]],
        ['schedule',  'admin.assessment.schedule.hub','bi-calendar-week',    'Schedule',           []],
        ['results',   'admin.assessment.results',    'bi-patch-check-fill',  'Results',            []],
        ['reports',   'admin.assessment.reports',    'bi-file-earmark-text', 'Reports',            [
            ['admin.assessment.reports',    'Marksheets & transcripts', 'admin/assessment/reports'],
            ['admin.cas.report.unit-sheet', 'Unit records (Annex 3)',   'admin/assessment/evaluation/report/unit-sheet'],
            ['admin.cas.report.progress',   'Progress reports (Annex 4)','admin/assessment/evaluation/report/progress'],
        ]],
        ['analytics', 'admin.assessment.analytics',  'bi-graph-up-arrow',    'Analytics',          []],
    ];

    // Setup changes school-wide academic policy, so it sits last and is
    // admin-gated by the same gate its controller enforces.
    if ($canConfigure) {
        $v2Items[] = ['setup', 'admin.assessment.setup', 'bi-sliders', 'Setup', [
            ['admin.assessment.setup',      'Result rules & presets', 'admin/assessment/setup'],
            ['admin.assessment.grading',    'Grading systems',        'admin/assessment/setup/grading-system'],
            ['admin.assessment.templates',  'Report card designs',    'admin/assessment/setup/report-templates'],
            ['admin.cas.curriculum',        'Evaluation curriculum',  'admin/assessment/evaluation/curriculum'],
            ['admin.cas.settings',          'CAS format',             'admin/assessment/evaluation/settings'],
        ]];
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
