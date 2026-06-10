@php $programs = $programs ?? collect(); @endphp
@if($programs->isNotEmpty())
    @php
        $p   = $settings['primary_color'] ?? '#071A2F';
        $acc = $settings['accent_color'] ?? ($settings['secondary_color'] ?? '#EF233C');
        $snow = $settings['surface_color'] ?? '#F7F9FC';
        $programCount = min($programs->count(), 8);
    @endphp
    <section class="hp-programs" style="--p:{{ $p }};--a:{{ $acc }};padding:74px 0;background:{{ $snow }};">
        <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
            <div style="text-align:center;margin-bottom:40px;">
                <div style="font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--a);">Academics</div>
                <h2 style="font-size:clamp(26px,3.4vw,38px);font-weight:900;text-transform:uppercase;color:var(--p);margin:8px 0 0;line-height:1.1;">Our Academic Programs</h2>
                <p style="color:#526173;font-size:16px;max-width:560px;margin:12px auto 0;">Learning pathways designed to build strong foundations from Primary Level to +2 College.</p>
            </div>

            <div class="hp-program-grid hp-program-count-{{ $programCount }}">
                @foreach($programs as $prog)
                    <a href="{{ route('academics.program', $prog->slug) }}" class="hp-pcard"
                       style="display:flex;flex-direction:column;background:#fff;border:1px solid color-mix(in srgb,var(--p),transparent 86%);border-radius:16px;overflow:hidden;transition:transform .2s,box-shadow .2s;">
                        <div style="height:138px;display:flex;align-items:center;justify-content:center;text-align:center;color:rgba(255,255,255,.92);font-weight:700;font-size:13px;padding:16px;background:linear-gradient(135deg,var(--p),color-mix(in srgb,var(--a),black 28%));">
                            @if($prog->coverUrl())
                                <img src="{{ $prog->coverUrl() }}" alt="{{ $prog->name }}" style="width:100%;height:100%;object-fit:cover;">
                            @else
                                {{ $prog->name }}
                            @endif
                        </div>
                        <div style="padding:18px 20px 20px;display:flex;flex-direction:column;flex:1;">
                            @if($prog->badge)<span style="align-self:flex-start;background:color-mix(in srgb,var(--p),transparent 92%);color:var(--a);font-size:11.5px;font-weight:800;padding:3px 10px;border-radius:999px;margin-bottom:10px;">{{ $prog->badge }}</span>@endif
                            <h3 style="font-size:19px;font-weight:900;color:var(--p);margin:0;">{{ $prog->name }}</h3>
                            <p style="font-size:13.5px;color:#526173;margin:8px 0 14px;flex:1;">{{ \Illuminate\Support\Str::limit($prog->summary, 92) }}</p>
                            <span style="color:var(--a);font-weight:800;font-size:13.5px;">Explore <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div style="text-align:center;margin-top:34px;">
                <a href="{{ route('academics.landing') }}"
                   style="display:inline-flex;align-items:center;gap:8px;background:var(--a);color:#fff;font-weight:700;padding:13px 28px;border-radius:11px;">
                    View All Academics <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
    <style>
        .hp-programs .hp-program-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:22px}
        .hp-programs .hp-pcard{grid-column:span 4}
        .hp-programs .hp-program-count-1 .hp-pcard{grid-column:4 / span 6}
        .hp-programs .hp-program-count-2 .hp-pcard,.hp-programs .hp-program-count-4 .hp-pcard{grid-column:span 6}
        .hp-programs .hp-program-count-3 .hp-pcard:first-child{grid-column:5 / span 4}
        .hp-programs .hp-program-count-3 .hp-pcard:nth-child(n+2){grid-column:span 6}
        .hp-programs .hp-program-count-5 .hp-pcard:nth-child(-n+2){grid-column:span 6}
        .hp-programs .hp-program-count-5 .hp-pcard:nth-child(n+3){grid-column:span 4}
        .hp-programs .hp-program-count-7 .hp-pcard:nth-child(-n+4),.hp-programs .hp-program-count-8 .hp-pcard{grid-column:span 3}
        .hp-programs .hp-program-count-7 .hp-pcard:nth-child(n+5){grid-column:span 4}
        .hp-programs .hp-pcard:hover{transform:translateY(-4px);box-shadow:0 22px 44px -22px rgba(7,26,47,.32)}
        @media(max-width:900px){.hp-programs .hp-program-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hp-programs .hp-pcard,.hp-programs .hp-program-count-1 .hp-pcard,.hp-programs .hp-program-count-2 .hp-pcard,.hp-programs .hp-program-count-3 .hp-pcard:first-child,.hp-programs .hp-program-count-3 .hp-pcard:nth-child(n+2),.hp-programs .hp-program-count-4 .hp-pcard,.hp-programs .hp-program-count-5 .hp-pcard:nth-child(-n+2),.hp-programs .hp-program-count-5 .hp-pcard:nth-child(n+3),.hp-programs .hp-program-count-7 .hp-pcard:nth-child(-n+4),.hp-programs .hp-program-count-7 .hp-pcard:nth-child(n+5),.hp-programs .hp-program-count-8 .hp-pcard{grid-column:span 1}}
        @media(max-width:640px){.hp-programs .hp-program-grid{grid-template-columns:1fr}}
    </style>
@endif
