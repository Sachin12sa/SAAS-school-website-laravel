@props([
    'person',
    'title',
    'subtitle' => null,
    'backUrl',
    'editUrl' => null,
    'accent' => '#2774ff',
    'sections' => [],
])

@section('style')
@parent
<style>
    .profile-shell {
        --profile-surface:#fff;
        --profile-surface-2:#f8fafc;
        --profile-border:#dfe5ee;
        --profile-soft-border:#e8edf4;
        --profile-text:#1f2937;
        --profile-muted:#667085;
        padding:22px 24px;
    }
    html.dark .profile-shell {
        --profile-surface:rgba(15,23,42,.78);
        --profile-surface-2:rgba(255,255,255,.06);
        --profile-border:rgba(255,255,255,.13);
        --profile-soft-border:rgba(255,255,255,.09);
        --profile-text:#f8fafc;
        --profile-muted:rgba(255,255,255,.66);
    }
    .profile-hero { background:var(--profile-surface); border:1px solid var(--profile-border); border-radius:8px; overflow:hidden; box-shadow:0 10px 28px rgba(15,23,42,.08); }
    .profile-top { display:flex; align-items:center; justify-content:space-between; gap:18px; padding:22px; border-bottom:1px solid var(--profile-soft-border); background:linear-gradient(90deg, rgba(39,116,255,.12), rgba(13,148,136,.09)); }
    .profile-person { display:flex; align-items:center; gap:16px; min-width:0; }
    .profile-photo { width:78px; height:78px; border-radius:50%; object-fit:cover; background:#f2f4f7; border:4px solid #fff; box-shadow:0 8px 18px rgba(15,23,42,.12); }
    .profile-fallback { width:78px; height:78px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:#ddf7f2; color:#0d9488; font-size:1.35rem; font-weight:900; border:4px solid #fff; }
    .profile-title { margin:0; font-size:1.35rem; font-weight:850; color:var(--profile-text); }
    .profile-subtitle { color:var(--profile-muted); font-weight:650; margin-top:3px; }
    .profile-actions { display:flex; flex-wrap:wrap; gap:9px; }
    .profile-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; padding:18px; }
    .profile-section { border:1px solid var(--profile-border); border-radius:8px; overflow:hidden; background:var(--profile-surface); }
    .profile-section h6 { margin:0; padding:12px 15px; background:var(--profile-surface-2); border-bottom:1px solid var(--profile-soft-border); font-weight:850; color:var(--profile-text); display:flex; align-items:center; gap:8px; }
    .profile-fields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0; }
    .profile-field { padding:12px 15px; border-bottom:1px solid var(--profile-soft-border); min-height:64px; }
    .profile-label { color:var(--profile-muted); font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; }
    .profile-value { margin-top:5px; color:var(--profile-text); font-weight:750; overflow-wrap:anywhere; }
    @media (max-width: 900px) {
        .profile-grid, .profile-fields { grid-template-columns:1fr; }
        .profile-top { align-items:flex-start; flex-direction:column; }
    }
</style>
@endsection

<div class="app-content profile-shell">
    <div class="container-fluid">
        <x-alert />
        <div class="profile-hero">
            <div class="profile-top">
                <div class="profile-person">
                    @if($person->profile_pic)
                        <img src="{{ url(Storage::url($person->profile_pic)) }}" class="profile-photo" alt="{{ $title }}">
                    @else
                        <div class="profile-fallback">{{ strtoupper(substr($person->name, 0, 1)) }}{{ strtoupper(substr($person->last_name ?? '', 0, 1)) }}</div>
                    @endif
                    <div>
                        <h4 class="profile-title">{{ $title }}</h4>
                        @if($subtitle)<div class="profile-subtitle">{{ $subtitle }}</div>@endif
                    </div>
                </div>
                <div class="profile-actions">
                    <a href="{{ $backUrl }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
                    @if($editUrl)
                        <a href="{{ $editUrl }}" class="btn btn-primary"><i class="bi bi-pencil-fill me-1"></i>Edit</a>
                    @endif
                </div>
            </div>

            @if(!empty($sections))
            <div class="profile-grid">
                @foreach($sections as $section)
                    <section class="profile-section">
                        <h6><i class="bi {{ $section['icon'] ?? 'bi-info-circle' }}"></i>{{ $section['title'] }}</h6>
                        <div class="profile-fields">
                            @foreach($section['fields'] as $label => $value)
                                <div class="profile-field">
                                    <div class="profile-label">{{ $label }}</div>
                                    <div class="profile-value">{{ filled($value) ? $value : '—' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Optional rich content (attendance, payroll, QR, etc.) injected by the page --}}
        {{ $slot }}
    </div>
</div>
