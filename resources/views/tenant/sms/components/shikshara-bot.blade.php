@php
    use Illuminate\Support\Facades\Auth;

    $botUser     = Auth::user();
    $userType    = (int) ($botUser?->user_type ?? 0);
    $userName    = $botUser?->name ?? '';
    $schoolName  = \App\Models\SiteSetting::get('school_name', 'School');
    $askUrl      = route('shikshara.ask');
    $historyKey  = 'shikshara_history_' . ($botUser?->id ?? '');
    $history     = session($historyKey, []);

    $planModel   = tenant()->planModel();
    $roleColumn  = match ($userType) {
        1 => 'admin_limit', 2 => 'teacher_limit',
        3 => 'student_limit', 4 => 'parents_limit',
        default => 'staff_limit',
    };
    $msgLimit = $planModel !== null ? (int) ($planModel->$roleColumn ?? 0) : 5;
    $rlKey    = 'shikshara_rl_' . tenant('id') . '_' . ($botUser?->id ?? '') . '_' . now()->toDateString();
    $msgUsed  = (int) session($rlKey, 0);
    $msgLeft  = max(0, $msgLimit - $msgUsed);

    $suggestions = match ($userType) {
        2 => ["Who is absent in my class today?", "What homework is pending review?", "What is the leave process?"],
        3 => ["What fees do I owe?", "What's my attendance this month?", "What homework is due?"],
        4 => ["What fees does my child owe?", "What is my child's attendance?", "What is the exam schedule?"],
        default => ["Give me today's school summary", "What is today's attendance?", "What are outstanding fees?"],
    };
@endphp

@if($msgLimit !== 0)

{{-- ══════════════════════════════════════════════════════════════════════
     SHIKSHARA BOT — inline onclick for guaranteed click response
     Everything in one <div> appended directly before </body>
     ══════════════════════════════════════════════════════════════════════ --}}

<style>
/* Hard-scoped with #shk- prefix to avoid AdminLTE collision */
#shk-wrap{position:fixed!important;bottom:28px!important;right:28px!important;z-index:2147483647!important;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif!important;pointer-events:auto!important;}

/* ── Bubble ── */
#shk-btn{
    all:unset;
    display:flex!important;align-items:center!important;justify-content:center!important;
    width:74px!important;height:82px!important;
    border-radius:37px 37px 30px 30px!important;
    background:linear-gradient(160deg,#5b21b6,#4f46e5,#6d28d9)!important;
    cursor:pointer!important;
    box-shadow:0 8px 32px rgba(79,70,229,.55),0 2px 8px rgba(0,0,0,.25),inset 0 1px 0 rgba(255,255,255,.15)!important;
    position:relative!important;
    overflow:visible!important;
    transition:box-shadow .25s,transform .15s!important;
    -webkit-tap-highlight-color:transparent!important;
}
#shk-btn:hover{box-shadow:0 14px 44px rgba(79,70,229,.7),0 4px 14px rgba(0,0,0,.3),inset 0 1px 0 rgba(255,255,255,.2)!important;}
#shk-btn:active{transform:scale(.92)!important;}
#shk-ring{
    content:'';position:absolute;inset:-4px;
    border-radius:41px 41px 34px 34px;
    background:linear-gradient(160deg,rgba(99,102,241,.3),rgba(139,92,246,.3));
    animation:shkRingPulse 2.8s ease-in-out infinite;
    pointer-events:none;z-index:-1;
}
@keyframes shkRingPulse{0%,100%{transform:scale(1);opacity:.7}50%{transform:scale(1.08);opacity:.3}}

/* ── Robot SVG ── */
#shk-robot{display:flex;align-items:center;justify-content:center;pointer-events:none;}
#shk-svg{width:54px;height:64px;display:block;overflow:visible;filter:drop-shadow(0 3px 6px rgba(0,0,0,.28));animation:shkFloat 2.4s ease-in-out infinite;}
@keyframes shkFloat{0%,100%{transform:translateY(0) rotate(0deg)}25%{transform:translateY(-5px) rotate(-1.2deg)}75%{transform:translateY(-2px) rotate(1.2deg)}}
.shk-ant{animation:shkAnt 1.6s ease-in-out infinite;transform-box:fill-box;transform-origin:center;}
@keyframes shkAnt{0%,100%{opacity:1}50%{opacity:.3;filter:drop-shadow(0 0 5px #4ade80)}}
.shk-eye{animation:shkBlink 5s ease-in-out infinite;transform-box:fill-box;transform-origin:center;}
.shk-eye-r{animation-delay:.1s}
@keyframes shkBlink{0%,88%,100%{transform:scaleY(1)}94%{transform:scaleY(.07)}}
.shk-led{animation:shkLed 2s ease-in-out infinite;transform-box:fill-box;transform-origin:center;}
@keyframes shkLed{0%,100%{opacity:.7}50%{opacity:1;filter:drop-shadow(0 0 6px #818cf8)}}
#shk-btn:hover #shk-svg{animation:shkWalk .5s ease-in-out infinite!important;}
@keyframes shkWalk{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
#shk-btn:hover .shk-arm-l{animation:shkArmL .5s ease-in-out infinite alternate;}
#shk-btn:hover .shk-arm-r{animation:shkArmR .5s ease-in-out infinite alternate;}
@keyframes shkArmL{from{transform:rotate(-16deg)}to{transform:rotate(12deg)}}
@keyframes shkArmR{from{transform:rotate(16deg)}to{transform:rotate(-12deg)}}
#shk-btn:hover .shk-leg-l{animation:shkLegL .4s ease-in-out infinite;}
#shk-btn:hover .shk-leg-r{animation:shkLegR .4s ease-in-out infinite;}
@keyframes shkLegL{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
@keyframes shkLegR{0%,100%{transform:translateY(-6px)}50%{transform:translateY(0)}}
#shk-btn:active #shk-svg{animation:shkJump .35s cubic-bezier(.34,1.56,.64,1)!important;}
@keyframes shkJump{0%{transform:translateY(0)}40%{transform:translateY(-18px) scale(1.06)}100%{transform:translateY(0)}}
#shk-thinking #shk-svg{animation:shkThink .8s ease-in-out infinite alternate!important;}
@keyframes shkThink{from{transform:rotate(-5deg)}to{transform:rotate(5deg)}}
.shk-arm-l,.shk-arm-r,.shk-leg-l,.shk-leg-r{transform-box:fill-box;transform-origin:center top;}

/* ── Close X ── */
#shk-x{display:none;align-items:center;justify-content:center;pointer-events:none;}

/* ── Unread dot ── */
#shk-dot{display:none;position:absolute;top:5px;right:5px;width:13px;height:13px;background:#ef4444;border-radius:50%;border:2px solid #fff;}

/* ── Panel ── */
#shk-panel{
    display:none;
    flex-direction:column;
    position:absolute!important;
    bottom:96px!important;right:0!important;
    width:400px!important;max-height:580px!important;min-height:280px!important;
    background:#fff!important;
    border-radius:22px!important;
    overflow:hidden!important;
    box-shadow:0 28px 72px rgba(0,0,0,.22),0 6px 20px rgba(0,0,0,.12),0 0 0 1px rgba(79,70,229,.12)!important;
    z-index:2147483646!important;
}
.shk-open{animation:shkIn .28s cubic-bezier(.34,1.56,.64,1);}
@keyframes shkIn{from{opacity:0;transform:translateY(18px) scale(.94)}to{opacity:1;transform:translateY(0) scale(1)}}

/* ── Header ── */
#shk-hdr{
    display:flex;align-items:center;justify-content:space-between;
    padding:15px 18px;
    background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 60%,#5b21b6 100%);
    flex-shrink:0;position:relative;overflow:hidden;
}
#shk-hdr::before{content:'';position:absolute;top:-22px;right:-22px;width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.07);pointer-events:none;}
#shk-hdr-av{width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1.5px solid rgba(255,255,255,.28);box-shadow:0 2px 10px rgba(0,0,0,.22);}
#shk-hdr-left{display:flex;align-items:center;gap:12px;position:relative;z-index:1;}
.shk-hdr-ant{animation:shkAnt 1.6s ease-in-out infinite;}
#shk-hdr-name{color:#fff;font-weight:700;font-size:.95rem;letter-spacing:-.01em;}
#shk-hdr-status{display:flex;align-items:center;gap:5px;color:rgba(255,255,255,.78);font-size:.72rem;margin-top:1px;}
.shk-pulse{width:7px;height:7px;border-radius:50%;background:#4ade80;display:inline-block;animation:shkPulse 2s infinite;}
@keyframes shkPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.45;transform:scale(.75)}}
#shk-min{all:unset;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.22);border-radius:9px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;position:relative;z-index:1;}
#shk-min:hover{background:rgba(255,255,255,.3);}

/* ── Feed ── */
#shk-feed{flex:1;overflow-y:auto;padding:18px 16px;background:linear-gradient(180deg,#f4f4fd 0%,#f8f9fc 100%);display:flex;flex-direction:column;gap:12px;scroll-behavior:smooth;}
#shk-feed::-webkit-scrollbar{width:4px;}
#shk-feed::-webkit-scrollbar-thumb{background:#c7d2fe;border-radius:4px;}

/* ── Messages ── */
.shk-msg{display:flex!important;align-items:flex-end!important;gap:8px!important;animation:shkMsg .22s ease!important;}
@keyframes shkMsg{from{opacity:0;transform:translateY(9px)}to{opacity:1;transform:translateY(0)}}
.shk-bot{justify-content:flex-start!important;}
.shk-usr{justify-content:flex-end!important;}
.shk-av{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#4f46e5,#7c3aed);display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 2px 7px rgba(79,70,229,.32);}
.shk-bbl{max-width:80%;padding:11px 15px;font-size:.84rem;line-height:1.6;word-break:break-word;white-space:pre-wrap;}
.shk-bbl-bot{background:#fff;border:1px solid #e5e7eb;border-radius:18px 18px 18px 4px;color:#1f2937;box-shadow:0 1px 5px rgba(0,0,0,.07);}
.shk-bbl-usr{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:18px 18px 4px 18px;box-shadow:0 3px 12px rgba(79,70,229,.32);}
#shk-greet{display:none;margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid #e5e7eb;font-size:.84rem;line-height:1.55;color:#111827;}
#shk-greet strong{color:#4f46e5;}

/* Suggestion chips */
#shk-chips{display:flex;flex-direction:column;gap:6px;margin-top:5px;}
.shk-chip{all:unset;display:block;background:linear-gradient(135deg,#eef2ff,#f5f3ff);border:1px solid #c7d2fe;border-radius:11px;padding:7px 13px;font-size:.77rem;color:#4338ca;cursor:pointer;text-align:left;transition:all .15s;line-height:1.4;font-weight:500;width:100%;box-sizing:border-box!important;}
.shk-chip:hover{background:linear-gradient(135deg,#e0e7ff,#ede9fe);border-color:#818cf8;transform:translateX(4px);}

/* Typing */
.shk-dot{width:7px;height:7px;border-radius:50%;background:#c7d2fe;animation:shkBounce 1.2s ease-in-out infinite;display:inline-block;}
.shk-dot:nth-child(2){animation-delay:.18s;background:#a5b4fc;}
.shk-dot:nth-child(3){animation-delay:.36s;background:#818cf8;}
@keyframes shkBounce{0%,60%,100%{transform:translateY(0);opacity:.5}30%{transform:translateY(-7px);opacity:1}}

/* KB badge */
.shk-kb{display:inline-flex;align-items:center;gap:4px;font-size:.65rem;font-weight:600;color:#4338ca;background:#eef2ff;border:1px solid #c7d2fe;border-radius:6px;padding:2px 7px;margin-bottom:7px;}

/* ── Footer ── */
#shk-foot{padding:12px 14px 10px;border-top:1px solid #f0f0f8;background:#fff;flex-shrink:0;}
#shk-form{display:flex;gap:9px;align-items:center;}
#shk-inp{flex:1;border:1.5px solid #e5e7eb;border-radius:13px;padding:10px 14px;font-size:.84rem;color:#1f2937;outline:none;background:#f9fafb;font-family:inherit;transition:border-color .15s,box-shadow .15s;}
#shk-inp:focus{border-color:#818cf8;background:#fff;box-shadow:0 0 0 3px rgba(129,140,248,.14);}
#shk-snd{all:unset;width:42px;height:42px;border-radius:13px;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:transform .15s,box-shadow .15s;box-shadow:0 2px 10px rgba(79,70,229,.38);}
#shk-snd:hover{transform:scale(1.08);box-shadow:0 5px 16px rgba(79,70,229,.55);}
#shk-snd:disabled,#shk-snd[disabled]{opacity:.42;cursor:not-allowed;transform:none;box-shadow:none;}

/* Quota */
#shk-quota{display:flex;align-items:center;justify-content:center;gap:4px;font-size:.69rem;font-weight:500;margin:7px 0 3px;padding:4px 12px;border-radius:20px;}
.q-ok{color:#059669;background:#ecfdf5;}.q-low{color:#d97706;background:#fffbeb;}.q-crit{color:#dc2626;background:#fef2f2;animation:shkQBlink 1.8s infinite;}.q-empty{color:#9ca3af;background:#f3f4f6;}
@keyframes shkQBlink{0%,100%{opacity:1}50%{opacity:.5}}
#shk-powered{text-align:center;font-size:.65rem;color:#9ca3af;margin:4px 0 0;padding:0;}

/* Mobile */
@media(max-width:480px){
    #shk-wrap{bottom:18px!important;right:18px!important;}
    #shk-panel{width:calc(100vw - 36px)!important;max-height:74vh!important;}
}
</style>

<div id="shk-wrap">

    {{-- Bubble button — onclick inline for maximum compatibility --}}
    <button id="shk-btn" type="button"
            onclick="shkToggle()"
            aria-label="Open Shikshara AI"
            title="Chat with Shikshara AI">

        <div id="shk-ring"></div>

        {{-- Robot (shown when closed) --}}
        <div id="shk-robot">
            <svg id="shk-svg" viewBox="0 0 52 70" xmlns="http://www.w3.org/2000/svg">
                <line x1="26" y1="11" x2="26" y2="4" stroke="rgba(255,255,255,.75)" stroke-width="1.8" stroke-linecap="round"/>
                <circle class="shk-ant" cx="26" cy="3" r="3.5" fill="#4ade80"/>
                <rect x="8" y="11" width="36" height="26" rx="9" fill="rgba(255,255,255,.92)"/>
                <g class="shk-eye" style="transform-box:fill-box;transform-origin:center;">
                    <circle cx="19" cy="23" r="5.5" fill="#4f46e5"/>
                    <circle cx="21" cy="21" r="2.2" fill="white" opacity=".85"/>
                </g>
                <g class="shk-eye shk-eye-r" style="transform-box:fill-box;transform-origin:center;">
                    <circle cx="33" cy="23" r="5.5" fill="#4f46e5"/>
                    <circle cx="35" cy="21" r="2.2" fill="white" opacity=".85"/>
                </g>
                <path d="M18 31 Q26 38 34 31" stroke="#4f46e5" stroke-width="2" fill="none" stroke-linecap="round"/>
                <rect x="11" y="39" width="30" height="18" rx="6" fill="rgba(255,255,255,.72)"/>
                <circle class="shk-led" cx="26" cy="48" r="4" fill="#818cf8"/>
                <rect class="shk-arm-l" x="2"  y="41" width="9"  height="14" rx="4.5" fill="rgba(255,255,255,.6)"/>
                <rect class="shk-arm-r" x="41" y="41" width="9"  height="14" rx="4.5" fill="rgba(255,255,255,.6)"/>
                <rect class="shk-leg-l" x="14" y="58" width="10" height="12" rx="5"   fill="rgba(255,255,255,.65)"/>
                <rect class="shk-leg-r" x="28" y="58" width="10" height="12" rx="5"   fill="rgba(255,255,255,.65)"/>
            </svg>
        </div>

        {{-- Close X (shown when open) --}}
        <div id="shk-x">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white"
                 stroke-width="2.5" stroke-linecap="round">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </div>

        <span id="shk-dot"></span>
    </button>

    {{-- ── Chat Panel — hidden via inline style so JS .style.display beats everything ── --}}
    <div id="shk-panel" style="display:none;" aria-hidden="true">

        <div id="shk-hdr">
            <div id="shk-hdr-left">
                <div id="shk-hdr-av">
                    <svg viewBox="0 0 36 36" fill="none" width="30" height="30">
                        <line x1="18" y1="7" x2="18" y2="2" stroke="rgba(255,255,255,.7)" stroke-width="1.5" stroke-linecap="round"/>
                        <circle cx="18" cy="1.5" r="2" fill="#4ade80" class="shk-hdr-ant"/>
                        <rect x="4" y="7" width="28" height="20" rx="7" fill="rgba(255,255,255,.22)"/>
                        <circle cx="13" cy="16" r="3.5" fill="white" opacity=".9"/>
                        <circle cx="23" cy="16" r="3.5" fill="white" opacity=".9"/>
                        <circle cx="14" cy="14.5" r="1.4" fill="#4f46e5"/>
                        <circle cx="24" cy="14.5" r="1.4" fill="#4f46e5"/>
                        <path d="M13 22 Q18 26 23 22" stroke="rgba(255,255,255,.8)" stroke-width="1.5" fill="none" stroke-linecap="round"/>
                        <rect x="5" y="29" width="26" height="7" rx="3" fill="rgba(255,255,255,.18)"/>
                    </svg>
                </div>
                <div>
                    <div id="shk-hdr-name">Shikshara</div>
                    <div id="shk-hdr-status">
                        <span class="shk-pulse"></span> AI Assistant
                    </div>
                </div>
            </div>
            <button id="shk-min" type="button" onclick="shkClose()" title="Minimize">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white"
                     stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14"/></svg>
            </button>
        </div>

        <div id="shk-feed">
            {{-- Welcome + daily greeting --}}
            <div class="shk-msg shk-bot">
                <div class="shk-av">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                        <rect x="3" y="8" width="18" height="12" rx="3"/>
                        <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                        <circle cx="8" cy="13" r="1"/><circle cx="16" cy="13" r="1"/>
                    </svg>
                </div>
                <div class="shk-bbl shk-bbl-bot">
                    <div id="shk-greet"></div>
                    <div id="shk-chips">
                        @foreach($suggestions as $s)
                            <button type="button" class="shk-chip"
                                    onclick="shkChip(this)">{{ $s }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Session history --}}
            @foreach($history as $turn)
                @if($turn['role'] === 'user')
                    <div class="shk-msg shk-usr">
                        <div class="shk-bbl shk-bbl-usr">{{ $turn['content'] }}</div>
                    </div>
                @else
                    <div class="shk-msg shk-bot">
                        <div class="shk-av">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                                <rect x="3" y="8" width="18" height="12" rx="3"/>
                                <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                                <circle cx="8" cy="13" r="1"/><circle cx="16" cy="13" r="1"/>
                            </svg>
                        </div>
                        <div class="shk-bbl shk-bbl-bot">{{ $turn['content'] }}</div>
                    </div>
                @endif
            @endforeach

            {{-- Typing indicator --}}
            <div id="shk-typing" class="shk-msg shk-bot" style="display:none;">
                <div class="shk-av">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                        <rect x="3" y="8" width="18" height="12" rx="3"/>
                        <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                    </svg>
                </div>
                <div class="shk-bbl shk-bbl-bot" style="display:flex;align-items:center;gap:5px;padding:12px 16px;">
                    <span class="shk-dot"></span><span class="shk-dot"></span><span class="shk-dot"></span>
                </div>
            </div>
        </div>

        <div id="shk-foot">
            <form id="shk-form" onsubmit="shkSend(event)" autocomplete="off">
                @csrf
                <input id="shk-inp" type="text"
                       placeholder="{{ $msgLeft > 0 ? 'Ask Shikshara anything…' : 'Daily limit reached — resets at midnight' }}"
                       maxlength="500"
                       {{ $msgLeft <= 0 ? 'disabled' : '' }}>
                <button type="submit" id="shk-snd" {{ $msgLeft <= 0 ? 'disabled' : '' }}>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                </button>
            </form>

            <div id="shk-quota" class="{{ $msgLeft <= 0 ? 'q-empty' : ($msgLeft <= 3 ? 'q-crit' : ($msgLeft <= 7 ? 'q-low' : 'q-ok')) }}">
                @if($msgLeft <= 0)
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Daily limit reached · Resets at midnight
                @else
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span id="shk-left">{{ $msgLeft }}</span> of {{ $msgLimit }} messages left today
                @endif
            </div>
            <p id="shk-powered">Powered by <strong>Shikshara AI</strong> · {{ $schoolName }}</p>
        </div>

    </div>{{-- /#shk-panel --}}

</div>{{-- /#shk-wrap --}}

<script>
// ── Global shk* functions — NOT inside IIFE so onclick="" can call them ──────
var _shk = {
    open    : false,
    limit   : {{ $msgLimit }},
    left    : {{ $msgLeft }},
    url     : "{{ $askUrl }}",
    csrf    : "{{ csrf_token() }}",
    greetKey: "shk_hi_{{ tenant('id') }}_{{ $botUser?->id }}_" + (new Date().toISOString().split('T')[0]),
    userName: @json($userName)
};

/* ── Panel open ── */
function shkOpen() {
    var panel  = document.getElementById('shk-panel');
    var robot  = document.getElementById('shk-robot');
    var closeX = document.getElementById('shk-x');
    var dot    = document.getElementById('shk-dot');
    var inp    = document.getElementById('shk-inp');
    if (!panel) return;

    _shk.open = true;
    panel.style.display = 'flex';
    panel.classList.add('shk-open');
    panel.setAttribute('aria-hidden', 'false');

    if (robot)  robot.style.display  = 'none';
    if (closeX) closeX.style.display = 'flex';
    if (dot)    dot.style.display    = 'none';

    shkScrollBottom();
    setTimeout(function(){ if (inp) inp.focus(); }, 300);

    // Daily greeting once per day
    try {
        if (!localStorage.getItem(_shk.greetKey)) {
            localStorage.setItem(_shk.greetKey, '1');
            var g = document.getElementById('shk-greet');
            if (g) {
                var h = new Date().getHours();
                var tod = h < 12 ? '🌅 Good morning' : (h < 17 ? '☀️ Good afternoon' : '🌙 Good evening');
                g.innerHTML = '<strong>' + tod + ', ' + _shk.userName + '!</strong> How are you today?<br>How can I assist you?';
                g.style.display = 'block';
            }
        }
    } catch(e) {}
}

/* ── Panel close ── */
function shkClose() {
    var panel  = document.getElementById('shk-panel');
    var robot  = document.getElementById('shk-robot');
    var closeX = document.getElementById('shk-x');
    if (!panel) return;

    _shk.open = false;
    panel.style.display = 'none';
    panel.classList.remove('shk-open');
    panel.setAttribute('aria-hidden', 'true');

    if (robot)  robot.style.display  = 'flex';
    if (closeX) closeX.style.display = 'none';
}

/* ── Toggle ── */
function shkToggle() {
    if (_shk.open) { shkClose(); } else { shkOpen(); }
}

/* ── Suggestion chip click ── */
function shkChip(el) {
    var inp = document.getElementById('shk-inp');
    if (inp) inp.value = el.dataset.text || el.textContent;
    var chips = document.getElementById('shk-chips');
    if (chips) chips.remove();
    if (inp) inp.focus();
}

/* ── Form submit ── */
function shkSend(e) {
    if (e) e.preventDefault();
    var inp     = document.getElementById('shk-inp');
    var sendBtn = document.getElementById('shk-snd');
    var typing  = document.getElementById('shk-typing');
    var btn     = document.getElementById('shk-btn');
    var chips   = document.getElementById('shk-chips');

    var msg = inp ? inp.value.trim() : '';
    if (!msg || _shk.left <= 0) return;

    if (chips) chips.remove();

    shkAppendUser(msg);
    if (inp) inp.value = '';
    if (sendBtn) sendBtn.disabled = true;
    if (typing) typing.style.display = 'flex';
    if (btn) btn.classList.add('shk-thinking');
    shkScrollBottom();

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {content: _shk.csrf}).content;

    fetch(_shk.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ message: msg })
    })
    .then(function(r){ return r.json().then(function(j){ return {s:r.status,j:j}; }); })
    .then(function(d){
        if (typing) typing.style.display = 'none';
        if (btn) btn.classList.remove('shk-thinking');
        if (d.j.success) {
            shkAppendBot(d.j.reply, d.j.source === 'kb' ? d.j.kb_category : null);
            if (typeof d.j.messages_left === 'number') shkUpdateQuota(d.j.messages_left);
        } else {
            if (d.s === 429) shkUpdateQuota(0);
            shkAppendErr(d.j.error || 'Sorry, something went wrong. Please try again.');
        }
        if (_shk.left > 0) { if (sendBtn) sendBtn.disabled = false; if (inp) inp.focus(); }
        shkScrollBottom();
        if (!_shk.open) { var dt = document.getElementById('shk-dot'); if (dt) dt.style.display = 'block'; }
    })
    .catch(function(){
        if (typing) typing.style.display = 'none';
        if (btn) btn.classList.remove('shk-thinking');
        shkAppendErr('Network error. Please check your connection.');
        if (_shk.left > 0) { if (sendBtn) sendBtn.disabled = false; }
        shkScrollBottom();
    });
}

/* ── Quota ── */
function shkUpdateQuota(left) {
    _shk.left = left;
    var q = document.getElementById('shk-quota');
    var inp = document.getElementById('shk-inp');
    var snd = document.getElementById('shk-snd');
    if (!q) return;
    var clk = '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';
    var wrn = '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
    if (left <= 0) {
        q.className = 'q-empty'; q.innerHTML = wrn + ' Daily limit reached · Resets at midnight';
        if (inp) { inp.disabled = true; inp.placeholder = 'Daily limit reached — resets at midnight'; }
        if (snd) snd.disabled = true;
    } else {
        q.className = left <= 3 ? 'q-crit' : (left <= 7 ? 'q-low' : 'q-ok');
        q.innerHTML = clk + ' <span id="shk-left">' + left + '</span> of ' + _shk.limit + ' messages left today';
        if (inp) { inp.disabled = false; inp.placeholder = 'Ask Shikshara anything…'; }
        if (snd) snd.disabled = false;
    }
}

/* ── DOM helpers ── */
function shkEsc(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/\n/g,'<br>');
}
function shkScrollBottom() {
    var f = document.getElementById('shk-feed');
    if (f) requestAnimationFrame(function(){ f.scrollTop = f.scrollHeight; });
}
function shkAppendUser(text) {
    var f = document.getElementById('shk-feed');
    var t = document.getElementById('shk-typing');
    if (!f || !t) return;
    var el = document.createElement('div');
    el.className = 'shk-msg shk-usr';
    el.innerHTML = '<div class="shk-bbl shk-bbl-usr">' + shkEsc(text) + '</div>';
    f.insertBefore(el, t);
}
function shkAppendBot(text, kbCat) {
    var f = document.getElementById('shk-feed');
    var t = document.getElementById('shk-typing');
    if (!f || !t) return;
    var badge = kbCat ? '<div class="shk-kb">KB · ' + shkEsc(kbCat) + '</div>' : '';
    var el = document.createElement('div');
    el.className = 'shk-msg shk-bot';
    el.innerHTML = '<div class="shk-av"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round"><rect x="3" y="8" width="18" height="12" rx="3"/><path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/><circle cx="8" cy="13" r="1"/><circle cx="16" cy="13" r="1"/></svg></div><div class="shk-bbl shk-bbl-bot">' + badge + shkEsc(text) + '</div>';
    f.insertBefore(el, t);
}
function shkAppendErr(text) {
    var f = document.getElementById('shk-feed');
    var t = document.getElementById('shk-typing');
    if (!f || !t) return;
    var el = document.createElement('div');
    el.className = 'shk-msg shk-bot';
    el.innerHTML = '<div class="shk-bbl shk-bbl-bot" style="background:#fef2f2;border-color:#fecaca;color:#dc2626;">' + shkEsc(text) + '</div>';
    f.insertBefore(el, t);
}

shkScrollBottom();
</script>

@endif {{-- end @if($msgLimit !== 0) --}}
