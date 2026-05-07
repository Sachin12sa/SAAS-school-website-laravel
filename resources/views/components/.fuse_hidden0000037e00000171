@php
    $type = session('success') ? 'success' : (session('error') ? 'error' : (session('warning') ? 'warning' : null));
    $message = $type ? session($type) : null;

    $tone = [
        'success' => ['icon' => 'bi-check-circle-fill', 'color' => '#16a34a', 'bg' => 'rgba(34,197,94,.12)', 'label' => 'Success'],
        'error' => ['icon' => 'bi-exclamation-triangle-fill', 'color' => '#dc2626', 'bg' => 'rgba(239,68,68,.12)', 'label' => 'Error'],
        'warning' => ['icon' => 'bi-exclamation-circle-fill', 'color' => '#d97706', 'bg' => 'rgba(245,158,11,.14)', 'label' => 'Notice'],
    ][$type] ?? null;
@endphp

@if ($message && $tone)
    <style>
        .vs-flash-alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            margin-bottom: 1rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, .82);
            border: 1px solid rgba(148, 163, 184, .24);
            color: #1f2937;
            box-shadow: 0 12px 32px rgba(15, 23, 42, .08);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            transition: opacity .25s ease, transform .25s ease;
        }

        html.dark .vs-flash-alert {
            background: rgba(15, 23, 42, .72);
            border-color: rgba(255, 255, 255, .10);
            color: rgba(255, 255, 255, .88);
            box-shadow: 0 14px 34px rgba(0, 0, 0, .28);
        }

        .vs-flash-alert__icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            background: var(--vs-flash-bg);
            color: var(--vs-flash-color);
        }

        .vs-flash-alert__body {
            min-width: 0;
            flex: 1;
            font-size: .88rem;
            line-height: 1.4;
        }

        .vs-flash-alert__label {
            display: block;
            margin-bottom: 1px;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--vs-flash-color);
        }

        .vs-flash-alert__close {
            border: 0;
            background: transparent;
            color: #94a3b8;
            padding: 2px;
            line-height: 1;
            cursor: pointer;
        }

        html.dark .vs-flash-alert__close {
            color: rgba(255, 255, 255, .55);
        }
    </style>

    <div id="flash-msg" class="vs-flash-alert" role="alert"
        style="--vs-flash-color: {{ $tone['color'] }}; --vs-flash-bg: {{ $tone['bg'] }};">
        <span class="vs-flash-alert__icon">
            <i class="bi {{ $tone['icon'] }}"></i>
        </span>
        <span class="vs-flash-alert__body">
            <span class="vs-flash-alert__label">{{ $tone['label'] }}</span>
            {!! $message !!}
        </span>
        <button type="button" class="vs-flash-alert__close"
            onclick="this.closest('.vs-flash-alert')?.remove()" aria-label="Close alert">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <script>
        setTimeout(() => {
            const el = document.getElementById('flash-msg');
            if (!el) return;
            el.style.opacity = '0';
            el.style.transform = 'translateY(-4px)';
            setTimeout(() => el.remove(), 260);
        }, 5000);
    </script>
@endif
