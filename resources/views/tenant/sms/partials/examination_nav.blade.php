{{--
    The Examination menu — rendered identically in the admin sidebar and the
    staff one, from this single file. The two sidebars used to keep
    hand-maintained copies and drifted twice.

    Grouped like Exam Master, and every sub-item is a REAL standalone screen.
    Nothing here links to a per-assessment action (verify, publish, marksheet):
    those need an assessment chosen first, and a nav item that leads to "which
    one?" is worse than no nav item.

    CAS is NAMED in the groups whose job it does — CAS / Evaluation entry and
    Remedial worklist under Marks, the CDC annexes under Reports, curriculum and
    format under Setup. Absorbing it silently made a working feature unfindable;
    naming it is the fix.

    AdminLTE toggles a treeview on its parent link, so a parent with children is
    href="#". Giving it a real destination navigates away instead of opening,
    and the children look missing.
--}}
@php
    $v2A   = request()->is('admin/assessment*');
    $v2Seg = request()->segment(3);

    // Which group a URL belongs to. Per-assessment screens (/assessment/12/entry,
    // /12/ledger, /12/report-card…) still light up the group whose work they are.
    $v2Key = match (true) {
        $v2Seg === 'dashboard'                      => 'dashboard',
        $v2Seg === 'marks'                          => 'marks',
        in_array($v2Seg, ['corrections', 'positions', 'results', 'quality']) => 'marks',
        $v2Seg === 'schedule'                       => 'schedule',
        // CAS is its own destination now, not something scattered across
        // Marks, Reports and Setup. Every /evaluation/* screen lights up the
        // one group that owns it.
        $v2Seg === 'evaluation'                     => 'cas',
        in_array($v2Seg, ['reports', 'transcript', 'grade-sheet']) => 'reports',
        in_array($v2Seg, ['analytics', 'ledger'])   => 'analytics',
        str_starts_with((string) $v2Seg, 'setup')   => 'setup',
        default                                     => 'index',
    };

    // CAS lives under admin/cas/* only as redirects now, but a redirect lands
    // on the new URL, so the group still opens correctly.
    $canConfigure = auth()->user()?->can('manage-assessment-configuration') ?? false;
    $hasAiInsight = tenant()?->hasFeature('ai_exam_insight') ?? false;

    // [key, icon, label, route|null, children[]]
    // children: [route name, label, url pattern that marks it active]
    $v2Items = [
        ['dashboard', 'bi-speedometer2', 'Dashboard', 'admin.assessment.dashboard', []],

        ['index', 'bi-clipboard2-check', 'Assessments', null, [
            ['admin.assessment.index',  'All assessments', 'admin/assessment'],
            ['admin.assessment.create', 'Create new',      'admin/assessment/create'],
        ]],

        ['schedule', 'bi-calendar-week', 'Schedule', 'admin.assessment.schedule.hub', []],

        // Marks & Results grouped like CAS is: everything you do WITH marks,
        // in one place, rather than four siblings scattered down the menu.
        // "What is waiting on me?" and "who came first?" are both questions you
        // ask without an assessment in mind, so they are destinations.
        ['marks', 'bi-pencil-square', 'Marks & Results', null, [
            ['admin.assessment.marks',       'Marks entry',        'admin/assessment/marks'],
            ['admin.assessment.results',     'Result approval',    'admin/assessment/results'],
            ['admin.assessment.positions',   'Positions',          'admin/assessment/positions'],
            ['admin.assessment.quality',     'Marks check',        'admin/assessment/quality'],
            ['admin.assessment.corrections', 'Correction requests','admin/assessment/corrections'],
        ]],

        // CAS is a parallel way of assessing a child, not a corner of the marks
        // screen: continuous ratings against learning indicators, its own
        // curriculum, its own government report formats. Splitting it across
        // Marks, Reports and Setup made a working feature unfindable — it lives
        // in one place now, whole.
        ['cas', 'bi-clipboard-heart', 'CAS / Evaluation', null, [
            ['admin.cas.assess',            'Evaluation entry',          'admin/assessment/evaluation/assess'],
            ['admin.cas.remedial',          'Remedial worklist',         'admin/assessment/evaluation/remedial'],
            ['admin.cas.report.unit-sheet', 'Unit records (Annex 3)',    'admin/assessment/evaluation/report/unit-sheet'],
            ['admin.cas.report.progress',   'Progress reports (Annex 4)','admin/assessment/evaluation/report/progress'],
            ['admin.cas.curriculum',        'Curriculum & indicators',   'admin/assessment/evaluation/curriculum'],
            ['admin.cas.settings',          'CAS rules (CDC / own)',     'admin/assessment/evaluation/settings'],
        ]],



        ['reports', 'bi-file-earmark-text', 'Reports', null, [
            ['admin.assessment.reports',     'Marksheets & transcripts', 'admin/assessment/reports'],
            // A GRADES document, not a marks one — the SEE format a school
            // issues alongside the marksheet, to different people.
            ['admin.assessment.grade-sheet', 'Grade sheet (SEE)',        'admin/assessment/grade-sheet'],
        ]],
    ];

    $analytics = [
        ['admin.assessment.analytics',        'Ledgers',    'admin/assessment/analytics'],
        ['admin.assessment.ledger.comparative','Comparative','admin/assessment/ledger/comparative'],
    ];
    if ($hasAiInsight) {
        $analytics[] = ['admin.examination.ai-insight', 'AI Exam Insight', 'admin/examination/ai-insight'];
    }
    $v2Items[] = ['analytics', 'bi-graph-up-arrow', 'Analytics', null, $analytics];

    // Setup changes school-wide academic policy, so it sits last and is
    // admin-gated by the same gate its controller enforces — children included,
    // because hiding the parent while leaking the children would be theatre.
    if ($canConfigure) {
        // CAS setup deliberately NOT here — it lives with the rest of CAS.
        $v2Items[] = ['setup', 'bi-sliders', 'Setup', null, [
            ['admin.assessment.setup',     'Result rules & presets', 'admin/assessment/setup'],
            ['admin.assessment.types',     'Assessment types',       'admin/assessment/setup/types'],
            ['admin.assessment.grading',   'Grading systems',        'admin/assessment/setup/grading-system'],
            ['admin.assessment.templates', 'Report card designs',    'admin/assessment/setup/report-templates'],
        ]];
    }
@endphp

<ul class="nav nav-treeview">
    @foreach ($v2Items as [$k, $icon, $label, $route, $children])
        @php $isHere = $v2A && $v2Key === $k; @endphp

        @if ($children === [])
            <li class="nav-item">
                <a href="{{ route($route) }}" class="nav-link {{ $isHere ? 'active' : '' }}">
                    <i class="nav-icon bi {{ $icon }}"></i><p>{{ $label }}</p>
                </a>
            </li>
        @else
            <li class="nav-item {{ $isHere ? 'menu-open' : '' }}">
                {{-- href="#": AdminLTE toggles the treeview on this link. A real
                     destination here navigates away instead of expanding, and
                     the children then look as if they were never added. --}}
                <a href="#" class="nav-link {{ $isHere ? 'active' : '' }}">
                    <i class="nav-icon bi {{ $icon }}"></i>
                    <p>{{ $label }} <i class="nav-arrow bi bi-chevron-right"></i></p>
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
