<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Super Admin Login — SchoolSaaS</title>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Syne:wght@600;700&family=DM+Sans:wght@400;500&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
            background: #0a0a0f;
            color: #e8e8f0;
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .head {
            font-family: 'Syne', sans-serif;
        }

        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 100px #16161f inset !important;
            -webkit-text-fill-color: #e8e8f0 !important;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center px-4">

    {{-- Background grid --}}
    <div class="fixed inset-0 opacity-[0.03]"
        style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
    </div>

    <div class="relative w-full max-w-sm">
        {{-- Logo --}}
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center"
                style="background:rgba(0,212,160,.12);border:1px solid rgba(0,212,160,.25)">
                <span class="head font-bold text-2xl" style="color:#00d4a0">S</span>
            </div>
            <p class="mono text-xs mb-1" style="color:#6b6b80;letter-spacing:.1em">SCHOOLSAAS PLATFORM</p>
            <h1 class="head font-bold text-xl" style="color:#e8e8f0">Super Admin</h1>
        </div>

        {{-- Card --}}
        <div class="rounded-2xl p-7" style="background:#111118;border:1px solid rgba(255,255,255,.07)">

            @if ($errors->any())
                <div class="mb-5 px-4 py-3 rounded-lg text-xs font-medium mono"
                    style="background:rgba(255,77,77,.1);border:1px solid rgba(255,77,77,.2);color:#ff4d4d">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('superadmin.login.post') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-medium mb-1.5 mono"
                        style="color:#6b6b80;letter-spacing:.04em">EMAIL ADDRESS</label>
                    <input name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="w-full px-4 py-3 rounded-xl text-sm transition-all outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'" placeholder="admin@yoursaas.com">
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1.5 mono"
                        style="color:#6b6b80;letter-spacing:.04em">PASSWORD</label>
                    <input name="password" type="password" required
                        class="w-full px-4 py-3 rounded-xl text-sm transition-all outline-none"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.07);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(0,212,160,.4)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.07)'" placeholder="••••••••">
                </div>

                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded">
                    <span class="text-xs mono" style="color:#6b6b80">Remember this device</span>
                </label>

                <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold transition-all mt-2"
                    style="background:#00d4a0;color:#0a0a0f"
                    onmouseover="this.style.opacity='.9';this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.opacity='1';this.style.transform=''">
                    Sign in to platform →
                </button>
            </form>
        </div>

        <p class="text-center mt-5 mono" style="font-size:10px;color:#6b6b80">
            <a href="{{ rtrim(config('app.url'), '/') }}" style="color:#6b6b80" onmouseover="this.style.color='#e8e8f0'"
                onmouseout="this.style.color='#6b6b80'">
                ← Back to landing page
            </a>
        </p>
    </div>
</body>

</html>
