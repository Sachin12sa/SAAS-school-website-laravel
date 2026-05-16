@php
    $workspaceKey = $workspaceKey ?? 'school';
@endphp

@if ($workspaceKey === 'inventory')
    <li class="nav-header">Inventory</li>
    @foreach ([['admin.inventory.dashboard', 'bi-speedometer2', 'Dashboard'], ['admin.inventory.products', 'bi-box-seam', 'Products'], ['admin.inventory.categories', 'bi-tags-fill', 'Categories'], ['admin.inventory.stores', 'bi-shop', 'Stores'], ['admin.inventory.suppliers', 'bi-truck', 'Suppliers'], ['admin.inventory.units', 'bi-rulers', 'Units'], ['admin.inventory.purchases', 'bi-cart-plus', 'Purchases'], ['admin.inventory.sales', 'bi-receipt', 'Sales'], ['admin.inventory.issues', 'bi-box-arrow-up-right', 'Issue']] as [$routeName, $icon, $label])
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@elseif ($workspaceKey === 'reception')
    <li class="nav-header">Reception</li>
    @foreach ([['admin.reception.dashboard', 'bi-speedometer2', 'Dashboard'], ['admin.reception.enquiries', 'bi-person-lines-fill', 'Admission Enquiry'], ['admin.reception.postal', 'bi-envelope-paper', 'Postal Record'], ['admin.reception.calls', 'bi-telephone-inbound', 'Call Log'], ['admin.reception.visitors', 'bi-person-walking', 'Visitor Log'], ['admin.reception.complaints', 'bi-chat-left-text', 'Complaint'], ['admin.reception.config', 'bi-sliders', 'Config Reception']] as [$routeName, $icon, $label])
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@elseif ($workspaceKey === 'finance')
    <li class="nav-header">Finance</li>
    @php $feeActive = request()->is(['admin/fee*', 'admin/fee_type*', 'admin/fee_group*']); @endphp
    <li class="nav-item {{ $feeActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $feeActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-cash-coin"></i>
            <p>Fee Management <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            @foreach ([['admin.fee_type.list', 'bi-tags-fill', 'Fee Types'], ['admin.fee_group.list', 'bi-collection-fill', 'Fee Groups'], ['admin.fee_group.allocate', 'bi-people-fill', 'Fees Allocation'], ['admin.fee.list', 'bi-receipt-cutoff', 'Student Fees'], ['admin.fee.add', 'bi-plus-circle-fill', 'Assign Fee'], ['admin.fee.report', 'bi-bar-chart-line-fill', 'Payment Report']] as [$routeName, $icon, $label])
                <li class="nav-item">
                    <a href="{{ route($routeName) }}"
                        class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                        <i class="nav-icon bi {{ $icon }}"></i>
                        <p>{{ $label }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>

    @php $officeActive = request()->is('admin/office-accounting*'); @endphp
    <li class="nav-item {{ $officeActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $officeActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-wallet2"></i>
            <p>Office Accounting <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            @foreach ([['admin.office-accounting.accounts', 'bi-bank', 'Accounts'], ['admin.office-accounting.deposits', 'bi-arrow-down-circle', 'Deposits'], ['admin.office-accounting.expenses', 'bi-arrow-up-circle', 'Expenses'], ['admin.office-accounting.transactions', 'bi-list-ol', 'Transactions'], ['admin.office-accounting.voucher-heads', 'bi-tags-fill', 'Voucher Heads']] as [$routeName, $icon, $label])
                <li class="nav-item">
                    <a href="{{ route($routeName) }}"
                        class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                        <i class="nav-icon bi {{ $icon }}"></i>
                        <p>{{ $label }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>

    @php $payrollActive = request()->is('admin/payroll*') || request()->is('admin/staff-payslips*'); @endphp
    <li class="nav-item {{ $payrollActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $payrollActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-receipt-cutoff"></i>
            <p>Payroll <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            @foreach ([['admin.payroll.templates', 'bi-diagram-3-fill', 'Salary Template'], ['admin.payroll.assignments', 'bi-person-lines-fill', 'Salary Assign'], ['admin.payroll.payments', 'bi-cash-stack', 'Salary Payment'], ['admin.staff-payslips.index', 'bi-receipt-cutoff', 'Payslips'], ['admin.payroll.advances', 'bi-cash-coin', 'Advance Salary'], ['admin.payroll.leaves', 'bi-calendar2-check', 'Leave Applications']] as [$routeName, $icon, $label])
                <li class="nav-item">
                    <a href="{{ route($routeName) }}"
                        class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                        <i class="nav-icon bi {{ $icon }}"></i>
                        <p>{{ $label }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </li>

    <li class="nav-item">
        <a href="{{ route('admin.finance-report.index') }}"
            class="nav-link {{ request()->routeIs('admin.finance-report.*') || request()->is('admin/office-accounting/advanced-report*') ? 'active' : '' }}">
            <i class="nav-icon bi bi-graph-up-arrow"></i>
            <p>Advanced Report</p>
        </a>
    </li>

    <li class="nav-header">Other Collections</li>
    <li class="nav-item">
        <a href="{{ route('admin.hostel.finance') }}"
            class="nav-link {{ request()->routeIs('admin.hostel.finance') ? 'active' : '' }}">
            <i class="nav-icon bi bi-building-fill"></i>
            <p>Hostel Finance</p>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('admin.transport.finance') }}"
            class="nav-link {{ request()->routeIs('admin.transport.finance') ? 'active' : '' }}">
            <i class="nav-icon bi bi-bus-front-fill"></i>
            <p>Transport Finance</p>
        </a>
    </li>
    <li class="nav-item">
        <a href="{{ route('admin.library.fine.list') }}"
            class="nav-link {{ request()->routeIs('admin.library.fine.*') ? 'active' : '' }}">
            <i class="nav-icon bi bi-book-fill"></i>
            <p>Library Fines</p>
        </a>
    </li>
@elseif ($workspaceKey === 'website')
    {{-- View Website button — gated by website plan feature --}}
    @php
        $canViewSite = false;
        try { $canViewSite = tenant()?->hasFeature('website'); } catch (\Throwable $e) {}
    @endphp
    <li style="padding:10px 12px 4px;">
        @if($canViewSite)
            <a href="{{ route('tenant.home') }}" target="_blank"
               style="display:flex;align-items:center;gap:7px;padding:8px 12px;border-radius:8px;
                      background:linear-gradient(135deg,rgba(56,189,248,.18),rgba(99,102,241,.18));
                      border:1px solid rgba(56,189,248,.35);color:#38bdf8;font-size:12px;
                      font-weight:600;text-decoration:none;transition:background .15s,border-color .15s;"
               onmouseover="this.style.background='linear-gradient(135deg,rgba(56,189,248,.28),rgba(99,102,241,.28))';this.style.borderColor='rgba(56,189,248,.6)'"
               onmouseout="this.style.background='linear-gradient(135deg,rgba(56,189,248,.18),rgba(99,102,241,.18))';this.style.borderColor='rgba(56,189,248,.35)'">
                <i class="bi bi-globe2" style="font-size:13px;"></i>
                View Website
                <i class="bi bi-box-arrow-up-right" style="font-size:10px;margin-left:auto;opacity:.7;"></i>
            </a>
        @else
            <span title="Upgrade your plan to access the public website"
               style="display:flex;align-items:center;gap:7px;padding:8px 12px;border-radius:8px;
                      background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);
                      color:rgba(255,255,255,.3);font-size:12px;font-weight:600;cursor:not-allowed;">
                <i class="bi bi-globe2" style="font-size:13px;"></i>
                View Website
                <i class="bi bi-lock-fill" style="font-size:10px;margin-left:auto;"></i>
            </span>
        @endif
    </li>
    <li class="nav-header" style="margin-top:6px;">Website Page</li>
    @foreach ([['admin.frontend.dashboard', 'bi-speedometer2', 'Dashboard'], ['admin.frontend.homepage-blocks.index', 'bi-layout-wtf', 'Homepage Blocks'], ['admin.frontend.heroes.index', 'bi-badge-hd-fill', 'Page Heroes'], ['admin.frontend.menus.index', 'bi-list-ul', 'Navigation Menus'], ['admin.frontend.manage-page.index', 'bi-file-earmark-text-fill', 'Pages'], ['admin.frontend.news.index', 'bi-newspaper', 'News & Updates'], ['admin.frontend.events.index', 'bi-calendar-event', 'Events'], ['admin.frontend.galleries.index', 'bi-grid-3x3-gap-fill', 'Gallery'], ['admin.frontend.testimonials.index', 'bi-chat-quote-fill', 'Testimonials'], ['admin.frontend.faqs.index', 'bi-question-circle-fill', 'FAQs'], ['admin.frontend.page-section.index', 'bi-layout-split', 'Page Builder', 'about']] as $item)
        @php [$routeName, $icon, $label, $param] = [$item[0], $item[1], $item[2], $item[3] ?? null]; @endphp
        <li class="nav-item">
            <a href="{{ $param ? route($routeName, $param) : route($routeName) }}"
                class="nav-link {{ request()->routeIs(str_replace('.index', '.*', $routeName)) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
    <li class="nav-header">System</li>
    @foreach ([['admin.frontend.setting.index', 'bi-gear-fill', 'Site Settings'], ['admin.frontend.gallery-categories.index', 'bi-folder2-open', 'Gallery Categories']] as $item)
        @php [$routeName, $icon, $label] = $item; @endphp
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs(str_replace('.index', '.*', $routeName)) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@elseif ($workspaceKey === 'health')
    <li class="nav-header">Health</li>
    @foreach ([
        ['admin.health.dashboard',    'bi-speedometer2',         'Dashboard'],
        ['admin.health.clinic',       'bi-clipboard2-pulse',     'Clinic / Sick Bay'],
        ['admin.health.students',     'bi-person-lines-fill',    'Student Health'],
        ['admin.health.staff',        'bi-person-badge',         'Staff Health'],
        ['admin.health.vaccinations', 'bi-shield-plus',          'Vaccinations'],
    ] as [$routeName, $icon, $label])
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs($routeName) || request()->routeIs($routeName . '.*') ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@elseif ($workspaceKey === 'hostel')
    <li class="nav-header">Hostel Management</li>
    @foreach ([
        ['admin.hostel.dashboard',    'bi-speedometer2',              'Dashboard'],
        ['admin.hostel.hostels',      'bi-building',                  'Hostels'],
        ['admin.hostel.rooms',        'bi-door-open-fill',            'Rooms'],
        ['admin.hostel.allotments',   'bi-person-fill-check',         'Allotments'],
        ['admin.hostel.attendance-page',   'bi-calendar-check-fill',       'Attendance'],
        ['admin.hostel.gate-passes-page',  'bi-pass-fill',                 'Gate Passes'],
        ['admin.hostel.violations-page',   'bi-exclamation-triangle-fill', 'Violations'],
        ['admin.hostel.rules-page',        'bi-journal-text',              'Rules'],
    ] as [$routeName, $icon, $label])
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@elseif ($workspaceKey === 'transport')
    <li class="nav-header">Transport Management</li>
    @foreach ([
        ['admin.transport.dashboard',        'bi-speedometer2',      'Dashboard'],
        ['admin.transport.buses',            'bi-bus-front-fill',    'Buses'],
        ['admin.transport.routes',           'bi-signpost-2-fill',   'Routes & Stops'],
        ['admin.transport.allotments',       'bi-people-fill',       'Student Allotments'],
        ['admin.transport.attendance',       'bi-calendar-check',    'Attendance'],
        ['admin.transport.maintenance',      'bi-tools',             'Maintenance Log'],
        ['admin.transport.attendance.report','bi-graph-up',          'Attendance Report'],
        ['admin.transport.finance',          'bi-cash-stack',        'Finance'],
    ] as [$routeName, $icon, $label])
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@elseif ($workspaceKey === 'live_class')
    <li class="nav-header">Live Class Rooms</li>
    @foreach ([['admin.live-classes.index', 'bi-list-ul', 'Live Class List'], ['admin.live-classes.create', 'bi-plus-square', 'Add Live Class'], ['admin.live-classes.settings.edit', 'bi-shield-lock', 'Providers']] as [$routeName, $icon, $label])
        <li class="nav-item">
            <a href="{{ route($routeName) }}"
                class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}">
                <i class="nav-icon bi {{ $icon }}"></i>
                <p>{{ $label }}</p>
            </a>
        </li>
    @endforeach
@endif

<li class="nav-header">Workspace</li>
<li class="nav-item">
    <a href="{{ route('admin.dashboard') }}" class="nav-link">
        <i class="nav-icon bi bi-arrow-left-circle"></i>
        <p>Back to SMS</p>
    </a>
</li>
