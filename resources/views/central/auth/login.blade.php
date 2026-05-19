<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Super Admin Login — Shikshara</title>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Syne:wght@600;700&family=DM+Sans:wght@400;500&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
            background: #1D1D1B;
            color: #F1EFE8;
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .head {
            font-family: 'Syne', sans-serif;
        }

        .brand-mark {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            background:
                radial-gradient(circle at 50% 50%, #fff 0 5px, transparent 5px),
                radial-gradient(circle at 50% 7%, #fff 0 3px, transparent 3px),
                radial-gradient(circle at 86% 30%, #fff 0 3px, transparent 3px),
                radial-gradient(circle at 86% 70%, #fff 0 3px, transparent 3px),
                radial-gradient(circle at 50% 93%, #fff 0 3px, transparent 3px),
                radial-gradient(circle at 14% 70%, #fff 0 3px, transparent 3px),
                radial-gradient(circle at 14% 30%, #fff 0 3px, transparent 3px);
            border: 1.5px solid rgba(255,255,255,.9);
        }

        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 100px #262723 inset !important;
            -webkit-text-fill-color: #F1EFE8 !important;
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
                style="background:#0C447C;border:1px solid rgba(230,241,251,.20)">
                <span class="brand-mark" aria-hidden="true"></span>
            </div>
            <p class="mono text-xs mb-1" style="color:#A7A59D;letter-spacing:.1em">SHIKSHARA PLATFORM</p>
            <h1 class="head font-bold text-xl" style="color:#F1EFE8">Super Admin</h1>
        </div>

        {{-- Card --}}
        <div class="rounded-2xl p-7" style="background:#262723;border:1px solid rgba(241,239,232,.10)">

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
                        style="color:#A7A59D;letter-spacing:.04em">EMAIL ADDRESS</label>
                    <input name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="w-full px-4 py-3 rounded-xl text-sm transition-all outline-none"
                        style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                        onfocus="this.style.borderColor='rgba(24,95,165,.55)'"
                        onblur="this.style.borderColor='rgba(241,239,232,.12)'" placeholder="admin@yoursaas.com">
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1.5 mono"
                        style="color:#A7A59D;letter-spacing:.04em">PASSWORD</label>
                    <input name="password" type="password" required
                        class="w-full px-4 py-3 rounded-xl text-sm transition-all outline-none"
                        style="background:#1D1D1B;border:1px solid rgba(241,239,232,.12);color:#F1EFE8"
                        onfocus="this.style.borderColor='rgba(24,95,165,.55)'"
                        onblur="this.style.borderColor='rgba(241,239,232,.12)'" placeholder="••••••••">
                </div>

                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded">
                    <span class="text-xs mono" style="color:#A7A59D">Remember this device</span>
                </label>

                <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold transition-all mt-2"
                    style="background:#185FA5;color:#F1EFE8"
                    onmouseover="this.style.opacity='.9';this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.opacity='1';this.style.transform=''">
                    Sign in to platform →
                </button>
            </form>
        </div>

        <p class="text-center mt-5 mono" style="font-size:10px;color:#A7A59D">
            <a href="{{ rtrim(config('app.url'), '/') }}" style="color:#A7A59D" onmouseover="this.style.color='#F1EFE8'"
                onmouseout="this.style.color='#A7A59D'">
                ← Back to landing page
            </a>
        </p>
    </div>
</body>

</html>
