{{-- Right-side actions (Calendar + Portal dropdowns, Login, Apply). Shared by the centered/modern navbars. Vars from nav.blade.php. --}}
<div class="hidden lg:flex items-center gap-1.5">
    <div class="relative nav-dropdown">
        <button class="px-3 py-2 rounded-lg text-sm font-medium hover:bg-gold-pale transition-colors flex items-center gap-1.5" style="color:var(--c-nav-text)" aria-haspopup="true">
            <i class="bi bi-calendar3"></i>Calendar
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="nav-dropdown-panel absolute top-full right-0 mt-2 w-72 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-2" id="calendarDropdown">
            <div class="px-4 py-2 border-b border-gray-100 flex items-center justify-between">
                <span class="text-xs font-bold text-navy uppercase tracking-wider">Upcoming Events</span>
                <a href="{{ route('calendar.index') }}" class="text-xs text-gold hover:underline font-medium">View full →</a>
            </div>
            <div id="calendarDropdownItems" class="px-2 py-1"><div class="text-xs text-gray-400 px-2 py-3 text-center">Loading...</div></div>
            <div class="px-4 pt-2 pb-1 border-t border-gray-100">
                <a href="{{ route('calendar.index') }}" class="block w-full text-center py-2 rounded-lg bg-navy text-white text-xs font-semibold hover:bg-navy/90 transition-colors"><i class="bi bi-calendar3-week me-1"></i>Open Full Calendar</a>
            </div>
        </div>
    </div>

    <div class="relative nav-dropdown">
        <button class="px-3 py-2 rounded-lg text-sm font-medium hover:bg-gold-pale transition-colors flex items-center gap-1.5" style="color:var(--c-nav-text)" aria-haspopup="true">
            <i class="bi bi-person-circle"></i>Portal
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="nav-dropdown-panel absolute top-full right-0 mt-2 w-52 bg-white rounded-xl shadow-2xl border border-gray-100/80 py-1.5">
            <a href="{{ route('admit-card') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors"><i class="bi bi-card-heading text-gold"></i>Admit Card</a>
            <a href="{{ route('exam-results') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors"><i class="bi bi-clipboard2-check text-gold"></i>Exam Results</a>
            <a href="{{ route('certificates') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-700 hover:text-navy hover:bg-gold-pale transition-colors"><i class="bi bi-award text-gold"></i>Certificates</a>
        </div>
    </div>

    <a href="{{ route('tenant.login') }}" class="ml-1 inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-navy text-white text-sm font-semibold transition-all duration-150 hover:bg-navy/90 active:scale-[0.97]"><i class="bi bi-box-arrow-in-right"></i>Login</a>

    @if($admissionsOpen)
        <a href="{{ route('admissions') }}" class="ml-1 px-5 py-2.5 rounded-full bg-gold hover:bg-gold-light text-navy text-sm font-semibold transition-all duration-150 hover:-translate-y-0.5 hover:shadow-[0_6px_20px_rgba(200,146,42,.4)] active:scale-[0.97]">Apply Now</a>
    @endif
</div>
