@php
    $workspaceKey = $workspaceKey ?? 'school';
@endphp

@if ($workspaceKey === 'inventory')
    <li class="nav-header">Inventory</li>
    @foreach ([['admin.inventory.dashboard', 'bi-speedometer2', 'Dashboard'], ['admin.inventory.products', 'bi-box-seam', 'Products'], ['admin.inventory.categories', 'bi-tags-fill', 'Categories'], ['admin.inventory.stores', 'bi-shop', 'Stores'], ['admin.inventory.suppliers', 'bi-truck', 'Suppliers'], ['admin.inventory.units', 'bi-rulers', 'Units'], ['admin.inventory.purchases', 'bi-cart-plus', 'Procurement'], ['admin.inventory.sales', 'bi-receipt', 'Sales'], ['admin.inventory.issues', 'bi-box-arrow-up-right', 'Issue']] as [$routeName, $icon, $label])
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
    @php
        $financeApprovalPending = \App\Models\FinanceApprovalRequest::pending()->count();

        // ── Active-state detectors (grouped for dropdown logic) ──────────────
        $billingActive     = request()->is(['admin/finance/invoices*','admin/finance/payments*','admin/finance/opening-balances*']);
        $adjustActive      = request()->is(['admin/finance/advance-deposits*','admin/finance/credit-notes*','admin/finance/debit-notes*','admin/finance/bad-debt*']);
        $feeStructActive   = request()->is(['admin/finance/fee-types*','admin/finance/fee-structure*','admin/finance/discounts*','admin/finance/bulk-edit*']);
        $collectionsActive = request()->is(['admin/fee/other*','admin/hostel/finance*','admin/transport/finance*','admin/fee/recurring*']);
        $setupActive       = request()->is(['admin/finance/setup*','admin/finance/chart-of-accounts*','admin/finance/fiscal-years*','admin/finance/payment-periods*','admin/finance/payment-methods*','admin/finance/bank-profiles*','admin/finance/config*','admin/finance/templates*']);
        $feeManagementActive = $billingActive || $adjustActive || $feeStructActive || $collectionsActive || $setupActive;
        $payrollActive     = request()->is(['admin/payroll*','admin/staff-payslips*','admin/staff/loans*','admin/staff/contracts*']);
        $officeActive      = request()->is('admin/office-accounting*');
        $reportsActive     = request()->is(['admin/fee/report*','admin/finance-report*']);
    @endphp

    {{-- ── FINANCE ─────────────────────────────────────────── --}}
    <li class="nav-header">Finance</li>

    <li class="nav-item">
        <a href="{{ route('admin.finance.dashboard') }}"
            class="nav-link {{ request()->routeIs('admin.finance.dashboard') ? 'active' : '' }}">
            <i class="nav-icon bi bi-speedometer2"></i>
            <p>Dashboard</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('admin.finance.approvals.index') }}"
            class="nav-link {{ request()->routeIs('admin.finance.approvals.*') ? 'active' : '' }}">
            <i class="nav-icon bi bi-shield-check"></i>
            <p>
                Approval Center
                @if($financeApprovalPending > 0)
                    <span class="badge bg-warning text-dark ms-auto" style="font-size:.65rem">{{ $financeApprovalPending }}</span>
                @endif
            </p>
        </a>
    </li>

    {{-- ══════════════════════════════════════════════════════
         FEE MANAGEMENT  ── single top-level dropdown containing
         all student-facing fee sections as sub-dropdowns
    ══════════════════════════════════════════════════════ --}}
    <li class="nav-header">Fee Management</li>

    <li class="nav-item {{ $feeManagementActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $feeManagementActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-bank2"></i>
            <p>Fee Management <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">

            {{-- ── INVOICES ──────────────────────────────────── --}}
            @php $invMenuActive = request()->is(['admin/finance/invoices*']); @endphp
            <li class="nav-item {{ $invMenuActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ $invMenuActive ? 'active' : '' }}">
                    <i class="nav-icon bi bi-file-earmark-text-fill"></i>
                    <p>Invoices <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('admin.finance.invoices.index') }}" class="nav-link {{ request()->routeIs('admin.finance.invoices.index') ? 'active' : '' }}"><i class="nav-icon bi bi-list-ul"></i><p>Invoices</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.invoices.quick') }}" class="nav-link {{ request()->routeIs('admin.finance.invoices.quick*') ? 'active' : '' }}"><i class="nav-icon bi bi-lightning-fill"></i><p>Quick Invoice</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.invoices.miscellaneous') }}" class="nav-link {{ request()->routeIs('admin.finance.invoices.miscellaneous*') ? 'active' : '' }}"><i class="nav-icon bi bi-plus-square-fill"></i><p>Miscellaneous Fee</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.invoices.regenerate') }}" class="nav-link {{ request()->routeIs('admin.finance.invoices.regenerate*') ? 'active' : '' }}"><i class="nav-icon bi bi-arrow-repeat"></i><p>Regenerate Invoices</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.fee-structure.invoice-hub') }}" class="nav-link {{ request()->routeIs('admin.finance.fee-structure.invoice-hub') ? 'active' : '' }}"><i class="nav-icon bi bi-people-fill"></i><p>Bulk Invoice Actions</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.invoices.search') }}" class="nav-link {{ request()->routeIs('admin.finance.invoices.search') ? 'active' : '' }}"><i class="nav-icon bi bi-search"></i><p>Search Invoice</p></a></li>
                </ul>
            </li>

            {{-- ── PAYMENTS ──────────────────────────────────── --}}
            @php $payMenuActive = request()->is(['admin/finance/payments*']); @endphp
            <li class="nav-item {{ $payMenuActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ $payMenuActive ? 'active' : '' }}">
                    <i class="nav-icon bi bi-cash-coin"></i>
                    <p>Payment <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('admin.finance.payments.index') }}" class="nav-link {{ request()->routeIs('admin.finance.payments.index') ? 'active' : '' }}"><i class="nav-icon bi bi-list-ol"></i><p>Payment</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.payments.quick') }}" class="nav-link {{ request()->routeIs('admin.finance.payments.quick*') ? 'active' : '' }}"><i class="nav-icon bi bi-lightning-fill"></i><p>Quick Payment</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.payments.search') }}" class="nav-link {{ request()->routeIs('admin.finance.payments.search') ? 'active' : '' }}"><i class="nav-icon bi bi-search"></i><p>Search Payment</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.payments.refund') }}" class="nav-link {{ request()->routeIs('admin.finance.payments.refund*') ? 'active' : '' }}"><i class="nav-icon bi bi-arrow-counterclockwise"></i><p>Payment Refund</p></a></li>
                </ul>
            </li>

            {{-- ── OPENING BALANCES ──────────────────────────── --}}
            <li class="nav-item">
                <a href="{{ route('admin.finance.opening-balances.index') }}" class="nav-link {{ request()->routeIs('admin.finance.opening-balances*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-wallet2"></i><p>Opening Balances</p>
                </a>
            </li>

            {{-- ── 2. ADJUSTMENTS ────────────────────────────── --}}
            <li class="nav-item {{ $adjustActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ $adjustActive ? 'active' : '' }}">
                    <i class="nav-icon bi bi-sliders"></i>
                    <p>Adjustments <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.advance-deposits.index') }}" class="nav-link {{ request()->routeIs('admin.finance.advance-deposits*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-piggy-bank-fill"></i><p>Advance Deposits</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.credit-notes.index') }}" class="nav-link {{ request()->routeIs('admin.finance.credit-notes*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-file-minus-fill"></i><p>Credit Notes</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.debit-notes.index') }}" class="nav-link {{ request()->routeIs('admin.finance.debit-notes*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-file-plus-fill"></i><p>Debit Notes</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.bad-debt.index') }}" class="nav-link {{ request()->routeIs('admin.finance.bad-debt*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-x-circle-fill"></i><p>Bad Debt</p>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- ── 3. FEE STRUCTURE & DISCOUNTS ──────────────── --}}
            <li class="nav-item {{ $feeStructActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ $feeStructActive ? 'active' : '' }}">
                    <i class="nav-icon bi bi-tags-fill"></i>
                    <p>Fee Structure <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.fee-types.index') }}" class="nav-link {{ request()->routeIs('admin.finance.fee-types*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-tags"></i><p>Fee Types</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.fee-structure.index') }}" class="nav-link {{ request()->routeIs('admin.finance.fee-structure*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-grid-3x3"></i><p>Structure Matrix</p>
                        </a>
                    </li>
                    @canFeature('higher_education')
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.he-fee-structure.index') }}" class="nav-link {{ request()->routeIs('admin.finance.he-fee-structure*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-mortarboard-fill"></i><p>Higher-Ed Fees</p>
                        </a>
                    </li>
                    @endcanFeature
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.discounts.index') }}" class="nav-link {{ request()->routeIs('admin.finance.discounts*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-award-fill"></i><p>Scholarships & Waivers</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.finance.bulk-edit.index') }}" class="nav-link {{ request()->routeIs('admin.finance.bulk-edit*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-pencil-square"></i><p>Bulk Fee Editor</p>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- ── 4. OTHER COLLECTIONS ───────────────────────── --}}
            <li class="nav-item {{ $collectionsActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ $collectionsActive ? 'active' : '' }}">
                    <i class="nav-icon bi bi-collection-fill"></i>
                    <p>Other Collections <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('admin.fee.other.hostel') }}" class="nav-link {{ request()->routeIs('admin.fee.other.hostel') ? 'active' : '' }}"><i class="nav-icon bi bi-building-fill"></i><p>Hostel Finance</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.fee.other.transport') }}" class="nav-link {{ request()->routeIs('admin.fee.other.transport') ? 'active' : '' }}"><i class="nav-icon bi bi-bus-front-fill"></i><p>Transport Finance</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.fee.other.coaching') }}" class="nav-link {{ request()->routeIs('admin.fee.other.coaching') ? 'active' : '' }}"><i class="nav-icon bi bi-mortarboard-fill"></i><p>Coaching Finance</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.fee.other.canteen') }}" class="nav-link {{ request()->routeIs('admin.fee.other.canteen') ? 'active' : '' }}"><i class="nav-icon bi bi-cup-hot-fill"></i><p>Canteen Wallet</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.fee.recurring') }}" class="nav-link {{ request()->routeIs('admin.fee.recurring*') ? 'active' : '' }}"><i class="nav-icon bi bi-arrow-repeat"></i><p>Recurring Billing</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.library.fine.list') }}" class="nav-link {{ request()->routeIs('admin.library.fine.*') ? 'active' : '' }}"><i class="nav-icon bi bi-book-fill"></i><p>Library Fines</p></a></li>
                </ul>
            </li>

            {{-- ── 5. SETUP & CONFIG ──────────────────────────── --}}
            <li class="nav-item {{ $setupActive ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ $setupActive ? 'active' : '' }}">
                    <i class="nav-icon bi bi-gear-wide-connected"></i>
                    <p>Setup & Config <i class="nav-arrow bi bi-chevron-right"></i></p>
                </a>
                <ul class="nav nav-treeview">
                    <li class="nav-item"><a href="{{ route('admin.finance.setup.index') }}" class="nav-link {{ request()->routeIs('admin.finance.setup*') ? 'active' : '' }}"><i class="nav-icon bi bi-house-gear-fill"></i><p>Setup Hub</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.fiscal-years.index') }}" class="nav-link {{ request()->routeIs('admin.finance.fiscal-years*') ? 'active' : '' }}"><i class="nav-icon bi bi-calendar-range"></i><p>Fiscal Years</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.payment-periods.index') }}" class="nav-link {{ request()->routeIs('admin.finance.payment-periods*') ? 'active' : '' }}"><i class="nav-icon bi bi-clock-history"></i><p>Payment Periods</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.payment-methods.index') }}" class="nav-link {{ request()->routeIs('admin.finance.payment-methods*') ? 'active' : '' }}"><i class="nav-icon bi bi-credit-card-2-front"></i><p>Payment Methods</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.bank-profiles.index') }}" class="nav-link {{ request()->routeIs('admin.finance.bank-profiles*') ? 'active' : '' }}"><i class="nav-icon bi bi-bank2"></i><p>Bank Profiles</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.chart-of-accounts.index') }}" class="nav-link {{ request()->routeIs('admin.finance.chart-of-accounts*') ? 'active' : '' }}"><i class="nav-icon bi bi-journal-text"></i><p>Chart of Accounts</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.config.index') }}" class="nav-link {{ request()->routeIs('admin.finance.config*') ? 'active' : '' }}"><i class="nav-icon bi bi-toggles"></i><p>System Config</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.finance.templates.index') }}" class="nav-link {{ request()->routeIs('admin.finance.templates*') ? 'active' : '' }}"><i class="nav-icon bi bi-layout-text-window"></i><p>Doc Templates</p></a></li>
                </ul>
            </li>

        </ul>
    </li>{{-- / Fee Management --}}

    {{-- ── REPORTS & AUDIT ──────────────────────────────────── --}}
    <li class="nav-header">Reports & Audit</li>

    @php $reportsV2Active = request()->is('admin/finance/reports*'); @endphp
    <li class="nav-item {{ $reportsV2Active ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $reportsV2Active ? 'active' : '' }}">
            <i class="nav-icon bi bi-graph-up-arrow"></i>
            <p>Financial Reports <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            <li class="nav-item"><a href="{{ route('admin.finance.reports.index') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.index') ? 'active' : '' }}"><i class="nav-icon bi bi-grid-fill"></i><p>All Reports</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.revenue-by-class') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.revenue-by-class') ? 'active' : '' }}"><i class="nav-icon bi bi-building"></i><p>Revenue by Class</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.receipt-ledger') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.receipt-ledger') ? 'active' : '' }}"><i class="nav-icon bi bi-receipt"></i><p>Receipt Ledger</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.student-statement') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.student-statement') ? 'active' : '' }}"><i class="nav-icon bi bi-person-lines-fill"></i><p>Student Statement</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.trial-balance') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.trial-balance') ? 'active' : '' }}"><i class="nav-icon bi bi-journal-text"></i><p>Trial Balance</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.day-book') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.day-book') ? 'active' : '' }}"><i class="nav-icon bi bi-calendar-day"></i><p>Day Book</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.outstanding') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.outstanding') ? 'active' : '' }}"><i class="nav-icon bi bi-hourglass-split"></i><p>Outstanding</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.finance.reports.collection-efficiency') }}" class="nav-link {{ request()->routeIs('admin.finance.reports.collection-efficiency') ? 'active' : '' }}"><i class="nav-icon bi bi-speedometer2"></i><p>Collection Efficiency</p></a></li>
        </ul>
    </li>

    <li class="nav-item">
        <a href="{{ route('admin.finance.audit.index') }}"
            class="nav-link {{ request()->routeIs('admin.finance.audit*') ? 'active' : '' }}">
            <i class="nav-icon bi bi-shield-lock-fill"></i>
            <p>Audit Trail</p>
        </a>
    </li>

    {{-- ── PAYROLL & ACCOUNTING ────────────────────────────── --}}
    <li class="nav-header">Payroll & Accounting</li>

    @php $payrollActive = request()->is(['admin/payroll*','admin/staff-payslips*','admin/staff/loans*','admin/staff/contracts*']); @endphp
    <li class="nav-item {{ $payrollActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $payrollActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-receipt-cutoff"></i>
            <p>Payroll & HR <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            <li class="nav-item"><a href="{{ route('admin.payroll.command-center') }}" class="nav-link {{ request()->routeIs('admin.payroll.command-center') ? 'active' : '' }}"><i class="nav-icon bi bi-speedometer2 text-warning"></i><p class="fw-semibold">Command Center</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.staff.contracts.index') }}" class="nav-link {{ request()->is('admin/staff/contracts*') ? 'active' : '' }}"><i class="nav-icon bi bi-file-earmark-text-fill"></i><p>Staff Contracts</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.templates') }}" class="nav-link {{ request()->routeIs('admin.payroll.templates') ? 'active' : '' }}"><i class="nav-icon bi bi-diagram-3-fill"></i><p>Salary Template</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.assignments') }}" class="nav-link {{ request()->routeIs('admin.payroll.assignments') ? 'active' : '' }}"><i class="nav-icon bi bi-person-lines-fill"></i><p>Salary Assign</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.runs.index') }}" class="nav-link {{ request()->routeIs('admin.payroll.runs.*') ? 'active' : '' }}"><i class="nav-icon bi bi-play-circle-fill"></i><p>Payroll Runs</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.payments') }}" class="nav-link {{ request()->routeIs('admin.payroll.payments') ? 'active' : '' }}"><i class="nav-icon bi bi-cash-stack"></i><p>Salary Payment</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.staff-payslips.index') }}" class="nav-link {{ request()->routeIs('admin.staff-payslips.*') ? 'active' : '' }}"><i class="nav-icon bi bi-receipt-cutoff"></i><p>Payslips</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.adjustments.index') }}" class="nav-link {{ request()->routeIs('admin.payroll.adjustments.*') ? 'active' : '' }}"><i class="nav-icon bi bi-plus-slash-minus"></i><p>Adjustments</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.advances') }}" class="nav-link {{ request()->routeIs('admin.payroll.advances') ? 'active' : '' }}"><i class="nav-icon bi bi-cash-coin"></i><p>Advance Salary</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.staff.loans.index') }}" class="nav-link {{ request()->routeIs('admin.staff.loans.*') ? 'active' : '' }}"><i class="nav-icon bi bi-bank"></i><p>Staff Loans</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.leaves') }}" class="nav-link {{ request()->routeIs('admin.payroll.leaves') ? 'active' : '' }}"><i class="nav-icon bi bi-calendar2-check"></i><p>Leave Applications</p></a></li>
            <li class="nav-item"><a href="{{ route('admin.payroll.tax-config.index') }}" class="nav-link {{ request()->routeIs('admin.payroll.tax-config.*') ? 'active' : '' }}"><i class="nav-icon bi bi-percent"></i><p>Tax Config</p></a></li>
        </ul>
    </li>

    @php $officeActive = request()->is('admin/office-accounting*'); @endphp
    <li class="nav-item {{ $officeActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $officeActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-wallet2"></i>
            <p>Office Accounting <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ route('admin.office-accounting.command-center') }}" class="nav-link {{ request()->routeIs('admin.office-accounting.command-center') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-bank2 text-primary"></i><p class="fw-semibold">Command Center</p>
                </a>
            </li>
            @foreach ([
                ['admin.office-accounting.income-statement','bi-file-earmark-bar-graph','Income Statement (P&L)'],
                ['admin.office-accounting.cash-flow','bi-graph-up-arrow','Cash Flow'],
                ['admin.office-accounting.general-ledger','bi-journals','General Ledger'],
                ['admin.office-accounting.cash-bank-position','bi-wallet-fill','Cash & Bank Position'],
                ['admin.office-accounting.accounts','bi-bank','Cash & Bank Accounts'],
                ['admin.office-accounting.deposits','bi-arrow-down-circle','Record Income'],
                ['admin.office-accounting.expenses','bi-arrow-up-circle','Record Expense'],
                ['admin.office-accounting.transactions','bi-list-ol','Transactions'],
                ['admin.office-accounting.voucher-heads','bi-tags-fill','Voucher Heads'],
            ] as [$routeName,$icon,$label])
                <li class="nav-item"><a href="{{ route($routeName) }}" class="nav-link {{ request()->routeIs($routeName) ? 'active' : '' }}"><i class="nav-icon bi {{ $icon }}"></i><p>{{ $label }}</p></a></li>
            @endforeach
        </ul>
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
    @foreach ([['admin.frontend.dashboard', 'bi-speedometer2', 'Dashboard'], ['admin.frontend.homepage-blocks.index', 'bi-layout-wtf', 'Homepage Blocks'], ['admin.frontend.programs.index', 'bi-mortarboard-fill', 'Programs'], ['admin.frontend.partners.index', 'bi-people-fill', 'Partners'], ['admin.frontend.heroes.index', 'bi-badge-hd-fill', 'Page Heroes'], ['admin.frontend.menus.index', 'bi-list-ul', 'Navigation Menus'], ['admin.frontend.manage-page.index', 'bi-file-earmark-text-fill', 'Pages'], ['admin.frontend.news.index', 'bi-newspaper', 'News & Updates'], ['admin.frontend.events.index', 'bi-calendar-event', 'Events'], ['admin.frontend.galleries.index', 'bi-grid-3x3-gap-fill', 'Gallery'], ['admin.frontend.testimonials.index', 'bi-chat-quote-fill', 'Testimonials'], ['admin.frontend.faqs.index', 'bi-question-circle-fill', 'FAQs'], ['admin.frontend.page-section.index', 'bi-layout-split', 'Page Builder', 'about']] as $item)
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
        ['admin.hostel.maintenance',       'bi-tools',                     'Maintenance Log'],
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
