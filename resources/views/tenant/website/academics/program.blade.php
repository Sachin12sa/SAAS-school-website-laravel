@extends('tenant.website.academics.layout')
@section('title', $program->name)

@section('page-style')
    .phero{position:relative;background:radial-gradient(800px 420px at 82% -20%,rgba(139,21,56,.4),transparent 60%),linear-gradient(135deg,var(--navy),var(--navy-2));color:#fff;padding:70px 0 78px;overflow:hidden}
    .phero .shape{position:absolute;border:2px solid rgba(255,255,255,.08);border-radius:18px;width:170px;height:170px;right:7%;top:18%;transform:rotate(16deg)}
    .phero h1{font-size:clamp(34px,6vw,64px);font-weight:900;text-transform:uppercase;color:#fff}
    .phero .badge{display:inline-block;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);color:#fff;font-weight:700;font-size:14px;padding:6px 16px;border-radius:999px;margin-top:14px}
    /* tab nav */
    .ptabs{position:sticky;top:66px;z-index:30;background:var(--white);border-bottom:1px solid var(--border)}
    .ptabs .wrap{display:flex;align-items:center;gap:6px;height:60px;overflow-x:auto}
    .ptabs .navbtn{width:40px;height:40px;border-radius:10px;border:1px solid var(--border);display:grid;place-items:center;color:var(--ink);flex-shrink:0}
    .ptabs .navbtn:hover{border-color:var(--maroon);color:var(--maroon)}
    .ptabs .tab{flex-shrink:0;padding:9px 16px;border-radius:10px;font-weight:800;font-size:13px;letter-spacing:.03em;text-transform:uppercase;color:var(--muted);border:1px solid transparent;white-space:nowrap}
    .ptabs .tab:hover{color:var(--ink);background:var(--snow)}
    .ptabs .tab.active{background:var(--maroon);color:#fff}
    .ptabs .spacer{flex:1}
    .feat-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
    .feat{background:var(--white);border:1px solid var(--border);border-radius:13px;padding:18px;text-align:center}
    .feat .ic{width:42px;height:42px;border-radius:11px;background:var(--soft);color:var(--maroon);display:grid;place-items:center;margin:0 auto 10px;font-size:18px}
    .feat h4{font-size:14px;font-weight:800}
    .struct-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .struct{background:var(--white);border:1px solid var(--border);border-radius:13px;padding:20px}
    .struct .n{font-size:13px;font-weight:900;color:var(--maroon)}.struct h4{font-size:16px;font-weight:800;margin:6px 0 4px}.struct p{font-size:13px;color:var(--muted)}
    .tt{width:100%;border-collapse:collapse;border:1px solid var(--border);border-radius:12px;overflow:hidden;font-size:14px}
    .tt th{background:var(--navy);color:#fff;text-align:left;padding:12px 16px;font-size:12px;text-transform:uppercase;letter-spacing:.05em}
    .tt td{padding:12px 16px;border-top:1px solid var(--border);color:var(--ink)}
    .tt tr:nth-child(even) td{background:var(--snow)}
    .tt td:first-child{font-weight:700}
    .acc{border:1px solid var(--border);border-radius:12px;overflow:hidden}
    .acc details{border-top:1px solid var(--border)}.acc details:first-child{border-top:none}
    .acc summary{padding:15px 18px;font-weight:700;cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;color:var(--ink)}
    .acc summary::-webkit-details-marker{display:none}
    .acc summary .pl{color:var(--maroon);font-size:20px;transition:transform .2s}
    .acc details[open] summary .pl{transform:rotate(45deg)}
    .acc .ac-body{padding:0 18px 16px;color:var(--muted);font-size:14px}
    .gal-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
    .gal{position:relative;border-radius:12px;overflow:hidden;aspect-ratio:4/3}
    .gal img{width:100%;height:100%;object-fit:cover}
    .vid-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
    .vid{background:var(--white);border:1px solid var(--border);border-radius:14px;overflow:hidden}
    .vid .scr{position:relative;aspect-ratio:16/9}
    .vid .play{position:absolute;inset:0;display:grid;place-items:center}
    .vid .play span{width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,.9);display:grid;place-items:center;color:var(--maroon);font-size:24px}
    .vid .meta{padding:15px 17px}.vid .meta h4{font-size:15px;font-weight:800}.vid .meta p{font-size:13px;color:var(--muted);margin-top:4px}
    @media(max-width:980px){.feat-grid{grid-template-columns:repeat(3,1fr)}.struct-grid,.vid-grid{grid-template-columns:repeat(2,1fr)}.gal-grid{grid-template-columns:repeat(3,1fr)}}
    @media(max-width:600px){.feat-grid,.struct-grid,.gal-grid,.vid-grid{grid-template-columns:1fr 1fr}}
@endsection

@section('academics-content')
@php
    $prev = $program->previous(); $next = $program->next();
    $isCollege = $program->level_group === 'college';
    $content = $program->content ?? [];
    $subjects = $content['subjects'] ?? [];
    $features = $content['feature_cards'] ?? ['Caring Guidance','Strong Foundation','Practical Learning','Confidence Building','Future Readiness'];
    $academicsIntro = $content['academics_intro'] ?? 'Our academic program combines structured classroom teaching, practical learning, regular assessment, project work, reading, writing, digital learning, and individual student support. Students are encouraged to ask questions, think independently, and build confidence.';
    $academicStructure = $content['academic_structure'] ?? [
        ['title' => 'Core Curriculum', 'description' => 'Structured subject teaching aligned to the level.'],
        ['title' => 'Guided Practice', 'description' => 'Daily practice with teacher support.'],
        ['title' => 'Project-Based Learning', 'description' => 'Real projects that apply knowledge.'],
        ['title' => 'Individual Support', 'description' => 'Mentoring tailored to each student.'],
        ['title' => 'Enrichment Activities', 'description' => 'Clubs, arts, sports and exposure.'],
        ['title' => 'Assessment & Feedback', 'description' => 'Continuous evaluation and feedback.'],
    ];
    $timetable = $content['timetable'] ?? collect($isCollege
        ? ['Morning Assembly / Mentoring','Period 1','Period 2','Practical / Lab / Tutorial','Break','Period 3','Period 4','Project / Presentation / Career Session','Counseling / Club / Enrichment']
        : ['Morning Assembly','Period 1','Period 2','Short Break','Period 3','Period 4','Lunch Break','Period 5','Period 6','Co-Curricular / Club Activity','Departure'])
        ->map(fn ($session) => [
            'session' => $session,
            'focus' => str_contains($session, 'Break') || str_contains($session, 'Lunch') ? 'Rest & refresh' : (str_contains($session, 'Assembly') ? 'Reflection & announcements' : 'Structured learning'),
        ])->all();
    $coIntro = $content['co_curricular_intro'] ?? 'Co-curricular activities at '.$school['name'].' help students build confidence, teamwork, creativity, discipline, leadership, and social responsibility.';
    $coActivities = $content['co_curricular_activities'] ?? ['Sports','Music','Arts & Creativity','Clubs & Houses','Leadership Activities','Community Service','Competitions & Events','Play-Based Learning'];
    $sports = $content['sports'] ?? ['Football','Basketball','Volleyball','Athletics','Table Tennis','Indoor Games'];
    $music = $content['music'] ?? ['Vocal Music','Instrumental Practice','School Performances','Cultural Programs','Assembly Performances'];
    $customSections = collect($content['custom_sections'] ?? [])
        ->filter(fn ($section) => ($section['is_visible'] ?? true) && (($section['tab'] ?? 'welcome') === $tab))
        ->sortBy('sort_order')
        ->values();
@endphp

{{-- HERO --}}
<section class="phero">
    <span class="shape"></span>
    <div class="wrap">
        <div class="eyebrow" style="color:#fff;opacity:.65">Academics</div>
        <h1>{{ $program->name }}</h1>
        @if($program->badge)<span class="badge">{{ $program->badge }}</span>@endif
    </div>
</section>

{{-- TAB NAV --}}
<nav class="ptabs"><div class="wrap">
    <a href="{{ route('academics.landing') }}" class="navbtn" title="Academics Home"><i class="bi bi-house-door-fill"></i></a>
    @foreach (\App\Models\CmsProgram::TABS as $key => $label)
        <a href="{{ $key === 'welcome' ? route('academics.program', $program->slug) : route('academics.program.tab', [$program->slug, $key]) }}"
           class="tab {{ $tab === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
    <span class="spacer"></span>
    @if($prev)<a href="{{ route('academics.program.tab', [$prev->slug, $tab]) }}" class="navbtn" title="{{ $prev->name }}"><i class="bi bi-chevron-left"></i></a>@endif
    @if($next)<a href="{{ route('academics.program.tab', [$next->slug, $tab]) }}" class="navbtn" title="{{ $next->name }}"><i class="bi bi-chevron-right"></i></a>@endif
</div></nav>

@if($tab === 'welcome')
    <section class="sec"><div class="wrap two-col" style="display:grid;grid-template-columns:1.05fr .95fr;gap:46px;align-items:center">
        <div>
            <div class="eyebrow">Welcome</div>
            <h2 class="sec-title" style="margin-top:8px">Welcome to {{ $program->name }}</h2>
            <p class="sec-intro">{{ $program->welcome_intro ?: $program->summary }}</p>
        </div>
        <div class="ph" style="min-height:280px">
            @if($program->coverUrl())
                <img src="{{ $program->coverUrl() }}" alt="{{ $program->name }}" style="width:100%;height:100%;object-fit:cover">
            @else
                <i class="bi bi-image"></i>Program Life Placeholder
            @endif
        </div>
    </div></section>
    <section class="sec sec-snow"><div class="wrap">
        <div class="center"><div class="eyebrow">What We Offer</div><h2 class="sec-title" style="margin-top:8px">Program Highlights</h2></div>
        <div class="feat-grid" style="margin-top:32px">
            @foreach ($features as $f)<div class="feat"><div class="ic"><i class="bi bi-stars"></i></div><h4>{{ $f }}</h4></div>@endforeach
        </div>
    </div></section>

@elseif($tab === 'academics')
    <section class="sec"><div class="wrap">
        <div class="eyebrow">Curriculum</div><h2 class="sec-title" style="margin-top:8px">Learning at {{ \Illuminate\Support\Str::words($school['name'],1,'') }}</h2>
        <p class="sec-intro">{{ $academicsIntro }}</p>
        <h3 class="sec-title" style="font-size:24px;margin:44px 0 18px">Academic Structure</h3>
        <div class="struct-grid">
            @foreach ($academicStructure as $i => $item)
                <div class="struct"><div class="n">0{{ $i+1 }}</div><h4>{{ $item['title'] ?? '' }}</h4><p>{{ $item['description'] ?? '' }}</p></div>
            @endforeach
        </div>
        <h3 class="sec-title" style="font-size:24px;margin:48px 0 18px">Period Timetable</h3>
        <table class="tt"><thead><tr><th style="width:46%">Session</th><th>Focus</th></tr></thead><tbody>
            @foreach ($timetable as $row)<tr><td>{{ $row['session'] ?? '' }}</td><td style="color:var(--muted)">{{ $row['focus'] ?? '' }}</td></tr>@endforeach
        </tbody></table>
        @if(!empty($subjects))
            <h3 class="sec-title" style="font-size:24px;margin:48px 0 18px">Subjects</h3>
            <div class="acc">
                @foreach ($subjects as $s)
                    @php $sT = is_array($s) ? ($s['title'] ?? '') : $s; $sD = is_array($s) ? ($s['description'] ?? '') : ''; $sI = is_array($s) ? ($s['image'] ?? null) : null; @endphp
                    <details><summary>{{ $sT }} <span class="pl">+</span></summary><div class="ac-body">
                        @if($sI)<img src="{{ url('storage/'.$sI) }}" alt="{{ $sT }}" style="max-height:120px;border-radius:8px;margin-bottom:8px">@endif
                        {{ $sD ?: 'Taught with structured lessons, practice, and assessment appropriate to '.$program->name.'.' }}
                    </div></details>
                @endforeach
            </div>
        @endif
        @if(($partners['academic'] ?? collect())->isNotEmpty())
            <h3 class="sec-title" style="font-size:24px;margin:48px 0 18px">Academic &amp; Innovation Partners</h3>
            <div class="partners" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px">
                @foreach ($partners['academic'] as $pn)<div class="pncard" style="background:var(--white);border:1px solid var(--border);border-radius:14px;padding:20px;text-align:center"><div class="logo" style="height:56px;border-radius:10px;background:var(--soft);display:grid;place-items:center;color:var(--muted);font-weight:800;font-size:13px;margin-bottom:12px">{{ $pn->name }}</div><h4 style="font-size:15px;font-weight:800">{{ $pn->name }}</h4><p style="font-size:12.5px;color:var(--muted);margin-top:5px">{{ $pn->description }}</p></div>@endforeach
            </div>
        @endif
    </div></section>

@elseif($tab === 'co-curricular')
    <section class="sec"><div class="wrap">
        <div class="eyebrow">Beyond Academics</div><h2 class="sec-title" style="margin-top:8px">Co-Curricular Life</h2>
        <p class="sec-intro">{{ $coIntro }}</p>
        <div class="grid-cards" style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:32px">
            @foreach ($coActivities as $i => $c)
                @php
                    $cTitle = is_array($c) ? ($c['title'] ?? '') : $c;
                    $cDesc  = is_array($c) ? ($c['description'] ?? '') : '';
                    $cImg   = is_array($c) ? ($c['image'] ?? null) : null;
                @endphp
                @if($cImg)
                    <div style="position:relative;min-height:150px;border-radius:14px;overflow:hidden;display:flex;align-items:flex-end;background:var(--navy)">
                        <img src="{{ url('storage/'.$cImg) }}" alt="{{ $cTitle }}" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.85">
                        <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(7,23,46,.9),rgba(7,23,46,.1))"></div>
                        <div style="position:relative;padding:16px;z-index:1;color:#fff">
                            <strong style="display:block;font-size:15px">{{ $cTitle }}</strong>
                            @if($cDesc)<span style="font-size:12px;opacity:.85">{{ $cDesc }}</span>@endif
                        </div>
                    </div>
                @else
                    <div class="ph {{ $i%2?'alt':'' }}" style="min-height:130px"><i class="bi bi-stars"></i>{{ $cTitle }}</div>
                @endif
            @endforeach
        </div>
    </div></section>
    <section class="sec sec-snow"><div class="wrap" style="display:grid;grid-template-columns:1fr 1fr;gap:30px">
        @php
            $cardRow = function ($s) {
                $t = is_array($s) ? ($s['title'] ?? '') : $s;
                $d = is_array($s) ? ($s['description'] ?? '') : '';
                $im = is_array($s) ? ($s['image'] ?? null) : null;
                return compact('t', 'd', 'im');
            };
        @endphp
        <div><h3 class="sec-title" style="font-size:22px">Sports</h3>
            <div style="margin-top:14px;display:grid;gap:10px">
                @foreach ($sports as $s)@php $r = $cardRow($s); @endphp
                    <div style="display:flex;align-items:center;gap:12px">
                        @if($r['im'])<img src="{{ url('storage/'.$r['im']) }}" alt="{{ $r['t'] }}" style="width:54px;height:54px;object-fit:cover;border-radius:10px;flex-shrink:0">@else<i class="bi bi-dot" style="color:var(--maroon)"></i>@endif
                        <div><strong>{{ $r['t'] }}</strong>@if($r['d'])<div style="font-size:13px;color:var(--muted)">{{ $r['d'] }}</div>@endif</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div><h3 class="sec-title" style="font-size:22px">Music</h3>
            <div style="margin-top:14px;display:grid;gap:10px">
                @foreach ($music as $s)@php $r = $cardRow($s); @endphp
                    <div style="display:flex;align-items:center;gap:12px">
                        @if($r['im'])<img src="{{ url('storage/'.$r['im']) }}" alt="{{ $r['t'] }}" style="width:54px;height:54px;object-fit:cover;border-radius:10px;flex-shrink:0">@else<i class="bi bi-dot" style="color:var(--maroon)"></i>@endif
                        <div><strong>{{ $r['t'] }}</strong>@if($r['d'])<div style="font-size:13px;color:var(--muted)">{{ $r['d'] }}</div>@endif</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div></section>
    @if(($partners['co_curricular'] ?? collect())->isNotEmpty())
        <section class="sec"><div class="wrap center"><div class="eyebrow">Partner</div><h2 class="sec-title" style="margin-top:8px">Co-Curricular Partner</h2>
            @foreach ($partners['co_curricular'] as $pn)<div style="max-width:520px;margin:24px auto 0;background:var(--navy);color:#fff;border-radius:16px;padding:30px"><h3 style="color:#fff;font-size:22px">{{ $pn->name }}</h3><p style="color:rgba(255,255,255,.75);margin-top:10px">{{ $pn->description }}</p></div>@endforeach
        </div></section>
    @endif

@elseif($tab === 'gallery')
    <section class="sec"><div class="wrap">
        <div class="eyebrow">Gallery</div><h2 class="sec-title" style="margin-top:8px">Photo Gallery</h2>
        <p class="sec-intro">Explore moments from classroom learning, activities, events, sports, music, and student projects.</p>
        @php $photos = $galleries->flatMap->photos; @endphp
        <div class="gal-grid" style="margin-top:30px">
            @forelse ($photos as $img)
                <div class="gal"><img src="{{ $img->imageUrl() }}" alt="{{ $img->caption }}"></div>
            @empty
                @foreach (['Classroom Learning','STEM Project','Computer Lab','Sports Day','Music Program','Art Activity','Club Activity','Field Visit','Award Ceremony','Student Presentation','Science Exhibition','Cultural Program'] as $i => $lbl)
                    <div class="gal ph {{ $i%2?'alt':'' }}"><i class="bi bi-image"></i>{{ $lbl }}</div>
                @endforeach
            @endforelse
        </div>
    </div></section>

@elseif($tab === 'video')
    <section class="sec"><div class="wrap">
        <div class="eyebrow">Video</div><h2 class="sec-title" style="margin-top:8px">Video Gallery</h2>
        @php $videos = $galleries->flatMap->videos; @endphp
        <div class="vid-grid" style="margin-top:30px">
            @forelse ($videos as $v)
                <a href="{{ $v->video_url }}" target="_blank" class="vid"><div class="scr ph"><div class="play"><span><i class="bi bi-play-fill"></i></span></div></div><div class="meta"><h4>{{ $v->caption ?: 'Program Video' }}</h4></div></a>
            @empty
                @foreach (['Welcome to the Program','A Day at School','Classroom Learning','Sports and Co-Curricular Life','Music and Cultural Activities','Student Projects','Parent Orientation','Program Highlights'] as $i => $lbl)
                    <div class="vid"><div class="scr ph {{ $i%2?'alt':'' }}"><div class="play"><span><i class="bi bi-play-fill"></i></span></div></div><div class="meta"><h4>{{ $lbl }}</h4><p>Video placeholder — add a real video later.</p></div></div>
                @endforeach
            @endforelse
        </div>
    </div></section>
@endif

@foreach($customSections as $section)
    <section class="sec {{ $loop->even ? 'sec-snow' : '' }}">
        <div class="wrap">
            @if(!empty($section['subtitle']))<div class="eyebrow">{{ $section['subtitle'] }}</div>@endif
            @if(!empty($section['title']))<h2 class="sec-title" style="margin-top:8px">{{ $section['title'] }}</h2>@endif
            @if(!empty($section['content']))
                <div class="sec-intro" style="max-width:860px">{!! nl2br(e($section['content'])) !!}</div>
            @endif
            @if(!empty($section['button_text']) && !empty($section['button_url']))
                <a href="{{ $section['button_url'] }}" class="btn btn-red" style="margin-top:24px">{{ $section['button_text'] }} <i class="bi bi-arrow-right"></i></a>
            @endif
        </div>
    </section>
@endforeach
@endsection
