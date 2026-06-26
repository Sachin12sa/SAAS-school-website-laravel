@extends('tenant.website.academics.layout')
@section('title', $hero?->meta_title ?: 'Academics')

@section('page-style')
    .hero{position:relative;background:radial-gradient(900px 500px at 80% -10%,rgba(139,21,56,.45),transparent 60%),linear-gradient(135deg,var(--navy),var(--navy-2));color:#fff;padding:96px 0 104px;overflow:hidden}
    .hero .shape{position:absolute;border:2px solid rgba(255,255,255,.08);border-radius:18px}
    .hero .s1{width:220px;height:220px;right:6%;top:14%;transform:rotate(18deg)}
    .hero .s2{width:120px;height:120px;right:24%;bottom:8%;border-radius:50%}
    .hero .s3{width:90px;height:90px;left:7%;bottom:18%;background:rgba(239,35,60,.18);border:none}
    .hero h1{font-size:clamp(46px,8vw,96px);font-weight:900;text-transform:uppercase;color:#fff}
    .hero .sub{font-size:19px;font-weight:600;color:#fff;opacity:.92;margin-top:10px}
    .hero p{max-width:600px;color:rgba(255,255,255,.74);font-size:16px;margin:18px 0 30px}
    .two-col{display:grid;grid-template-columns:1.05fr .95fr;gap:46px;align-items:center}
    .grid-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
    .scard{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:22px;box-shadow:0 6px 18px rgba(7,26,47,.04)}
    .scard .ic{width:46px;height:46px;border-radius:12px;background:var(--soft);color:var(--maroon);display:grid;place-items:center;font-size:20px;margin-bottom:14px}
    .scard h3{font-size:16px;font-weight:800}.scard p{font-size:13.5px;color:var(--muted);margin-top:6px}
    .grp-label{font-size:13px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:var(--ink);margin:34px 0 18px;display:flex;align-items:center;gap:12px}
    .grp-label::after{content:'';flex:1;height:1px;background:var(--border)}
    .prog-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
    .pcard{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;transition:transform .2s,box-shadow .2s}
    .pcard:hover{transform:translateY(-4px);box-shadow:0 22px 44px -22px rgba(7,26,47,.35)}
    .pcard .top{height:150px}
    .pcard .body{padding:20px 22px 24px;display:flex;flex-direction:column;flex:1}
    .pcard .badge{align-self:flex-start;background:var(--soft);color:var(--maroon);font-size:12px;font-weight:800;padding:4px 11px;border-radius:999px;margin-bottom:12px}
    .pcard h3{font-size:21px;font-weight:900}
    .pcard p{font-size:14px;color:var(--muted);margin:10px 0 18px;flex:1}
    .partners{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
    .pncard{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:20px;text-align:center}
    .pncard .logo{height:64px;border-radius:10px;background:var(--soft);display:grid;place-items:center;color:var(--muted);font-weight:800;font-size:13px;margin-bottom:14px}
    .pncard h4{font-size:16px;font-weight:800}.pncard p{font-size:13px;color:var(--muted);margin-top:6px}
    .life-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
    .cta{background:radial-gradient(700px 380px at 15% 120%,rgba(139,21,56,.4),transparent 60%),var(--navy);color:#fff;text-align:center;padding:78px 0}
    .cta h2{font-size:clamp(26px,3.4vw,40px);font-weight:900;color:#fff;text-transform:uppercase}
    .cta p{color:rgba(255,255,255,.74);max-width:560px;margin:14px auto 28px;font-size:16px}
    @media(max-width:980px){.grid-cards,.partners,.life-grid{grid-template-columns:repeat(2,1fr)}.prog-grid{grid-template-columns:repeat(2,1fr)}.two-col{grid-template-columns:1fr}}
    @media(max-width:600px){.grid-cards,.partners,.life-grid,.prog-grid{grid-template-columns:1fr}}
@endsection

@section('academics-content')
    {{-- 1. HERO — the editable "programs" Page Hero (or its slide carousel) --}}
    @if(!empty($heroSlides) && $heroSlides->isNotEmpty())
        @include('tenant.website.templates.website.blocks.slider', ['sliders' => $heroSlides, 'minHeight' => $hero?->min_height ?: '68vh'])
    @else
    <section class="hero">
        <span class="shape s1"></span><span class="shape s2"></span><span class="shape s3"></span>
        @if($hero?->bgImageUrl())
            <div style="position:absolute;inset:0;z-index:0;background:url('{{ $hero->bgImageUrl() }}') center/cover;opacity:{{ $hero->safe_opacity }}"></div>
        @endif
        <div class="wrap" style="position:relative;z-index:1">
            <div class="eyebrow" style="color:#fff;opacity:.7">{{ $hero?->badge_text ?: $school['name'] }}</div>
            <h1>{{ $hero?->heading ?: 'Academics' }}</h1>
            <div class="sub">{{ $hero?->subheading ?: 'Learning pathways from Primary Level to +2 College' }}</div>
            <p>At {{ $school['name'] }}, learning is designed to build strong academic foundations, confidence, creativity, discipline, leadership, and readiness for the future.</p>
            <a href="{{ $hero?->primary_button_url ?: '#programs' }}" class="btn btn-red">{{ $hero?->primary_button_text ?: 'Explore Programs' }} <i class="bi bi-arrow-right"></i></a>
            @if($hero?->secondary_button_text)
                <a href="{{ $hero->secondary_button_url ?: '#' }}" class="btn btn-ghost" style="margin-left:10px">{{ $hero->secondary_button_text }}</a>
            @endif
        </div>
    </section>
    @endif

    {{-- 2. WELCOME --}}
    <section class="sec"><div class="wrap two-col">
        <div>
            <div class="eyebrow">Welcome</div>
            <h2 class="sec-title" style="margin-top:8px">Welcome to Academics at {{ \Illuminate\Support\Str::words($school['name'],1,'') }}</h2>
            <p class="sec-intro">{{ $school['name'] }} provides a balanced academic journey from Primary Level to +2 College. Our approach combines strong classroom learning with character development, technology, creativity, sports, music, leadership, and co-curricular growth.</p>
        </div>
        <div class="ph" style="min-height:300px"><i class="bi bi-image"></i>Academic Life Placeholder</div>
    </div></section>

    {{-- 3. ACADEMIC STRENGTHS --}}
    <section class="sec sec-snow"><div class="wrap">
        <div class="center"><div class="eyebrow">Why Us</div><h2 class="sec-title" style="margin-top:8px">Our Academic Strengths</h2></div>
        <div class="grid-cards" style="margin-top:36px">
            @foreach ([['bi-journal-bookmark','Strong Curriculum','A structured, balanced and future-ready curriculum.'],['bi-people','Experienced Faculty','Qualified, caring and dedicated teachers.'],['bi-laptop','Technology-Integrated Learning','Smart classrooms and digital learning tools.'],['bi-tools','Practical & Project-Based Learning','Hands-on projects that build real skills.'],['bi-check2-square','Regular Assessment','Continuous evaluation and timely feedback.'],['bi-chat-dots','Parent Communication','Strong school-home partnership.'],['bi-person-badge','Student Mentorship','Individual guidance for every learner.'],['bi-compass','Career Guidance','Support for confident future choices.']] as [$ic,$t,$d])
                <div class="scard"><div class="ic"><i class="bi {{ $ic }}"></i></div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
            @endforeach
        </div>
    </div></section>

    {{-- 4. EXPLORE PROGRAMS (dynamic) --}}
    <section class="sec" id="programs"><div class="wrap">
        <div class="center"><div class="eyebrow">Programs</div><h2 class="sec-title" style="margin-top:8px">Explore Our Programs</h2><p class="sec-intro">Choose the right learning pathway for your child.</p></div>

        @php $groups = [['School Level', $schoolPrograms], ['College Level', $collegePrograms]]; @endphp
        @foreach ($groups as [$label, $items])
            @if($items->isNotEmpty())
                <div class="grp-label">{{ $label }}</div>
                <div class="prog-grid">
                    @foreach ($items as $p)
                        <div class="pcard">
                            <div class="top ph" style="border-radius:0">
                                @if($p->coverUrl())<img src="{{ $p->coverUrl() }}" alt="{{ $p->name }}" style="width:100%;height:100%;object-fit:cover">@else<i class="bi bi-image"></i>{{ $p->name }}@endif
                            </div>
                            <div class="body">
                                @if($p->badge)<span class="badge">{{ $p->badge }}</span>@endif
                                <h3>{{ $p->name }}</h3>
                                <p>{{ $p->summary }}</p>
                                <a href="{{ route('academics.program', $p->slug) }}" class="btn btn-red" style="align-self:flex-start">Explore {{ $p->name }} <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div></section>

    {{-- 5. LEARNING PARTNERS (dynamic) --}}
    <section class="sec sec-snow" id="partners"><div class="wrap">
        <div class="center"><div class="eyebrow">Partners</div><h2 class="sec-title" style="margin-top:8px">Our Learning Partners</h2><p class="sec-intro">{{ $school['name'] }} works with trusted learning and activity partners to enrich academic, digital, creative, and co-curricular experiences.</p></div>
        @php $pgroups = [['Academic & Innovation Partners','academic'],['Co-Curricular Partner','co_curricular']]; @endphp
        @foreach ($pgroups as [$plabel,$pkey])
            @if(($partners[$pkey] ?? collect())->isNotEmpty())
                <div class="grp-label">{{ $plabel }}</div>
                <div class="partners">
                    @foreach ($partners[$pkey] as $pn)
                        <div class="pncard">
                            <div class="logo">@if($pn->logoUrl())<img src="{{ $pn->logoUrl() }}" alt="{{ $pn->name }}" style="max-height:48px">@else{{ $pn->name }}@endif</div>
                            <h4>{{ $pn->name }}</h4><p>{{ $pn->description }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div></section>

    {{-- 6. SCHOOL LIFE PREVIEW --}}
    <section class="sec"><div class="wrap">
        <div class="center"><div class="eyebrow">Student Life</div><h2 class="sec-title" style="margin-top:8px">Life Beyond Classrooms</h2></div>
        <div class="life-grid" style="margin-top:34px">
            @foreach (['Classroom Learning','STEM Activity','Digital Learning','Sports Activity','Music & Performing Arts','Student Projects','Assembly & Leadership','School Events'] as $i => $lbl)
                <div class="ph {{ $i % 2 ? 'alt' : '' }}" style="min-height:150px"><i class="bi bi-image"></i>{{ $lbl }}</div>
            @endforeach
        </div>
    </div></section>

    {{-- 7. ADMISSIONS CTA --}}
    <section class="cta"><div class="wrap">
        <div class="eyebrow" style="color:var(--red-2)">Admissions</div>
        <h2>Find the Right Academic Pathway</h2>
        <p>Discover the program that best supports your child's learning, growth, and future goals at {{ $school['name'] }}.</p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            <a href="{{ url('/contact') }}" class="btn btn-red">Apply Today</a>
            <a href="{{ url('/contact') }}" class="btn btn-ghost">Contact Admissions</a>
        </div>
    </div></section>
@endsection
