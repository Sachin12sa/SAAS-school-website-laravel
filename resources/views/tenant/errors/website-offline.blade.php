@php
    use App\Models\SiteSetting;
    $name     = $schoolName ?? SiteSetting::get('school_name', tenant('name') ?? 'Our School');
    $tagline  = SiteSetting::get('landing_tagline', 'Excellence in Education');
    $intro    = SiteSetting::get('landing_intro', "Welcome to {$name}. We're nurturing curious minds and building a brighter future, one student at a time.");
    $logo     = SiteSetting::get('school_logo');
    $brand    = SiteSetting::get('primary_color', '#1F6F5B');
    $email    = SiteSetting::get('school_email');
    $phone    = SiteSetting::get('school_phone');
    $address  = SiteSetting::get('school_address');
    $showContact = SiteSetting::get('landing_show_contact', 'enabled') !== 'disabled';
    $comingSoon  = SiteSetting::get('landing_coming_soon', 'disabled') === 'enabled';
    // Logo URL → absolute, else build initials
    $logoUrl = $logo ? (str_starts_with($logo, 'http') ? $logo : url('storage/' . ltrim($logo, '/'))) : null;
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $name }}</title>
    <meta name="description" content="{{ $name }} — {{ $tagline }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{ --brand: {{ $brand }}; }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        body{min-height:100dvh;font-family:'Outfit',system-ui,-apple-system,sans-serif;color:#1e293b;
            background:
                radial-gradient(1100px 560px at 82% -10%, color-mix(in srgb, var(--brand) 18%, transparent), transparent 60%),
                radial-gradient(900px 480px at 8% 110%, color-mix(in srgb, var(--brand) 12%, transparent), transparent 55%),
                #f8fafc;
            display:flex;flex-direction:column;-webkit-font-smoothing:antialiased}
        .ribbon{position:fixed;top:0;left:0;right:0;background:color-mix(in srgb,var(--brand) 92%,#000);color:#fff;
            text-align:center;font-size:13px;font-weight:600;padding:8px;letter-spacing:.02em;z-index:10}
        .wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:48px 20px}
        .card{position:relative;width:100%;max-width:540px;background:#fff;border:1px solid #e8ecf2;border-radius:26px;
            padding:48px 44px;text-align:center;box-shadow:0 40px 100px -40px rgba(15,23,42,.28);animation:rise .7s cubic-bezier(.16,1,.3,1) both}
        @keyframes rise{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
        .avatar{width:88px;height:88px;border-radius:24px;margin:0 auto 22px;display:grid;place-items:center;
            background:linear-gradient(140deg,var(--brand),color-mix(in srgb,var(--brand) 60%,#000));
            color:#fff;font-size:32px;font-weight:800;letter-spacing:-.02em;overflow:hidden;
            box-shadow:0 18px 40px -16px color-mix(in srgb,var(--brand) 70%,transparent)}
        .avatar img{width:100%;height:100%;object-fit:cover}
        h1{font-size:30px;font-weight:800;letter-spacing:-.03em;line-height:1.1;color:#0f172a;margin-bottom:8px}
        .tagline{font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.14em;color:var(--brand);margin-bottom:22px}
        .intro{font-size:16px;line-height:1.7;color:#64748b;max-width:42ch;margin:0 auto 30px}
        .cta{display:inline-flex;align-items:center;gap:9px;background:var(--brand);color:#fff;text-decoration:none;
            font-size:15px;font-weight:700;padding:14px 28px;border-radius:13px;
            transition:transform .2s cubic-bezier(.16,1,.3,1),box-shadow .2s;
            box-shadow:0 14px 30px -12px color-mix(in srgb,var(--brand) 75%,transparent)}
        .cta:hover{transform:translateY(-2px);box-shadow:0 20px 40px -14px color-mix(in srgb,var(--brand) 75%,transparent)}
        .cta:active{transform:translateY(0) scale(.98)}
        .cta-row{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
        .cta-ghost{background:transparent;color:var(--brand);border:1.5px solid color-mix(in srgb,var(--brand) 32%,transparent);box-shadow:none}
        .cta-ghost:hover{background:color-mix(in srgb,var(--brand) 7%,transparent);box-shadow:none}
        .contact{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 22px;margin-top:32px;padding-top:26px;border-top:1px solid #eef1f5}
        .contact a,.contact span{display:inline-flex;align-items:center;gap:7px;font-size:14px;color:#475569;text-decoration:none}
        .contact a:hover{color:var(--brand)}
        .contact i{color:var(--brand);font-size:15px}
        footer{text-align:center;padding:22px;font-size:12.5px;color:#94a3b8}
        footer a{color:#64748b;text-decoration:none;font-weight:600}
        @media(max-width:520px){.card{padding:38px 26px}h1{font-size:25px}}
    </style>
</head>
<body>
    @if($comingSoon)
        <div class="ribbon"><i class="bi bi-cone-striped"></i> Our full website is coming soon — explore the portal in the meantime.</div>
    @endif

    <div class="wrap">
        <div class="card">
            <div class="avatar">
                @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $name }}">@else{{ $initials ?: 'S' }}@endif
            </div>
            <div class="tagline">{{ $tagline }}</div>
            <h1>{{ $name }}</h1>
            <p class="intro">{{ $intro }}</p>

            <div class="cta-row">
                <a href="{{ route('tenant.login') }}" class="cta"><i class="bi bi-box-arrow-in-right"></i> Portal Login</a>
                @if($email)<a href="mailto:{{ $email }}" class="cta cta-ghost"><i class="bi bi-envelope"></i> Enquire</a>@endif
            </div>

            @if($showContact && ($phone || $email || $address))
                <div class="contact">
                    @if($phone)<a href="tel:{{ $phone }}"><i class="bi bi-telephone-fill"></i>{{ $phone }}</a>@endif
                    @if($email)<a href="mailto:{{ $email }}"><i class="bi bi-envelope-fill"></i>{{ $email }}</a>@endif
                    @if($address)<span><i class="bi bi-geo-alt-fill"></i>{{ $address }}</span>@endif
                </div>
            @endif
        </div>
    </div>

    <footer>© {{ date('Y') }} {{ $name }}. Students &amp; parents — use the <a href="{{ route('tenant.login') }}">portal login</a>.</footer>
</body>
</html>
