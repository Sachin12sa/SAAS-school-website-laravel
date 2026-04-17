@extends('tenant.sms.layouts.app')
@section('style')
@include('tenant.admin.frontend.layouts._styles')
@endsection
@section('page-title', 'Website Page')
@section('title', 'Page Section')

@section('content')

<div class="ps-layout">

    {{-- ── LEFT: page list ─────────────────────────────────────── --}}
    <div class="ps-sidebar">
        @foreach($pages as $slug => $label)
        <a href="{{ route('admin.frontend.page-section.index', $slug) }}"
           class="ps-page-item {{ $page === $slug ? 'active' : '' }}">
            <span class="ps-icon"><i class="fas fa-circle-dot"></i></span>
            {{ $label }}
        </a>
        @endforeach
    </div>

    {{-- ── RIGHT: page content ─────────────────────────────────── --}}
    <div class="ps-main">
        <div style="padding:16px;">

            @if($page === 'home')        @include('tenant.admin.frontend.page-section.pages.home')
            @elseif($page === 'teachers') @include('tenant.admin.frontend.page-section.pages.teachers')
            @elseif($page === 'events')   @include('tenant.admin.frontend.page-section.pages.events')
            @elseif($page === 'about')    @include('tenant.admin.frontend.page-section.pages.about')
            @elseif($page === 'faq')      @include('tenant.admin.frontend.page-section.pages.faq')
            @elseif($page === 'admission')@include('tenant.admin.frontend.page-section.pages.admission')
            @elseif($page === 'gallery')  @include('tenant.admin.frontend.page-section.pages.gallery')
            @elseif($page === 'news')     @include('tenant.admin.frontend.page-section.pages.news')
            @elseif($page === 'admit-card')    @include('tenant.admin.frontend.page-section.pages.admit-card')
            @elseif($page === 'exam-results')  @include('tenant.admin.frontend.page-section.pages.exam-results')
            @elseif($page === 'certificates')  @include('tenant.admin.frontend.page-section.pages.certificates')
            @elseif($page === 'contact')       @include('tenant.admin.frontend.page-section.pages.contact')
            @endif

        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Activate first tab on load for each page
document.addEventListener('DOMContentLoaded', () => {
    const firstTab = document.querySelector('.tab-item');
    if (firstTab) firstTab.click();
});
</script>
@endpush
