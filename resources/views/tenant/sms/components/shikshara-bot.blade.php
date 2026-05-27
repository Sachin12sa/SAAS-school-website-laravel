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
<div id="shikshara-wrapper">

    {{-- ── Floating Robot Bubble ───────────────────────────────── --}}
    <button id="shikshara-bubble" aria-label="Open Shikshara AI" title="Chat with Shikshara">

        {{-- Robot character (shown when closed) --}}
        <div id="bubble-robot" class="shk-robot-wrap">
            <svg class="shk-robot-svg" viewBox="0 0 52 70" xmlns="http://www.w3.org/2000/svg">
                <!-- Antenna stem -->
                <line x1="26" y1="11" x2="26" y2="4"
                      stroke="rgba(255,255,255,.75)" stroke-width="1.8" stroke-linecap="round"/>
                <!-- Antenna ball -->
                <circle class="shk-ant-ball" cx="26" cy="3" r="3.5" fill="#4ade80"/>

                <!-- Head -->
                <rect class="shk-head-rect" x="8" y="11" width="36" height="26" rx="9"
                      fill="rgba(255,255,255,.92)"/>

                <!-- Eyes -->
                <g class="shk-eye-l" style="transform-box:fill-box;transform-origin:center;">
                    <circle cx="19" cy="23" r="5.5" fill="#4f46e5"/>
                    <circle cx="21" cy="21" r="2.2" fill="white" opacity=".85"/>
                </g>
                <g class="shk-eye-r" style="transform-box:fill-box;transform-origin:center;">
                    <circle cx="33" cy="23" r="5.5" fill="#4f46e5"/>
                    <circle cx="35" cy="21" r="2.2" fill="white" opacity=".85"/>
                </g>

                <!-- Smile -->
                <path d="M18 31 Q26 38 34 31" stroke="#4f46e5" stroke-width="2"
                      fill="none" stroke-linecap="round"/>

                <!-- Body -->
                <rect x="11" y="39" width="30" height="18" rx="6"
                      fill="rgba(255,255,255,.72)"/>
                <!-- Chest LED -->
                <circle class="shk-led" cx="26" cy="48" r="4" fill="#818cf8"/>

                <!-- Arms -->
                <rect class="shk-arm-l" x="2"  y="41" width="9"  height="14" rx="4.5"
                      fill="rgba(255,255,255,.6)" style="transform-box:fill-box;transform-origin:center top;"/>
                <rect class="shk-arm-r" x="41" y="41" width="9"  height="14" rx="4.5"
                      fill="rgba(255,255,255,.6)" style="transform-box:fill-box;transform-origin:center top;"/>

                <!-- Legs -->
                <rect class="shk-leg-l" x="14" y="58" width="10" height="12" rx="5"
                      fill="rgba(255,255,255,.65)" style="transform-box:fill-box;transform-origin:center top;"/>
                <rect class="shk-leg-r" x="28" y="58" width="10" height="12" rx="5"
                      fill="rgba(255,255,255,.65)" style="transform-box:fill-box;transform-origin:center top;"/>
            </svg>
        </div>

        {{-- Close X (shown when open) --}}
        <div id="bubble-close" class="shk-close-icon" style="display:none;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="white"
                 stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </div>

        {{-- Unread dot --}}
        <span id="shk-unread-dot" class="shk-unread" style="display:none;"></span>
    </button>

    {{-- ── Chat Panel ──────────────────────────────────────────── --}}
    <div id="shikshara-panel" class="shk-panel shk-panel-closed" aria-hidden="true">

        {{-- Header --}}
        <div class="shk-header">
            <div class="shk-hdr-left">
                {{-- Mini robot face --}}
                <div class="shk-hdr-avatar">
                    <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" width="28" height="28">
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
                    <div class="shk-hdr-name">Shikshara</div>
                    <div class="shk-hdr-status">
                        <span class="shk-status-pulse"></span> AI Assistant
                    </div>
                </div>
            </div>
            <button id="shk-minimize" class="shk-hdr-btn" title="Minimize">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="white"
                     stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14"/></svg>
            </button>
        </div>

        {{-- Feed --}}
        <div id="shk-feed" class="shk-feed">

            {{-- Static welcome (always shown, no re-append on re-open) --}}
            <div class="shk-msg shk-msg-bot" id="shk-welcome-msg">
                <div class="shk-bot-avatar">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                        <rect x="3" y="8" width="18" height="12" rx="3"/>
                        <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                        <circle cx="8" cy="13" r="1"/><circle cx="16" cy="13" r="1"/>
                    </svg>
                </div>
                <div class="shk-bubble shk-bubble-bot">
                    <div id="shk-daily-greeting" style="display:none;margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid #e5e7eb;">
                        {{-- Injected by JS once per day --}}
                    </div>
                    <div class="shk-suggestions" id="shk-suggestions">
                        @foreach($suggestions as $s)
                            <button class="shk-chip" data-text="{{ $s }}">{{ $s }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Session history --}}
            @foreach($history as $turn)
                @if($turn['role'] === 'user')
                    <div class="shk-msg shk-msg-user">
                        <div class="shk-bubble shk-bubble-user">{{ $turn['content'] }}</div>
                    </div>
                @else
                    <div class="shk-msg shk-msg-bot">
                        <div class="shk-bot-avatar">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                                <rect x="3" y="8" width="18" height="12" rx="3"/>
                                <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                                <circle cx="8" cy="13" r="1"/><circle cx="16" cy="13" r="1"/>
                            </svg>
                        </div>
                        <div class="shk-bubble shk-bubble-bot">{{ $turn['content'] }}</div>
                    </div>
                @endif
            @endforeach

            {{-- Typing indicator --}}
            <div id="shk-typing" class="shk-msg shk-msg-bot" style="display:none;">
                <div class="shk-bot-avatar">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                        <rect x="3" y="8" width="18" height="12" rx="3"/>
                        <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                    </svg>
                </div>
                <div class="shk-bubble shk-bubble-bot shk-typing-bubble">
                    <span class="shk-dot"></span>
                    <span class="shk-dot"></span>
                    <span class="shk-dot"></span>
                </div>
            </div>
        </div>

        {{-- Input area --}}
        <div class="shk-footer">
            <form id="shk-form" class="shk-form" autocomplete="off">
                @csrf
                <input id="shk-input" type="text"
                       placeholder="{{ $msgLeft > 0 ? 'Ask Shikshara anything…' : 'Daily limit reached — resets at midnight' }}"
                       maxlength="500"
                       {{ $msgLeft <= 0 ? 'disabled' : '' }}>
                <button type="submit" id="shk-send" {{ $msgLeft <= 0 ? 'disabled' : '' }}>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                </button>
            </form>

            <div id="shk-quota" class="shk-quota {{ $msgLeft <= 0 ? 'q-empty' : ($msgLeft <= 3 ? 'q-crit' : ($msgLeft <= 7 ? 'q-low' : 'q-ok')) }}">
                @if($msgLeft <= 0)
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Daily limit reached · Resets at midnight
                @else
                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span id="shk-left-count">{{ $msgLeft }}</span> of {{ $msgLimit }} messages left today
                @endif
            </div>
            <p class="shk-powered">Powered by <strong>VidyaSetu AI</strong> · {{ $schoolName }}</p>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════
     STYLES
     ════════════════════════════════════════ --}}
<style>
/* ── Wrapper ──────────────────────────────────────────────────────── */
#shikshara-wrapper {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 99999;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

/* ── Bubble button ────────────────────────────────────────────────── */
#shikshara-bubble {
    width: 64px;
    height: 72px;
    border-radius: 32px 32px 28px 28px;
    border: none;
    background: linear-gradient(160deg, #5b21b6, #4f46e5, #6d28d9);
    cursor: pointer;
    box-shadow:
        0 8px 32px rgba(79,70,229,.5),
        0 2px 8px rgba(0,0,0,.2),
        inset 0 1px 0 rgba(255,255,255,.15);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    outline: none;
    transition: box-shadow .25s, transform .15s;
    overflow: visible;
}
#shikshara-bubble::before {
    content: '';
    position: absolute;
    inset: -3px;
    border-radius: 35px 35px 31px 31px;
    background: linear-gradient(160deg,rgba(99,102,241,.35),rgba(139,92,246,.35));
    animation: shkRingPulse 2.8s ease-in-out infinite;
    z-index: -1;
}
@keyframes shkRingPulse {
    0%,100% { transform: scale(1);    opacity: .7; }
    50%      { transform: scale(1.08); opacity: .3; }
}
#shikshara-bubble:hover {
    box-shadow:
        0 12px 40px rgba(79,70,229,.65),
        0 4px 12px rgba(0,0,0,.25),
        inset 0 1px 0 rgba(255,255,255,.2);
}
#shikshara-bubble:active { transform: scale(.93); }

/* ── Unread badge ─────────────────────────────────────────────────── */
.shk-unread {
    position: absolute;
    top: 4px; right: 4px;
    width: 12px; height: 12px;
    background: #ef4444;
    border-radius: 50%;
    border: 2px solid white;
    animation: shkBadgePop .3s cubic-bezier(.34,1.56,.64,1);
}
@keyframes shkBadgePop {
    from { transform: scale(0); }
    to   { transform: scale(1); }
}

/* ── Robot SVG wrapper ────────────────────────────────────────────── */
.shk-robot-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
}

/* The whole robot floats up/down (idle bounce) */
.shk-robot-svg {
    width: 46px;
    height: 56px;
    animation: shkRobotFloat 2.4s ease-in-out infinite;
    overflow: visible;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,.2));
}
@keyframes shkRobotFloat {
    0%,100% { transform: translateY(0px) rotate(0deg);   }
    25%      { transform: translateY(-4px) rotate(-1deg); }
    75%      { transform: translateY(-2px) rotate(1deg);  }
}

/* Antenna ball glow */
.shk-ant-ball {
    animation: shkAntGlow 1.6s ease-in-out infinite;
    transform-box: fill-box;
    transform-origin: center;
}
@keyframes shkAntGlow {
    0%,100% { opacity:1; }
    50%      { opacity:.4; filter: drop-shadow(0 0 4px #4ade80); }
}

/* Eye blink */
.shk-eye-l, .shk-eye-r {
    animation: shkBlink 5s ease-in-out infinite;
}
.shk-eye-r { animation-delay: .08s; }
@keyframes shkBlink {
    0%,88%,100% { transform: scaleY(1); }
    94%          { transform: scaleY(.08); }
}

/* Chest LED pulse */
.shk-led {
    animation: shkLedPulse 2s ease-in-out infinite;
    transform-box: fill-box;
    transform-origin: center;
}
@keyframes shkLedPulse {
    0%,100% { opacity:.75; }
    50%      { opacity:1; filter: drop-shadow(0 0 5px #818cf8); }
}

/* Arms sway on hover */
#shikshara-bubble:hover .shk-arm-l {
    animation: shkArmL .5s ease-in-out infinite alternate;
}
#shikshara-bubble:hover .shk-arm-r {
    animation: shkArmR .5s ease-in-out infinite alternate;
}
@keyframes shkArmL {
    from { transform: rotate(-14deg); }
    to   { transform: rotate(10deg);  }
}
@keyframes shkArmR {
    from { transform: rotate(14deg);  }
    to   { transform: rotate(-10deg); }
}

/* Legs walk on hover */
#shikshara-bubble:hover .shk-robot-svg {
    animation: shkRobotWalk .5s ease-in-out infinite;
}
@keyframes shkRobotWalk {
    0%,100% { transform: translateY(0px); }
    50%      { transform: translateY(-6px); }
}
#shikshara-bubble:hover .shk-leg-l {
    animation: shkLegL .4s ease-in-out infinite;
}
#shikshara-bubble:hover .shk-leg-r {
    animation: shkLegR .4s ease-in-out infinite;
}
@keyframes shkLegL {
    0%,100% { transform: translateY(0px);  }
    50%      { transform: translateY(-5px); }
}
@keyframes shkLegR {
    0%,100% { transform: translateY(-5px); }
    50%      { transform: translateY(0px);  }
}

/* Jump on click */
#shikshara-bubble:active .shk-robot-svg {
    animation: shkJump .35s cubic-bezier(.34,1.56,.64,1);
}
@keyframes shkJump {
    0%   { transform: translateY(0); }
    40%  { transform: translateY(-14px) scale(1.05); }
    100% { transform: translateY(0);   }
}

/* Close icon */
.shk-close-icon {
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ── Panel ────────────────────────────────────────────────────────── */
.shk-panel-closed { display: none; }
.shk-panel-open {
    display: flex;
    flex-direction: column;
    position: absolute;
    bottom: 80px;
    right: 0;
    width: 370px;
    max-height: 560px;
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow:
        0 24px 64px rgba(0,0,0,.18),
        0 4px 16px rgba(0,0,0,.1),
        0 0 0 1px rgba(255,255,255,.1);
    animation: shkPanelIn .28s cubic-bezier(.34,1.56,.64,1);
}
@keyframes shkPanelIn {
    from { opacity:0; transform:translateY(16px) scale(.95); }
    to   { opacity:1; transform:translateY(0)    scale(1);   }
}

/* ── Header ───────────────────────────────────────────────────────── */
.shk-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 60%, #5b21b6 100%);
    flex-shrink: 0;
    position: relative;
    overflow: hidden;
}
.shk-header::before {
    content: '';
    position: absolute;
    top: -20px; right: -20px;
    width: 90px; height: 90px;
    border-radius: 50%;
    background: rgba(255,255,255,.07);
}
.shk-header::after {
    content: '';
    position: absolute;
    bottom: -30px; left: 30px;
    width: 60px; height: 60px;
    border-radius: 50%;
    background: rgba(255,255,255,.05);
}
.shk-hdr-left {
    display: flex;
    align-items: center;
    gap: 11px;
    position: relative;
    z-index: 1;
}
.shk-hdr-avatar {
    width: 40px; height: 40px;
    border-radius: 50%;
    background: rgba(255,255,255,.15);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: 1.5px solid rgba(255,255,255,.25);
    box-shadow: 0 2px 8px rgba(0,0,0,.2);
}
.shk-hdr-ant {
    animation: shkAntGlow 1.6s ease-in-out infinite;
}
.shk-hdr-name {
    color: #fff;
    font-weight: 700;
    font-size: .92rem;
    letter-spacing: -.01em;
}
.shk-hdr-status {
    display: flex;
    align-items: center;
    gap: 5px;
    color: rgba(255,255,255,.75);
    font-size: .7rem;
    margin-top: 1px;
}
.shk-status-pulse {
    width: 7px; height: 7px;
    border-radius: 50%;
    background: #4ade80;
    animation: shkPulse 2s infinite;
    display: inline-block;
}
@keyframes shkPulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:.5; transform:scale(.8); }
}
.shk-hdr-btn {
    background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 8px;
    width: 30px; height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background .15s;
    color: white;
    position: relative;
    z-index: 1;
}
.shk-hdr-btn:hover { background: rgba(255,255,255,.28); }

/* ── Feed ─────────────────────────────────────────────────────────── */
.shk-feed {
    flex: 1;
    overflow-y: auto;
    padding: 16px 14px;
    background: linear-gradient(180deg, #f4f4fd 0%, #f8f9fc 100%);
    display: flex;
    flex-direction: column;
    gap: 11px;
    scroll-behavior: smooth;
}
.shk-feed::-webkit-scrollbar { width: 4px; }
.shk-feed::-webkit-scrollbar-thumb { background: #c7d2fe; border-radius: 4px; }

/* ── Messages ─────────────────────────────────────────────────────── */
.shk-msg {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    animation: shkMsgIn .2s ease;
}
@keyframes shkMsgIn {
    from { opacity:0; transform:translateY(8px); }
    to   { opacity:1; transform:translateY(0);   }
}
.shk-msg-bot  { justify-content: flex-start; }
.shk-msg-user { justify-content: flex-end; }

.shk-bot-avatar {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(79,70,229,.3);
}

.shk-bubble {
    max-width: 80%;
    padding: 10px 14px;
    font-size: .83rem;
    line-height: 1.58;
    word-break: break-word;
    white-space: pre-wrap;
}
.shk-bubble-bot {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 16px 16px 16px 4px;
    color: #1f2937;
    box-shadow: 0 1px 4px rgba(0,0,0,.07);
}
.shk-bubble-user {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    border-radius: 16px 16px 4px 16px;
    box-shadow: 0 3px 10px rgba(79,70,229,.3);
}

/* ── Daily greeting (injected once/day) ───────────────────────────── */
#shk-daily-greeting {
    font-size: .84rem;
    line-height: 1.55;
    color: #111827;
}
#shk-daily-greeting strong { color: #4f46e5; }

/* ── Typing ───────────────────────────────────────────────────────── */
.shk-typing-bubble {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 12px 16px;
}
.shk-dot {
    width: 7px; height: 7px;
    border-radius: 50%;
    background: #c7d2fe;
    animation: shkBounce 1.2s ease-in-out infinite;
}
.shk-dot:nth-child(2) { animation-delay: .18s; background: #a5b4fc; }
.shk-dot:nth-child(3) { animation-delay: .36s; background: #818cf8; }
@keyframes shkBounce {
    0%,60%,100% { transform:translateY(0);    opacity:.5; }
    30%          { transform:translateY(-6px); opacity:1;  }
}

/* ── Suggestion chips ─────────────────────────────────────────────── */
.shk-suggestions {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin-top: 4px;
}
.shk-chip {
    background: linear-gradient(135deg, #eef2ff, #f5f3ff);
    border: 1px solid #c7d2fe;
    border-radius: 10px;
    padding: 6px 11px;
    font-size: .75rem;
    color: #4338ca;
    cursor: pointer;
    text-align: left;
    transition: all .15s;
    line-height: 1.35;
    font-weight: 500;
}
.shk-chip:hover {
    background: linear-gradient(135deg, #e0e7ff, #ede9fe);
    border-color: #818cf8;
    transform: translateX(3px);
}

/* ── KB badge ─────────────────────────────────────────────────────── */
.shk-kb-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: .64rem;
    font-weight: 600;
    color: #4338ca;
    background: #eef2ff;
    border: 1px solid #c7d2fe;
    border-radius: 6px;
    padding: 2px 7px;
    margin-bottom: 7px;
}

/* ── Footer ───────────────────────────────────────────────────────── */
.shk-footer {
    padding: 10px 12px 8px;
    border-top: 1px solid #f0f0f8;
    background: #fff;
    flex-shrink: 0;
}
.shk-form {
    display: flex;
    gap: 8px;
    align-items: center;
}
#shk-input {
    flex: 1;
    border: 1.5px solid #e5e7eb;
    border-radius: 12px;
    padding: 9px 13px;
    font-size: .82rem;
    color: #1f2937;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    background: #f9fafb;
}
#shk-input:focus {
    border-color: #818cf8;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(129,140,248,.12);
}
#shk-send {
    width: 38px; height: 38px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: transform .15s, box-shadow .15s;
    box-shadow: 0 2px 8px rgba(79,70,229,.35);
}
#shk-send:hover:not(:disabled) {
    transform: scale(1.07);
    box-shadow: 0 4px 14px rgba(79,70,229,.5);
}
#shk-send:disabled { opacity: .45; cursor: not-allowed; transform: none; box-shadow: none; }

/* ── Quota ────────────────────────────────────────────────────────── */
.shk-quota {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    font-size: .68rem;
    font-weight: 500;
    margin: 6px 0 2px;
    padding: 3px 10px;
    border-radius: 20px;
}
.q-ok    { color:#059669; background:#ecfdf5; }
.q-low   { color:#d97706; background:#fffbeb; }
.q-crit  { color:#dc2626; background:#fef2f2; animation:shkQuotaBlink 1.8s infinite; }
.q-empty { color:#9ca3af; background:#f3f4f6; }
@keyframes shkQuotaBlink {
    0%,100%{opacity:1;} 50%{opacity:.55;}
}
.shk-powered {
    text-align: center;
    font-size: .64rem;
    color: #9ca3af;
    margin: 3px 0 0;
}

/* ── Thinking animation on robot during AI call ───────────────────── */
.shk-thinking .shk-robot-svg {
    animation: shkThink .8s ease-in-out infinite alternate !important;
}
@keyframes shkThink {
    from { transform: rotate(-4deg); }
    to   { transform: rotate(4deg);  }
}

/* ── Mobile ───────────────────────────────────────────────────────── */
@media (max-width:480px) {
    #shikshara-wrapper { bottom:16px; right:16px; }
    .shk-panel-open { width: calc(100vw - 32px); max-height:72vh; }
}
</style>

{{-- ════════════════════════════════════════
     JAVASCRIPT
     ════════════════════════════════════════ --}}
<script>
(function () {
    const bubble     = document.getElementById('shikshara-bubble');
    const panel      = document.getElementById('shikshara-panel');
    const feed       = document.getElementById('shk-feed');
    const form       = document.getElementById('shk-form');
    const input      = document.getElementById('shk-input');
    const sendBtn    = document.getElementById('shk-send');
    const typingEl   = document.getElementById('shk-typing');
    const minimizeBtn= document.getElementById('shk-minimize');
    const bubbleRobot= document.getElementById('bubble-robot');
    const bubbleClose= document.getElementById('bubble-close');
    const unreadDot  = document.getElementById('shk-unread-dot');
    const quotaEl    = document.getElementById('shk-quota');
    const greetingEl = document.getElementById('shk-daily-greeting');

    const askUrl   = "{{ $askUrl }}";
    const csrf     = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";
    const msgLimit = {{ $msgLimit }};
    let msgsLeft   = {{ $msgLeft }};
    let isOpen     = false;

    // ── Daily greeting (once per day via localStorage) ─────────────
    const today     = new Date().toISOString().split('T')[0];
    const greetKey  = 'shk_hi_{{ tenant("id") }}_{{ $botUser?->id }}_' + today;
    const shouldGreet = !localStorage.getItem(greetKey);

    function buildDailyGreeting() {
        const hour  = new Date().getHours();
        const tod   = hour < 12 ? '🌅 Good morning' : hour < 17 ? '☀️ Good afternoon' : '🌙 Good evening';
        const name  = {{ json_encode($userName) }};
        return `<strong>${tod}, ${name}!</strong> How are you today?<br>How can I assist you?`;
    }

    // ── Toggle open / close ────────────────────────────────────────
    bubble.addEventListener('click', () => isOpen ? closePanel() : openPanel());
    minimizeBtn.addEventListener('click', closePanel);

    function openPanel() {
        isOpen = true;
        panel.className   = 'shk-panel shk-panel-open';
        panel.setAttribute('aria-hidden', 'false');
        bubbleRobot.style.display = 'none';
        bubbleClose.style.display = 'flex';
        unreadDot.style.display   = 'none';
        scrollBottom();
        setTimeout(() => input.focus(), 280);

        // Show daily greeting once per day
        if (shouldGreet && greetingEl) {
            localStorage.setItem(greetKey, '1');
            greetingEl.innerHTML = buildDailyGreeting();
            greetingEl.style.display = 'block';
            // Animate it in
            greetingEl.style.animation = 'shkMsgIn .35s ease';
        }
    }

    function closePanel() {
        isOpen = false;
        panel.className   = 'shk-panel shk-panel-closed';
        panel.setAttribute('aria-hidden', 'true');
        bubbleRobot.style.display = 'flex';
        bubbleClose.style.display = 'none';
    }

    // ── Suggestion chips ───────────────────────────────────────────
    document.querySelectorAll('.shk-chip').forEach(btn => {
        btn.addEventListener('click', () => {
            input.value = btn.dataset.text;
            document.getElementById('shk-suggestions')?.remove();
            greetingEl && (greetingEl.style.borderBottom = 'none');
            input.focus();
        });
    });

    // ── Submit ─────────────────────────────────────────────────────
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const msg = input.value.trim();
        if (!msg || msgsLeft <= 0) return;

        document.getElementById('shk-suggestions')?.remove();

        appendUser(msg);
        input.value = '';
        sendBtn.disabled = true;
        typingEl.style.display = 'flex';
        bubble.classList.add('shk-thinking');
        scrollBottom();

        try {
            const res  = await fetch(askUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept':       'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ message: msg }),
            });
            const json = await res.json();
            typingEl.style.display = 'none';
            bubble.classList.remove('shk-thinking');

            if (json.success) {
                appendBot(json.reply, json.source === 'kb' ? json.kb_category : null);
                if (typeof json.messages_left === 'number') updateQuota(json.messages_left);
            } else {
                if (res.status === 429) updateQuota(0);
                appendError(json.error || 'Sorry, something went wrong. Please try again.');
            }
        } catch (_) {
            typingEl.style.display = 'none';
            bubble.classList.remove('shk-thinking');
            appendError('Network error. Please check your connection.');
        }

        if (msgsLeft > 0) { sendBtn.disabled = false; input.focus(); }
        scrollBottom();
        if (!isOpen) unreadDot.style.display = 'block';
    });

    // ── Quota display ──────────────────────────────────────────────
    function updateQuota(left) {
        msgsLeft = left;
        if (!quotaEl) return;

        const clk = `<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`;
        const wrn = `<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`;

        quotaEl.className = 'shk-quota';
        if (left <= 0) {
            quotaEl.classList.add('q-empty');
            quotaEl.innerHTML = `${wrn} Daily limit reached · Resets at midnight`;
            input.disabled = sendBtn.disabled = true;
            input.placeholder = 'Daily limit reached — resets at midnight';
        } else {
            quotaEl.classList.add(left <= 3 ? 'q-crit' : left <= 7 ? 'q-low' : 'q-ok');
            quotaEl.innerHTML = `${clk} <span id="shk-left-count">${left}</span> of ${msgLimit} messages left today`;
            input.disabled = sendBtn.disabled = false;
            input.placeholder = 'Ask Shikshara anything…';
        }
    }

    // ── DOM helpers ────────────────────────────────────────────────
    function appendUser(text) {
        const el = document.createElement('div');
        el.className = 'shk-msg shk-msg-user';
        el.innerHTML = `<div class="shk-bubble shk-bubble-user">${esc(text)}</div>`;
        feed.insertBefore(el, typingEl);
    }

    function appendBot(text, kbCat) {
        const badge = kbCat
            ? `<div class="shk-kb-badge"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg> KB · ${esc(kbCat)}</div>`
            : '';
        const el = document.createElement('div');
        el.className = 'shk-msg shk-msg-bot';
        el.innerHTML = `
            <div class="shk-bot-avatar">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                    <rect x="3" y="8" width="18" height="12" rx="3"/>
                    <path d="M12 8V5"/><circle cx="12" cy="3.5" r="1.5"/>
                    <circle cx="8" cy="13" r="1"/><circle cx="16" cy="13" r="1"/>
                </svg>
            </div>
            <div class="shk-bubble shk-bubble-bot">${badge}${esc(text)}</div>`;
        feed.insertBefore(el, typingEl);
    }

    function appendError(text) {
        const el = document.createElement('div');
        el.className = 'shk-msg shk-msg-bot';
        el.innerHTML = `<div class="shk-bubble shk-bubble-bot" style="background:#fef2f2;border-color:#fecaca;color:#dc2626;">${esc(text)}</div>`;
        feed.insertBefore(el, typingEl);
    }

    function scrollBottom() {
        requestAnimationFrame(() => { feed.scrollTop = feed.scrollHeight; });
    }

    function esc(s) {
        return String(s)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;').replace(/\n/g,'<br>');
    }

    scrollBottom();
})();
</script>

@endif {{-- end @if($msgLimit !== 0) --}}
