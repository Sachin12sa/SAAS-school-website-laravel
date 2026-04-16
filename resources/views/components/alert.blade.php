@if (session('success') || session('error') || session('warning'))
    <div id="flash-msg"
        style="
    padding:10px 16px;border-radius:8px;font-size:13px;margin-bottom:1rem;
    background: {{ session('success') ? 'var(--color-background-success)' : (session('error') ? 'var(--color-background-danger)' : 'var(--color-background-warning)') }};
    color: {{ session('success') ? 'var(--color-text-success)' : (session('error') ? 'var(--color-text-danger)' : 'var(--color-text-warning)') }};
">
        {{ session('success') ?? (session('error') ?? session('warning')) }}
    </div>
    <script>
        setTimeout(() => {
            const e = document.getElementById('flash-msg');
            if (e) e.style.opacity = 0
        }, 4000)
    </script>
@endif
