@extends('tenant.website.templates.website2.layout')
@php
    $hero = $homeHero;
    $managedBlocks = $blocks->isNotEmpty();
    if ($managedBlocks) {
        $blocks = $blocks
            ->groupBy('type')
            ->map(fn ($group) => $group->firstWhere('template_key', 'template_2') ?: $group->first())
            ->sortBy(fn ($block) => $block->display_order)
            ->values();
    }
    $about = $blocks->firstWhere('type', 'about_intro');
    $programBlock = $blocks->firstWhere('type', 'programs');
    $valuesBlock = $blocks->firstWhere('type', 'values');
    $legacyBlock = $blocks->firstWhere('type', 'legacy');
    $ctaBlock = $blocks->firstWhere('type', 'cta_banner');
    $programItems = ($programs ?? collect())->isNotEmpty()
        ? $programs->map(fn ($program) => [
            'title' => $program->name,
            'badge' => $program->badge,
            'description' => $program->summary,
            'url' => route('academics.program', $program->slug),
            'image' => $program->coverUrl(),
        ])->values()->all()
        : ($programBlock?->merged_extra['items'] ?? [
            ['title'=>'Primary Wing','badge'=>'Grade 1 - 5','description'=>'Foundation of curiosity, character and confidence.'],
            ['title'=>'Middle School','badge'=>'Grade 6 - 8','description'=>'Discovery through inquiry, arts and inner growth.'],
            ['title'=>'Senior Secondary','badge'=>'Grade 9 - 12','description'=>'Excellence with humility for university and life.'],
        ]);
    $programCount = min(count($programItems), 8);
    $timelineItems = $legacyBlock?->merged_extra['timeline'] ?? [
        ['year'=>'1992','text'=>'Founded with a vision of values-based education.'],
        ['year'=>'2001','text'=>'Expanded with senior school programs.'],
        ['year'=>'2010','text'=>'Recognized for holistic education.'],
        ['year'=>'2018','text'=>'Smart campus upgrades and digital classrooms.'],
    ];
    $valueItems = collect($valuesBlock?->merged_extra['items'] ?? [
        ['title'=>'Sathya'], ['title'=>'Dharma'], ['title'=>'Shanti'], ['title'=>'Prema'], ['title'=>'Ahimsa'],
    ])->take(5)->values();
    $galleryItems = collect();
    foreach ($galleries as $album) {
        if ($album->thumb_image) $galleryItems->push(['image' => url('storage/'.$album->thumb_image), 'caption' => $album->title]);
        foreach ($album->images->where('media_type', 'image')->filter(fn ($img) => !empty($img->image_path))->take(2) as $img) $galleryItems->push(['image' => url('storage/'.$img->image_path), 'caption' => $img->caption ?: $album->title]);
    }
    $galleryItems = $galleryItems->take(4)->values();
    $aboutImage = $about?->image_url ?: ($galleryItems[1]['image'] ?? null);
    $heroScene = $hero?->template_style ?: 'aurora';
    $heroMotion = $hero?->animation_style ?: 'reveal';
    $heroAlign = $hero?->text_align ?: 'center';
    $heroHeight = $hero?->min_height ?: '100vh';
    $heroImage = $hero?->bgImageUrl();
    $showHeroCanvas = ! $heroImage && in_array($heroScene, ['aurora', 'orbital', 'stellar'], true);
@endphp
@section('title', $hero?->meta_title ?? ($settings['school_name'] ?? tenant('name')))
@section('meta_description', $hero?->meta_description ?? $settings['meta_description'] ?? '')

@push('styles')
<style>
    .plus-program-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:28px;margin-top:76px}
    .plus-program-card{grid-column:span 4}
    .plus-program-count-1 .plus-program-card{grid-column:4 / span 6}
    .plus-program-count-2 .plus-program-card,.plus-program-count-4 .plus-program-card{grid-column:span 6}
    .plus-program-count-3 .plus-program-card:first-child{grid-column:5 / span 4}
    .plus-program-count-3 .plus-program-card:nth-child(n+2){grid-column:span 6}
    .plus-program-count-5 .plus-program-card:nth-child(-n+2){grid-column:span 6}
    .plus-program-count-5 .plus-program-card:nth-child(n+3){grid-column:span 4}
    .plus-program-count-7 .plus-program-card:nth-child(-n+4),.plus-program-count-8 .plus-program-card{grid-column:span 3}
    .plus-program-count-7 .plus-program-card:nth-child(n+5){grid-column:span 4}
    @media(max-width:980px){.plus-program-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.plus-program-card,.plus-program-count-1 .plus-program-card,.plus-program-count-2 .plus-program-card,.plus-program-count-3 .plus-program-card:first-child,.plus-program-count-3 .plus-program-card:nth-child(n+2),.plus-program-count-4 .plus-program-card,.plus-program-count-5 .plus-program-card:nth-child(-n+2),.plus-program-count-5 .plus-program-card:nth-child(n+3),.plus-program-count-7 .plus-program-card:nth-child(-n+4),.plus-program-count-7 .plus-program-card:nth-child(n+5),.plus-program-count-8 .plus-program-card{grid-column:span 1}}
    @media(max-width:620px){.plus-program-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<section class="plus-hero plus-hero-scene-{{ $heroScene }} plus-hero-motion-{{ $heroMotion }} plus-hero-align-{{ $heroAlign }}" id="home" style="min-height:{{ $heroHeight }}">
    @if($heroImage)
        <div class="plus-hero-image" style="background-image:url('{{ $heroImage }}');opacity:{{ $hero->safe_opacity }}"></div>
    @endif
    <div class="plus-hero-fallback"></div>
    @if($showHeroCanvas)
        <canvas class="plus-hero-canvas" id="plus-scene" aria-hidden="true"></canvas>
    @endif
    @if(in_array($heroScene, ['orbital', 'stellar'], true))
        <div class="plus-hero-orbits" aria-hidden="true"><span></span><span></span><span></span></div>
    @endif
    <div class="plus-hero-content">
        <div class="plus-sanskrit reveal">सत्यं शिवं सुन्दरम्</div>
        <div class="plus-pill reveal"><span class="plus-dot"></span>{{ $hero?->badge_text ?: 'Premium Plus · Immersive Edition' }}</div>
        <h1 class="reveal">
            @php $words = explode(' ', $hero?->heading ?: 'Where Wisdom Awakens'); @endphp
            @foreach($words as $i => $word)
                <span @class(['plus-gradient' => $i === 1])>{{ $word }}</span>@if(!$loop->last)<br class="{{ $i === 0 ? '' : 'hidden' }}"> @endif
            @endforeach
        </h1>
        <p class="plus-copy reveal" style="max-width:680px;{{ $heroAlign === 'center' ? 'margin:0 auto' : 'margin:0' }}">{{ $hero?->subheading ?: 'A sacred space where children grow in knowledge, character and inner light — guided by timeless human values.' }}</p>
        <div class="plus-actions reveal">
            <a class="plus-btn" href="{{ $hero?->primary_button_url ?: route('admissions') }}">{{ $hero?->primary_button_text ?: 'Begin the Journey' }} →</a>
            <a class="plus-btn-secondary" href="{{ $hero?->secondary_button_url ?: '#about' }}">{{ $hero?->secondary_button_text ?: 'Virtual Tour' }}</a>
        </div>
    </div>
    <div class="plus-scroll">Scroll</div>
</section>

@if(!$managedBlocks)
    @php
        $renderBlocks = collect([
            (object)['type'=>'about_intro'], (object)['type'=>'programs'], (object)['type'=>'legacy'],
            (object)['type'=>'gallery_preview'], (object)['type'=>'values'], (object)['type'=>'cta_banner'],
        ]);
    @endphp
@else
    @php
        $renderBlocks = $blocks;
    @endphp
@endif

@foreach($renderBlocks as $homeBlock)
    @switch($homeBlock->type)
        @case('about_intro')
            <section class="plus-section" id="about">
                <div class="plus-container plus-about-grid">
                    <div class="reveal">
                        <div class="plus-kicker">{{ $about?->subtitle ?: 'About' }}</div>
                        <h2 class="plus-heading">{!! $about?->title ? e($about->title) : 'An institution where <em class="plus-gradient">light</em> meets learning.' !!}</h2>
                        <div class="plus-copy" style="margin-top:34px">{!! $about?->content ?: '<p>For three decades we have nurtured young minds in an environment where academic rigour walks hand in hand with character, compassion and culture.</p><p>Each child is honoured as a unique flame — kindled, never molded.</p>' !!}</div>
                    </div>
                    <div class="plus-frame reveal">@if($aboutImage)<img src="{{ $aboutImage }}" alt="{{ $about?->title ?: 'School campus' }}">@endif</div>
                </div>
            </section>
            @break
        @case('programs')
            <section class="plus-section" id="programs"><div class="plus-container"><div class="reveal" style="text-align:center"><div class="plus-kicker">Programmes</div><h2 class="plus-heading">{!! $programBlock?->title ?: 'A path for every <em class="plus-gradient">stage</em>' !!}</h2></div><div class="plus-program-grid plus-program-count-{{ $programCount }}">@foreach($programItems as $item)<a href="{{ $item['url'] ?? route('academics.landing') }}" class="plus-card plus-program-card reveal" data-tilt>@if(!empty($item['image']))<div class="plus-frame" style="margin:-38px -38px 28px;border-radius:22px 22px 0 0;border:0"><img src="{{ $item['image'] }}" alt="{{ $item['title'] ?? 'Program' }}" style="height:190px"></div>@else<div class="plus-icon">@include('tenant.website.templates.website2.partials.icon', ['name' => $loop->iteration === 1 ? 'book' : ($loop->iteration === 2 ? 'compass' : 'award')])</div>@endif<div class="plus-kicker" style="font-size:10px">{{ $item['badge'] ?? $item['grades'] ?? 'Program' }}</div><h3>{{ $item['title'] ?? '' }}</h3><p>{{ \Illuminate\Support\Str::limit($item['description'] ?? $item['desc'] ?? '', 140) }}</p></a>@endforeach</div></div></section>
            @break
        @case('legacy')
            <section class="plus-section" id="timeline"><div class="plus-container"><div class="reveal" style="text-align:center"><div class="plus-kicker">{{ $legacyBlock?->subtitle ?: 'Our Journey' }}</div><h2 class="plus-heading">{!! $legacyBlock?->title ?: 'Three decades of <em class="plus-gradient">light</em>' !!}</h2></div><div class="plus-timeline">@foreach($timelineItems as $item)<div class="plus-milestone reveal"><div class="plus-milestone-body"><div class="plus-year">{{ $item['year'] ?? '' }}</div><h3>{{ $item['title'] ?? ($loop->first ? 'Founded' : 'Milestone') }}</h3><p>{{ $item['description'] ?? $item['text'] ?? '' }}</p></div><div class="plus-node">@include('tenant.website.templates.website2.partials.icon', ['name' => 'sparkles'])</div><div class="plus-milestone-spacer"></div></div>@endforeach</div></div></section>
            @break
        @case('gallery_preview')
            @if($galleryItems->count())<section class="plus-section" id="gallery"><div class="plus-container"><div class="reveal" style="text-align:center"><div class="plus-kicker">{{ $blocks->firstWhere('type', 'gallery_preview')?->subtitle ?: 'Moments' }}</div><h2 class="plus-heading">{!! $blocks->firstWhere('type', 'gallery_preview')?->title ?: 'Life at <em class="plus-gradient">Sadan</em>' !!}</h2></div><div class="plus-gallery-grid">@foreach($galleryItems as $item)<a href="{{ route('gallery.index') }}" class="plus-gallery-item reveal {{ $loop->first || $loop->last ? 'tall' : '' }}"><img src="{{ $item['image'] }}" alt="{{ $item['caption'] }}"><div class="plus-gallery-caption"><small>Sadan</small><h3>{{ $item['caption'] }}</h3></div></a>@endforeach</div></div></section>@endif
            @break
        @case('values')
            <section class="plus-section"><div class="plus-container"><div class="reveal" style="text-align:center"><div class="plus-kicker">{{ $valuesBlock?->subtitle ?: 'Five Human Values' }}</div><h2 class="plus-heading">{!! $valuesBlock?->title ?: 'The <em class="plus-gradient">lotus</em> of character' !!}</h2></div><div class="plus-values-orbit"><div class="plus-values-center"><div>@include('tenant.website.templates.website2.partials.icon', ['name' => 'heart'])</div></div>@foreach($valueItems as $item)@php $angle = ($loop->index / max($valueItems->count(),1)) * 6.28318 - 1.5708; $r = 222; @endphp<div class="plus-value reveal" style="transform:translate(calc({{ cos($angle) * $r }}px - 50%), calc({{ sin($angle) * $r }}px - 50%))">{{ $item['title'] ?? $item['name'] ?? '' }}</div>@endforeach</div></div></section>
            @break
        @case('cta_banner')
            <section class="plus-cta reveal"><div class="font-sanskrit" style="color:hsl(var(--plus-cyan));font-size:20px">{{ $ctaBlock?->merged_extra['sanskrit'] ?? 'विद्यां ददाति विनयम्' }}</div><h2>{{ $ctaBlock?->title ?: 'Begin your child’s journey' }}</h2><p class="plus-copy" style="max-width:620px;margin:0 auto 38px">{{ $ctaBlock?->subtitle ?: 'Admissions are open. Visit our campus and feel the difference.' }}</p><a class="plus-btn" href="{{ $ctaBlock?->button_url ?: route('admissions') }}">☷ {{ $ctaBlock?->button_text ?: 'Schedule a Visit' }} →</a></section>
            @break
        @default
            @include('tenant.website.templates.website2.partials.section-block', ['block' => $homeBlock])
    @endswitch
@endforeach
@endsection

@push('scripts')
<script type="module">
import * as THREE from 'https://unpkg.com/three@0.160.0/build/three.module.js';
const canvas=document.getElementById('plus-scene');
if(canvas){
 const scene=new THREE.Scene(), camera=new THREE.PerspectiveCamera(55,innerWidth/innerHeight,.1,120), renderer=new THREE.WebGLRenderer({canvas,alpha:true,antialias:true});
 camera.position.set(0,0,7); renderer.setPixelRatio(Math.min(devicePixelRatio,2));
 const resize=()=>{renderer.setSize(innerWidth,innerHeight,false);camera.aspect=innerWidth/innerHeight;camera.updateProjectionMatrix()}; addEventListener('resize',resize,{passive:true}); resize();
 scene.add(new THREE.AmbientLight(0xffffff,.45)); [['#22d3ee',5,5,5,2],['#a855f7',-5,-3,-2,1.5],['#10b981',0,0,5,1]].forEach(l=>{const p=new THREE.PointLight(l[0],l[4]);p.position.set(l[1],l[2],l[3]);scene.add(p)});
 const orb=new THREE.Mesh(new THREE.IcosahedronGeometry(1.75,3),new THREE.MeshStandardMaterial({color:'#0ea5b8',emissive:'#22d3ee',emissiveIntensity:.38,roughness:.18,metalness:.72,transparent:true,opacity:.82}));scene.add(orb);
 const knot=new THREE.Mesh(new THREE.TorusKnotGeometry(3.1,.035,260,12),new THREE.MeshBasicMaterial({color:'#7dd3fc',transparent:true,opacity:.48}));scene.add(knot);
 for(let i=0;i<5;i++){const ring=new THREE.Mesh(new THREE.TorusGeometry(3+i*.55,.012,8,180),new THREE.MeshBasicMaterial({color:i%2?'#10b981':'#22d3ee',transparent:true,opacity:.42-i*.045}));ring.rotation.x=Math.PI/2+i*.12;ring.rotation.z=i*Math.PI/6;scene.add(ring)}
 [[3.7,1.5,-1,'#10b981',.55],[-3.4,-1.4,0,'#a855f7',.7],[2.8,-2.2,1,'#22d3ee',.5],[-3,2,-.5,'#22d3ee',.46]].forEach(c=>{const m=new THREE.Mesh(new THREE.OctahedronGeometry(c[4]),new THREE.MeshStandardMaterial({color:c[3],emissive:c[3],emissiveIntensity:.55,roughness:.08,metalness:.35,transparent:true,opacity:.82}));m.position.set(c[0],c[1],c[2]);scene.add(m)});
 const stars=new THREE.BufferGeometry(), count=1200, arr=new Float32Array(count*3); for(let i=0;i<count;i++){arr[i*3]=(Math.random()-.5)*70;arr[i*3+1]=(Math.random()-.5)*42;arr[i*3+2]=(Math.random()-.5)*70} stars.setAttribute('position',new THREE.BufferAttribute(arr,3)); scene.add(new THREE.Points(stars,new THREE.PointsMaterial({color:'#7dd3fc',size:.025,transparent:true,opacity:.85})));
 let t=0; const loop=()=>{t+=.01;orb.rotation.x=t*.42;orb.rotation.y=t*.55;knot.rotation.x=t*.12;knot.rotation.z=t*.2;scene.children.forEach((o,i)=>{if(o.geometry?.type==='TorusGeometry')o.rotation.z+=.0015*(i+1); if(o.geometry?.type==='OctahedronGeometry'){o.rotation.x+=.006;o.rotation.y+=.008;o.position.y+=Math.sin(t+i)*.002}});renderer.render(scene,camera);requestAnimationFrame(loop)};loop();
}
</script>
@endpush
