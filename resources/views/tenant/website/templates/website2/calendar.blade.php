@extends('tenant.website.templates.website2.layout')
@section('title', 'Academic Calendar — ' . ($settings['school_name'] ?? ''))

@section('content')

{{-- Hero --}}
<section class="plus-hero plus-hero-scene-aurora plus-hero-motion-reveal plus-hero-align-center" style="min-height:38vh">
    <div class="plus-hero-fallback"></div>
    <canvas class="plus-hero-canvas" id="plus-scene" aria-hidden="true"></canvas>
    <div class="plus-hero-content">
        <div class="plus-kicker reveal">Academic Calendar</div>
        <h1 class="reveal" style="font-size:clamp(2rem,5vw,3.8rem)">
            School <em class="plus-gradient">Calendar</em>
        </h1>
        <p class="plus-copy reveal" style="max-width:580px;margin:0 auto">
            Holidays, exams, events and important dates.
        </p>
    </div>
</section>

<div class="plus-container" style="padding-top:var(--plus-section-gap);padding-bottom:var(--plus-section-gap)">
    <div style="display:grid;grid-template-columns:1fr 280px;gap:48px;align-items:start" class="plus-calendar-layout">

        {{-- MAIN CALENDAR --}}
        <div>
            {{-- Month navigation --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem">
                <a href="{{ route('calendar.index', ['year' => $previous->year, 'month' => $previous->month]) }}"
                   class="plus-btn-secondary" style="padding:10px 20px;font-size:13px">
                    ← {{ $previous->format('M Y') }}
                </a>
                <h2 class="plus-heading" style="margin:0;font-size:2rem">{{ $current->format('F Y') }}</h2>
                <a href="{{ route('calendar.index', ['year' => $next->year, 'month' => $next->month]) }}"
                   class="plus-btn-secondary" style="padding:10px 20px;font-size:13px">
                    {{ $next->format('M Y') }} →
                </a>
            </div>

            {{-- Calendar grid --}}
            <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-radius:20px;overflow:hidden">
                <div style="display:grid;grid-template-columns:repeat(7,1fr);background:rgba(34,211,238,.12);text-align:center">
                    @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)
                        <div style="padding:12px 4px;font-size:11px;font-weight:700;letter-spacing:.08em;color:hsl(var(--plus-cyan));text-transform:uppercase">{{ $d }}</div>
                    @endforeach
                </div>
                @php
                    $today = now()->day;
                    $isCurrentMonth = ($year === now()->year && $month === now()->month);
                @endphp
                <div style="display:grid;grid-template-columns:repeat(7,1fr)">
                    @for($i = 0; $i < $firstDayOfWeek; $i++)
                        <div style="height:96px;border-bottom:1px solid rgba(255,255,255,.05);border-right:1px solid rgba(255,255,255,.05)"></div>
                    @endfor
                    @for($day = 1; $day <= $daysInMonth; $day++)
                        @php
                            $dayEvents  = $eventsByDay[$day] ?? collect();
                            $isToday    = $isCurrentMonth && $day === $today;
                            $hasHoliday = $dayEvents->where('is_holiday', true)->count() > 0;
                        @endphp
                        <div style="height:96px;border-bottom:1px solid rgba(255,255,255,.05);border-right:1px solid rgba(255,255,255,.05);padding:8px;
                                    {{ $isToday ? 'background:rgba(34,211,238,.1);' : ($hasHoliday ? 'background:rgba(34,197,94,.06);' : '') }}">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;font-size:13px;font-weight:600;margin-bottom:4px;
                                         {{ $isToday ? 'background:hsl(var(--plus-cyan));color:#0f172a;' : 'color:rgba(255,255,255,.75)' }}">
                                {{ $day }}
                            </span>
                            @foreach($dayEvents->take(2) as $event)
                                @php $color = $event->color ?? (\App\Models\CalendarEvent::CATEGORIES[$event->category]['color'] ?? '#64748b'); @endphp
                                <div style="font-size:10px;font-weight:600;padding:2px 6px;border-radius:4px;margin-bottom:2px;color:#fff;truncate:true;overflow:hidden;white-space:nowrap;background:{{ $color }}" title="{{ $event->title }}">
                                    {{ Str::limit($event->title, 14) }}
                                </div>
                            @endforeach
                            @if($dayEvents->count() > 2)
                                <span style="font-size:10px;color:rgba(255,255,255,.4)">+{{ $dayEvents->count() - 2 }}</span>
                            @endif
                        </div>
                    @endfor
                    @php $totalCells = $firstDayOfWeek + $daysInMonth; $remaining = (7 - ($totalCells % 7)) % 7; @endphp
                    @for($i = 0; $i < $remaining; $i++)
                        <div style="height:96px;border-bottom:1px solid rgba(255,255,255,.05);border-right:1px solid rgba(255,255,255,.05)"></div>
                    @endfor
                </div>
            </div>

            {{-- Events list --}}
            @if($events->count())
            <div style="margin-top:48px">
                <div class="plus-kicker">This Month</div>
                <h3 class="plus-heading" style="font-size:1.75rem;margin-bottom:24px">All Events</h3>
                <div style="display:flex;flex-direction:column;gap:12px">
                    @foreach($events as $event)
                    @php
                        $cat   = \App\Models\CalendarEvent::CATEGORIES[$event->category] ?? [];
                        $color = $event->color ?? ($cat['color'] ?? '#64748b');
                        $icon  = $cat['icon'] ?? 'bi-calendar-event';
                    @endphp
                    <div class="plus-card reveal" style="padding:20px 24px;display:flex;gap:16px;align-items:flex-start">
                        <div style="width:44px;height:44px;border-radius:12px;background:{{ $color }};display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            <i class="bi {{ $icon }}" style="color:#fff;font-size:18px"></i>
                        </div>
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                                <h4 style="font-weight:700;font-size:15px;color:#e2e8f0;margin:0">{{ $event->title }}</h4>
                                @if($event->is_holiday)
                                    <span style="font-size:10px;padding:2px 8px;border-radius:100px;background:rgba(34,197,94,.2);color:#4ade80;font-weight:700">Holiday</span>
                                @endif
                            </div>
                            <p style="font-size:12px;color:rgba(255,255,255,.45);margin:0">
                                {{ \Carbon\Carbon::parse($event->start_date)->format('D, d M Y') }}
                            </p>
                            @if($event->description)
                                <p style="font-size:13px;color:rgba(255,255,255,.6);margin-top:6px">{{ Str::limit($event->description, 100) }}</p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- SIDEBAR --}}
        <div style="position:sticky;top:100px">
            {{-- Upcoming --}}
            <div class="plus-card" style="padding:24px;margin-bottom:20px">
                <div class="plus-kicker" style="margin-bottom:16px">Upcoming 30 Days</div>
                @forelse($upcomingEvents as $event)
                @php $color = $event->color ?? (\App\Models\CalendarEvent::CATEGORIES[$event->category]['color'] ?? '#64748b'); @endphp
                <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid rgba(255,255,255,.06)">
                    <div style="text-align:center;flex-shrink:0;width:38px">
                        <div style="font-size:10px;font-weight:700;color:rgba(255,255,255,.4);text-transform:uppercase">{{ \Carbon\Carbon::parse($event->start_date)->format('M') }}</div>
                        <div style="font-size:22px;font-weight:800;line-height:1;color:{{ $color }}">{{ \Carbon\Carbon::parse($event->start_date)->format('j') }}</div>
                    </div>
                    <div>
                        <p style="font-size:13px;font-weight:600;color:#e2e8f0;margin:0">{{ $event->title }}</p>
                        <p style="font-size:11px;color:rgba(255,255,255,.4);margin:0">{{ \Carbon\Carbon::parse($event->start_date)->format('l') }}</p>
                    </div>
                </div>
                @empty
                <p style="font-size:13px;color:rgba(255,255,255,.4)">No events in next 30 days.</p>
                @endforelse
            </div>

            {{-- Holidays --}}
            @if($holidays->count())
            <div class="plus-card" style="padding:24px;border-color:rgba(34,197,94,.3)">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#4ade80;margin-bottom:14px">
                    <i class="bi bi-sun me-1"></i>Holidays
                </div>
                @foreach($holidays as $h)
                <div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid rgba(34,197,94,.1);align-items:center">
                    <span style="font-size:11px;font-weight:700;color:#4ade80;width:20px">{{ \Carbon\Carbon::parse($h->start_date)->format('j') }}</span>
                    <span style="font-size:13px;color:#e2e8f0">{{ $h->title }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script type="module">
import * as THREE from 'https://unpkg.com/three@0.160.0/build/three.module.js';
const canvas=document.getElementById('plus-scene');
if(canvas){
    const scene=new THREE.Scene(),camera=new THREE.PerspectiveCamera(55,innerWidth/innerHeight,.1,120),renderer=new THREE.WebGLRenderer({canvas,alpha:true,antialias:true});
    camera.position.set(0,0,7);renderer.setPixelRatio(Math.min(devicePixelRatio,2));
    const resize=()=>{renderer.setSize(innerWidth,innerHeight,false);camera.aspect=innerWidth/innerHeight;camera.updateProjectionMatrix()};addEventListener('resize',resize,{passive:true});resize();
    scene.add(new THREE.AmbientLight(0xffffff,.35));
    const orb=new THREE.Mesh(new THREE.IcosahedronGeometry(1.2,2),new THREE.MeshStandardMaterial({color:'#0ea5b8',emissive:'#22d3ee',emissiveIntensity:.3,roughness:.2,metalness:.7,transparent:true,opacity:.7}));scene.add(orb);
    const stars=new THREE.BufferGeometry(),count=800,arr=new Float32Array(count*3);for(let i=0;i<count;i++){arr[i*3]=(Math.random()-.5)*60;arr[i*3+1]=(Math.random()-.5)*36;arr[i*3+2]=(Math.random()-.5)*60}stars.setAttribute('position',new THREE.BufferAttribute(arr,3));scene.add(new THREE.Points(stars,new THREE.PointsMaterial({color:'#7dd3fc',size:.025,transparent:true,opacity:.7})));
    let t=0;const loop=()=>{t+=.008;orb.rotation.x=t*.4;orb.rotation.y=t*.5;renderer.render(scene,camera);requestAnimationFrame(loop)};loop();
}
</script>
@endpush
@endsection
