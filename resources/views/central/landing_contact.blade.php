@php
    $brandName = $landingSettings['landing_brand_name'] ?? 'Shikshara';
    $brandAccent = $landingSettings['landing_brand_accent'] ?? 'ra';
    $landingTheme = \App\Support\LandingTheme::fromSettings($landingSettings);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | {{ $brandName }}</title>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!}}*{box-sizing:border-box;margin:0;padding:0}body{font-family:Inter,system-ui,sans-serif;background:var(--warm);color:var(--text);line-height:1.6}.container{max-width:1200px;margin:0 auto;padding:0 24px}.util-bar{background:var(--warm);border-bottom:1px solid var(--border);padding:7px 0;font-size:13px;color:var(--muted)}.util-bar .container{display:flex;justify-content:space-between;align-items:center}.util-bar a{color:var(--navy);text-decoration:none;font-weight:600}.util-sep{margin:0 10px;color:var(--border)}.navbar{background:color-mix(in srgb,var(--warm) 96%,white);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:999}.navbar.stuck{box-shadow:0 2px 20px rgba(0,0,0,.07);border-bottom-color:transparent}.nav-wrap{max-width:1200px;margin:0 auto;padding:0 24px;height:64px;display:flex;align-items:center;justify-content:space-between}.nav-logo{display:flex;align-items:center;gap:10px;text-decoration:none}.nav-logo-box{width:38px;height:38px;background:var(--navy);border-radius:10px;display:flex;align-items:center;justify-content:center;position:relative}.nav-logo-box::before{content:'';width:22px;height:22px;border-radius:999px;background:radial-gradient(circle at 50% 50%,#fff 0 5px,transparent 5px),radial-gradient(circle at 50% 6%,#fff 0 3px,transparent 3px),radial-gradient(circle at 86% 30%,#fff 0 3px,transparent 3px),radial-gradient(circle at 86% 70%,#fff 0 3px,transparent 3px),radial-gradient(circle at 50% 94%,#fff 0 3px,transparent 3px),radial-gradient(circle at 14% 70%,#fff 0 3px,transparent 3px),radial-gradient(circle at 14% 30%,#fff 0 3px,transparent 3px);border:1.5px solid rgba(255,255,255,.95)}.nav-logo-box i{display:none}.nav-logo-name{font-size:21px;font-weight:800;color:var(--navy);letter-spacing:-.03em}.nav-logo-name em{color:var(--orange);font-style:normal}.nav-links{display:flex;list-style:none;gap:26px}.nav-links a{font-size:14px;font-weight:600;color:var(--text);text-decoration:none}.nav-links a:hover,.nav-links a.active{color:var(--navy)}.nav-btns{display:flex;gap:8px;align-items:center}.btn-ghost{font-size:14px;font-weight:600;color:var(--navy);text-decoration:none;padding:8px 16px;border:1.5px solid var(--border);border-radius:8px}.btn-solid{font-size:14px;font-weight:600;color:#fff;background:var(--navy);text-decoration:none;padding:8px 20px;border-radius:8px;border:0;cursor:pointer}.contact-hero{position:relative;min-height:470px;overflow:hidden;background:#fff}.contact-hero::after{content:'';position:absolute;right:-8%;top:-46%;width:64%;height:112%;background:linear-gradient(140deg,var(--navy),var(--orange));border-bottom-left-radius:58% 45%;z-index:1}.hero-inner{position:relative;z-index:2;display:grid;grid-template-columns:1fr .8fr;gap:60px;align-items:center;padding:92px 24px 84px}.eyebrow{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:var(--orange);margin-bottom:12px}.contact-hero h1{font-size:clamp(42px,6vw,70px);line-height:1;color:var(--navy);letter-spacing:-.04em;margin-bottom:20px}.contact-hero p{font-size:20px;color:var(--muted);max-width:620px}.support-menu{background:#fff;border-radius:12px;padding:26px;box-shadow:0 28px 70px rgba(31,111,91,.16);display:grid;gap:18px}.support-menu h3{color:var(--navy);font-size:20px}.support-menu p{font-size:15px;color:var(--muted)}.shape{position:absolute;z-index:2;opacity:.42;animation:floatShape 10s ease-in-out infinite}.dot{width:10px;height:10px;border-radius:50%;background:var(--orange)}.ring{width:28px;height:28px;border:4px solid var(--border);border-radius:50%}.square{width:20px;height:20px;border:3px solid var(--orange-lt);transform:rotate(34deg)}.s1{left:14%;bottom:18%}.s2{left:42%;top:12%}.s3{right:14%;top:30%}@keyframes floatShape{50%{transform:translate3d(20px,-22px,0) rotate(26deg)}}.contact-main{padding:80px 0}.center{text-align:center;max-width:820px;margin:0 auto 42px}.center h2{font-size:42px;line-height:1.1;color:var(--navy);margin-bottom:12px}.center p{font-size:18px;color:var(--muted)}.contact-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:24px}.info-grid{display:grid;gap:16px}.info-card,.form-card{background:#fff;border:1px solid color-mix(in srgb,var(--navy) 12%,transparent);border-radius:12px;padding:24px;box-shadow:0 16px 46px rgba(31,111,91,.06)}.info-card i{width:44px;height:44px;border-radius:12px;background:var(--orange-lt);color:var(--navy);display:inline-grid;place-items:center;font-size:22px;margin-bottom:14px}.info-card h3{font-size:20px;color:var(--navy);margin-bottom:6px}.info-card p,.info-card a{color:var(--muted);text-decoration:none}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:grid;gap:7px}.field.full{grid-column:1/-1}.field label{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--muted)}.field input,.field textarea{width:100%;border:1px solid var(--border);border-radius:8px;padding:12px 13px;font:inherit;background:#fff}.field textarea{min-height:140px;resize:vertical}.alert-ok{background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;border-radius:10px;padding:14px 16px;margin-bottom:18px;font-weight:600}.alert-err{background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;border-radius:10px;padding:14px 16px;margin-bottom:18px}.footer{background:var(--navy);padding:64px 0 32px;color:rgba(255,255,255,.75)}.ft-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:52px}.ft-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.025em;margin-bottom:10px}.ft-brand em{color:var(--orange);font-style:normal}.ft-tagline{font-size:14px;color:rgba(255,255,255,.5);line-height:1.65;margin-bottom:20px;max-width:270px}.ft-socials{display:flex;gap:8px}.ft-soc{width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.65);text-decoration:none}.ft-col-ttl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.9);margin-bottom:16px}.ft-links{list-style:none}.ft-links li{margin-bottom:10px}.ft-links a{font-size:14px;color:rgba(255,255,255,.55);text-decoration:none}.ft-divider{border:none;border-top:1px solid rgba(255,255,255,.1);margin-bottom:24px}.ft-bottom{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:rgba(255,255,255,.35)}@media(max-width:900px){.contact-hero::after{width:100%;height:48%;top:0;right:0;border-bottom-left-radius:45% 22%;opacity:.22}.hero-inner,.contact-grid{grid-template-columns:1fr}.support-menu{margin-top:10px}.form-grid,.ft-grid{grid-template-columns:1fr}.nav-links{display:none}.ft-bottom{display:block;text-align:center}.util-bar .container{display:block}}
        .support-menu{position:relative;overflow:hidden;min-height:300px}.support-menu::before{content:'';position:absolute;inset:-35%;background:radial-gradient(circle,color-mix(in srgb,var(--navy) 10%,transparent) 0 3px,transparent 4px);background-size:48px 48px;animation:contactDrift 12s linear infinite}.support-menu>*{position:relative;z-index:2}.message-card{display:flex;align-items:center;gap:12px;border-radius:14px;padding:14px;background:var(--orange-lt);border:1px solid var(--border);margin-bottom:12px;animation:contactFloat 5.5s ease-in-out infinite}.message-card:nth-child(3){margin-left:38px;animation-delay:-1.5s}.message-card:nth-child(4){margin-left:14px;animation-delay:-3s}.message-card i{width:38px;height:38px;border-radius:10px;background:var(--navy);color:#fff;display:grid;place-items:center}.message-card strong{display:block;color:var(--navy)}.message-card span{display:block;color:var(--muted);font-size:12px;font-weight:700}@keyframes contactDrift{to{transform:translate3d(48px,48px,0)}}@keyframes contactFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
    </style>
</head>
<body>
    <div class="util-bar"><div class="container"><span>{{ $landingSettings['landing_topbar_text'] ?? 'Shikshara — Where schools find their flow.' }}</span><div><a href="{{ route('landing') }}#demo">Request a Demo</a><span class="util-sep">|</span><a href="{{ $landingSettings['landing_sales_url'] ?? '#' }}">{{ $landingSettings['landing_sales_label'] ?? 'Contact Sales' }}</a><span class="util-sep">|</span><a href="{{ url('/superadmin/login') }}">Super Admin</a></div></div></div>
    <nav class="navbar" id="mainNav"><div class="nav-wrap"><a href="{{ route('landing') }}" class="nav-logo"><div class="nav-logo-box"><i class="bi bi-mortarboard-fill"></i></div><span class="nav-logo-name">{{ str_replace($brandAccent, '', $brandName) }}<em>{{ $brandAccent }}</em></span></a><ul class="nav-links"><li><a href="{{ route('landing.features') }}">Features</a></li><li><a href="{{ route('landing.modules') }}">Modules</a></li><li><a href="{{ route('landing.plans') }}">Pricing</a></li><li><a href="{{ route('landing') }}#how-it-works">How It Works</a></li><li><a class="active" href="{{ route('landing.contact') }}">Contact</a></li></ul><div class="nav-btns"><a href="{{ url('/login') }}" class="btn-ghost">School Login</a><a href="{{ route('landing') }}#register" class="btn-solid">Register Free</a></div></div></nav>

    <header class="contact-hero">
        <span class="shape dot s1"></span><span class="shape ring s2"></span><span class="shape square s3"></span>
        <div class="container hero-inner">
            <div>
                <div class="eyebrow">CUSTOMER SUPPORT</div>
                <h1>Contact Our Team</h1>
                <p>Talk to us about demos, pricing, onboarding, school setup, data migration, or technical support. We will route your message to the right person.</p>
            </div>
            <aside class="support-menu">
                <div class="message-card"><i class="bi bi-headset"></i><div><strong>Support</strong><span>Login, setup and technical help</span></div></div>
                <div class="message-card"><i class="bi bi-calendar-check"></i><div><strong>Demo</strong><span>Book a guided product walkthrough</span></div></div>
                <div class="message-card"><i class="bi bi-chat-dots"></i><div><strong>Sales</strong><span>Plans, pricing and onboarding</span></div></div>
            </aside>
        </div>
    </header>

    <main class="contact-main">
        <div class="container">
            <div class="center">
                <div class="eyebrow">CUSTOMER SERVICES</div>
                <h2>Reach us by phone, email, or the contact form.</h2>
                <p>Send the details once and our team can follow up with the right context.</p>
            </div>
            <div class="contact-grid">
                <div class="info-grid">
                    <article class="info-card"><i class="bi bi-telephone-fill"></i><h3>Phone</h3><p>+977-9800000000<br>Sunday to Friday, 8 AM - 5 PM</p></article>
                    <article class="info-card"><i class="bi bi-envelope-fill"></i><h3>Email</h3><p><a href="mailto:support@yoursaas.test">support@yoursaas.test</a><br><a href="mailto:sales@yoursaas.test">sales@yoursaas.test</a></p></article>
                    <article class="info-card"><i class="bi bi-geo-alt-fill"></i><h3>Location</h3><p>Nepal<br>Remote onboarding available for schools across the country.</p></article>
                </div>
                <section class="form-card">
                    @if(session('contact_success'))<div class="alert-ok">{{ session('contact_success') }}</div>@endif
                    @if($errors->any())<div class="alert-err">Please check the form and try again.</div>@endif
                    <form method="POST" action="{{ route('central.contact.store') }}" class="form-grid">@csrf
                        <div class="field"><label>Name</label><input name="name" value="{{ old('name') }}" required></div>
                        <div class="field"><label>Phone</label><input name="phone" value="{{ old('phone') }}" required></div>
                        <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
                        <div class="field"><label>School Name</label><input name="school_name" value="{{ old('school_name') }}"></div>
                        <div class="field full"><label>Message</label><textarea name="message" required>{{ old('message') }}</textarea></div>
                        <div class="field full"><button class="btn-solid" type="submit">Send Message</button></div>
                    </form>
                </section>
            </div>
        </div>
    </main>

    @if($footer)
    <footer class="footer"><div class="container"><div class="ft-grid"><div><div class="ft-brand">{{ str_replace($brandAccent, '', $brandName) }}<em>{{ $brandAccent }}</em></div><div class="ft-tagline">{{ $footer?->subtitle ?? '' }}</div><div class="ft-socials">@foreach(['facebook','twitter-x','linkedin','youtube'] as $s)<a href="#" class="ft-soc"><i class="bi bi-{{ $s }}"></i></a>@endforeach</div></div>@foreach($footer?->items ?? [] as $group)<div><div class="ft-col-ttl">{{ $group['group'] ?? '' }}</div><ul class="ft-links">@foreach($group['links'] ?? [] as $link)<li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>@endforeach</ul></div>@endforeach</div><hr class="ft-divider"><div class="ft-bottom"><span>© {{ date('Y') }} {{ $brandName }}. All rights reserved. Built in Nepal.</span><span>Where schools find their flow.</span></div></div></footer>
    @endif
    <script>window.addEventListener('scroll',()=>document.getElementById('mainNav').classList.toggle('stuck',window.scrollY>20),{passive:true});</script>
</body>
</html>
