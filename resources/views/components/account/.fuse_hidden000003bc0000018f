@props([
    'title',
    'subtitle' => '',
    'icon' => 'bi-person-circle',
    'accent' => '#0d9488',
    'backUrl' => null,
    'backLabel' => 'Dashboard',
])

<main class="app-main account-page">
    <x-account.styles />

    <div class="app-content-header">
        <div class="container-fluid">
            <div class="account-hero">
                <div class="account-title">
                    <span class="account-title-icon" style="color: {{ $accent }};">
                        <i class="bi {{ $icon }}"></i>
                    </span>
                    <div>
                        <h1>{{ $title }}</h1>
                        @if ($subtitle)
                            <p>{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>

                @if ($backUrl)
                    <a href="{{ $backUrl }}" class="btn btn-light fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i>{{ $backLabel }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            <x-message />
            {{ $slot }}
        </div>
    </div>
</main>
