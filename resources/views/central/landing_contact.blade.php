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
    @include('central.partials.landing-seo', [
        'seoTitle' => 'Contact Sales | ' . $brandName,
        'seoDescription' => 'Contact Shikshara to discuss AI school management software, school ERP setup, pricing, onboarding and support.',
        'seoUrl' => route('landing.contact'),
    ])
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root{{ '{' }}{!! \App\Support\LandingTheme::cssVariables($landingTheme) !!}}*{box-sizing:border-box;margin:0;padding:0}body{font-family:Inter,system-ui,sans-serif;background:var(--warm);color:var(--text);line-height:1.6}.container{max-width:1200px;margin:0 auto;padding:0 24px}/* navbar styles now in central/partials/landing-nav.blade.php */.contact-hero{position:relative;min-height:470px;overflow:hidden;background:#fff}.contact-hero::after{content:'';position:absolute;right:-8%;top:-46%;width:64%;height:112%;background:linear-gradient(140deg,var(--navy),var(--orange));border-bottom-left-radius:58% 45%;z-index:1}.hero-inner{position:relative;z-index:2;display:grid;grid-template-columns:1fr .8fr;gap:60px;align-items:center;padding:92px 24px 84px}.eyebrow{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.12em;color:var(--orange);margin-bottom:12px}.contact-hero h1{font-size:clamp(42px,6vw,70px);line-height:1;color:var(--navy);letter-spacing:-.04em;margin-bottom:20px}.contact-hero p{font-size:20px;color:var(--muted);max-width:620px}.support-menu{background:#fff;border-radius:12px;padding:26px;box-shadow:0 28px 70px rgba(31,111,91,.16);display:grid;gap:18px}.support-menu h3{color:var(--navy);font-size:20px}.support-menu p{font-size:15px;color:var(--muted)}.shape{position:absolute;z-index:2;opacity:.42;animation:floatShape 10s ease-in-out infinite}.dot{width:10px;height:10px;border-radius:50%;background:var(--orange)}.ring{width:28px;height:28px;border:4px solid var(--border);border-radius:50%}.square{width:20px;height:20px;border:3px solid var(--orange-lt);transform:rotate(34deg)}.s1{left:14%;bottom:18%}.s2{left:42%;top:12%}.s3{right:14%;top:30%}@keyframes floatShape{50%{transform:translate3d(20px,-22px,0) rotate(26deg)}}.contact-main{padding:80px 0}.center{text-align:center;max-width:820px;margin:0 auto 42px}.center h2{font-size:42px;line-height:1.1;color:var(--navy);margin-bottom:12px}.center p{font-size:18px;color:var(--muted)}.contact-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:24px}.info-grid{display:grid;gap:16px}.info-card,.form-card{background:#fff;border:1px solid color-mix(in srgb,var(--navy) 12%,transparent);border-radius:12px;padding:24px;box-shadow:0 16px 46px rgba(31,111,91,.06)}.info-card i{width:44px;height:44px;border-radius:12px;background:var(--orange-lt);color:var(--navy);display:inline-grid;place-items:center;font-size:22px;margin-bottom:14px}.info-card h3{font-size:20px;color:var(--navy);margin-bottom:6px}.info-card p,.info-card a{color:var(--muted);text-decoration:none}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:grid;gap:7px}.field.full{grid-column:1/-1}.field label{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--muted)}.field input,.field textarea{width:100%;border:1px solid var(--border);border-radius:8px;padding:12px 13px;font:inherit;background:#fff}.field textarea{min-height:140px;resize:vertical}.alert-ok{background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;border-radius:10px;padding:14px 16px;margin-bottom:18px;font-weight:600}.alert-err{background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;border-radius:10px;padding:14px 16px;margin-bottom:18px}.footer{background:var(--navy);padding:64px 0 32px;color:rgba(255,255,255,.75)}.ft-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:52px}.ft-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:-.025em;margin-bottom:10px}.ft-brand em{color:var(--orange);font-style:normal}.ft-tagline{font-size:14px;color:rgba(255,255,255,.5);line-height:1.65;margin-bottom:20px;max-width:270px}.ft-socials{display:flex;gap:8px}.ft-soc{width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.65);text-decoration:none}.ft-col-ttl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.9);margin-bottom:16px}.ft-links{list-style:none}.ft-links li{margin-bottom:10px}.ft-links a{font-size:14px;color:rgba(255,255,255,.55);text-decoration:none}.ft-divider{border:none;border-top:1px solid rgba(255,255,255,.1);margin-bottom:24px}.ft-bottom{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:rgba(255,255,255,.35)}@media(max-width:900px){.contact-hero::after{width:100%;height:48%;top:0;right:0;border-bottom-left-radius:45% 22%;opacity:.22}.hero-inner,.contact-grid{grid-template-columns:1fr}.support-menu{margin-top:10px}.form-grid,.ft-grid{grid-template-columns:1fr}.nav-links{display:none}.ft-bottom{display:block;text-align:center}.util-bar .container{display:block}}
        .support-menu{position:relative;overflow:hidden;min-height:300px}.support-menu::before{content:'';position:absolute;inset:-35%;background:radial-gradient(circle,color-mix(in srgb,var(--navy) 10%,transparent) 0 3px,transparent 4px);background-size:48px 48px;animation:contactDrift 12s linear infinite}.support-menu>*{position:relative;z-index:2}.message-card{display:flex;align-items:center;gap:12px;border-radius:14px;padding:14px;background:var(--orange-lt);border:1px solid var(--border);margin-bottom:12px;animation:contactFloat 5.5s ease-in-out infinite}.message-card:nth-child(3){margin-left:38px;animation-delay:-1.5s}.message-card:nth-child(4){margin-left:14px;animation-delay:-3s}.message-card i{width:38px;height:38px;border-radius:10px;background:var(--navy);color:#fff;display:grid;place-items:center}.message-card strong{display:block;color:var(--navy)}.message-card span{display:block;color:var(--muted);font-size:12px;font-weight:700}@keyframes contactDrift{to{transform:translate3d(48px,48px,0)}}@keyframes contactFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
	    </style>
    <style>
        @media(max-width:640px){
            body{overflow-x:hidden}.container{padding:0 18px}.contact-hero{min-height:auto}.hero-inner{padding:56px 18px 48px;gap:24px}.contact-hero h1{font-size:clamp(34px,10vw,42px)}.contact-hero p{font-size:16px}.support-menu{min-height:auto;padding:20px}.message-card,.message-card:nth-child(3),.message-card:nth-child(4){margin-left:0}.contact-main{padding:56px 0}.center{text-align:left;margin-bottom:28px}.center h2{font-size:30px}.center p{font-size:16px}.info-card,.form-card{padding:20px}.field input,.field textarea{font-size:16px}.shape{display:none}
        }
    </style>
</head>
<body>
    @include('central.partials.landing-nav', ['navActive' => 'contact'])

    <header class="contact-hero">
        <span class="shape dot s1"></span><span class="shape ring s2"></span><span class="shape square s3"></span>
        <div class="container hero-inner">
            <div>
                <div class="eyebrow">{{ $contact['contact_eyebrow'] }}</div>
                <h1>{{ $contact['contact_title'] }}</h1>
                <p>{{ $contact['contact_intro'] }}</p>
            </div>
            <aside class="support-menu">
                <div class="message-card"><i class="bi bi-headset"></i><div><strong>{{ $contact['contact_card1_title'] }}</strong><span>{{ $contact['contact_card1_text'] }}</span></div></div>
                <div class="message-card"><i class="bi bi-calendar-check"></i><div><strong>{{ $contact['contact_card2_title'] }}</strong><span>{{ $contact['contact_card2_text'] }}</span></div></div>
                <div class="message-card"><i class="bi bi-chat-dots"></i><div><strong>{{ $contact['contact_card3_title'] }}</strong><span>{{ $contact['contact_card3_text'] }}</span></div></div>
            </aside>
        </div>
    </header>

    <main class="contact-main">
        <div class="container">
            <div class="center">
                <div class="eyebrow">{{ $contact['contact_services_eyebrow'] }}</div>
                <h2>{{ $contact['contact_services_title'] }}</h2>
                <p>{{ $contact['contact_services_text'] }}</p>
            </div>
            <div class="contact-grid">
                <div class="info-grid">
                    <article class="info-card"><i class="bi bi-telephone-fill"></i><h3>Phone</h3><p><a href="tel:{{ $contact['contact_phone'] }}">{{ $contact['contact_phone'] }}</a>@if($contact['contact_phone_hours'])<br>{{ $contact['contact_phone_hours'] }}@endif</p></article>
                    <article class="info-card"><i class="bi bi-envelope-fill"></i><h3>Email</h3><p><a href="mailto:{{ $contact['contact_email_primary'] }}">{{ $contact['contact_email_primary'] }}</a>@if($contact['contact_email_secondary'])<br><a href="mailto:{{ $contact['contact_email_secondary'] }}">{{ $contact['contact_email_secondary'] }}</a>@endif</p></article>
                    <article class="info-card"><i class="bi bi-geo-alt-fill"></i><h3>Location</h3><p>{{ $contact['contact_location'] }}@if($contact['contact_location_note'])<br>{{ $contact['contact_location_note'] }}@endif</p></article>
                </div>
                <section class="form-card">
                    @if(session('contact_success'))<div class="alert-ok">{{ session('contact_success') }}</div>@endif
                    @if($errors->any())<div class="alert-err">Please check the form and try again.</div>@endif
                    @if($contact['contact_form_note'])<p class="cp-form-note" style="font-size:14px;color:var(--muted);margin-bottom:16px">{{ $contact['contact_form_note'] }}</p>@endif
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

    @include('central.partials.landing-footer')
    <script>window.addEventListener('scroll',()=>document.getElementById('mainNav').classList.toggle('stuck',window.scrollY>20),{passive:true});</script>
</body>
</html>
