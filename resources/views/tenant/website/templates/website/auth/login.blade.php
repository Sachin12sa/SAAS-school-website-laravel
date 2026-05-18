<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — {{ tenant('name') }}</title>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Syne:wght@600;700&family=DM+Sans:wght@400;500&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sa: {
                            bg: '#0a0a0f',
                            bg2: '#111118',
                            bg3: '#16161f',
                            gold: '#c8922a',
                            text: '#e8e8f0',
                            muted: '#6b6b80',
                        }
                    },
                    fontFamily: {
                        sans: ['"DM Sans"', 'sans-serif'],
                        head: ['"Syne"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
            background: #0a0a0f;
            color: #e8e8f0;
        }

        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 100px #16161f inset !important;
            -webkit-text-fill-color: #e8e8f0 !important;
        }
    </style>
</head>

<body class="min-h-screen flex">

    {{-- Left panel: school branding --}}
    <div class="hidden lg:flex lg:w-5/12 flex-col justify-between p-12 relative overflow-hidden"
        style="background:#111118;border-right:1px solid rgba(255,255,255,.07)">

        {{-- Grid background --}}
        <div class="absolute inset-0 opacity-[0.03]"
            style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
                repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
        </div>
        <div class="absolute bottom-0 right-0 w-80 h-80 rounded-full opacity-10"
            style="background:radial-gradient(circle,#c8922a,transparent 70%);transform:translate(40%,40%)">
        </div>

        <div class="relative">
            {{-- School logo / initial --}}
            <div class="flex items-center gap-3 mb-12">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center font-head font-bold text-lg"
                    style="background:rgba(200,146,42,.15);border:1px solid rgba(200,146,42,.3);color:#c8922a">
                    {{ strtoupper(substr(tenant('name'), 0, 1)) }}
                </div>
                <div>
                    <p class="font-head font-semibold text-base" style="color:#e8e8f0">{{ tenant('name') }}</p>
                    <p class="font-mono text-xs" style="color:#6b6b80">admin panel</p>
                </div>
            </div>

            <h1 class="font-head font-bold text-4xl mb-4 leading-snug" style="color:#e8e8f0">
                School<br>
                <span style="color:#c8922a">Admin Panel</span>
            </h1>
            <p class="text-base leading-relaxed max-w-xs" style="color:#6b6b80">
                Manage your school website content, news, events, admissions and more.
            </p>
        </div>

        <div class="relative space-y-3">
            @foreach ([['Manage news & events', 'Post updates and upcoming events'], ['Handle admissions', 'Review and process applications'], ['Update site content', 'Pages, gallery, teachers and more']] as [$title, $desc])
                <div class="flex items-start gap-3 px-4 py-3 rounded-xl"
                    style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06)">
                    <div class="w-1.5 h-1.5 rounded-full mt-1.5 flex-shrink-0" style="background:#c8922a"></div>
                    <div>
                        <p class="text-sm font-medium" style="color:#e8e8f0">{{ $title }}</p>
                        <p class="text-xs mt-0.5" style="color:#6b6b80">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Right panel: login form --}}
    <div class="flex-1 flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">

            {{-- Mobile header --}}
            <div class="flex lg:hidden items-center gap-3 mb-8">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-head font-bold"
                    style="background:rgba(200,146,42,.15);border:1px solid rgba(200,146,42,.3);color:#c8922a">
                    {{ strtoupper(substr(tenant('name'), 0, 1)) }}
                </div>
                <div>
                    <p class="font-head font-semibold" style="color:#e8e8f0">{{ tenant('name') }}</p>
                    <p class="font-mono text-xs" style="color:#6b6b80">admin panel</p>
                </div>
            </div>

            <h2 class="font-head font-bold text-2xl mb-1" style="color:#e8e8f0">Welcome back</h2>
            <p class="text-sm mb-8" style="color:#6b6b80">Sign in to manage your school website.</p>

            {{-- Error --}}
            @if ($errors->any())
                <div class="mb-5 px-4 py-3 rounded-xl text-sm font-medium"
                    style="background:rgba(255,77,77,.1);border:1px solid rgba(255,77,77,.2);color:#ff6b6b">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Success / info --}}
            @if (session('success'))
                <div class="mb-5 px-4 py-3 rounded-xl text-sm font-medium"
                    style="background:rgba(200,146,42,.1);border:1px solid rgba(200,146,42,.2);color:#c8922a">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('tenant.login.post') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block font-mono text-xs uppercase tracking-widest mb-1.5" style="color:#6b6b80">Email
                        address</label>
                    <input name="email" type="email" value="{{ old('email') }}" required autofocus
                        autocomplete="email" placeholder="admin@yourschool.edu.np"
                        class="w-full px-4 py-3 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(200,146,42,.5)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.08)'">
                </div>

                <div>
                    <label class="block font-mono text-xs uppercase tracking-widest mb-1.5"
                        style="color:#6b6b80">Password</label>
                    <input name="password" type="password" required autocomplete="current-password"
                        placeholder="••••••••" class="w-full px-4 py-3 rounded-xl text-sm outline-none transition-all"
                        style="background:#16161f;border:1px solid rgba(255,255,255,.08);color:#e8e8f0"
                        onfocus="this.style.borderColor='rgba(200,146,42,.5)'"
                        onblur="this.style.borderColor='rgba(255,255,255,.08)'">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded" style="accent-color:#c8922a">
                        <span class="font-mono text-xs" style="color:#6b6b80">Remember me</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl text-sm font-semibold transition-all mt-2"
                    style="background:#c8922a;color:#0a0a0f"
                    onmouseover="this.style.opacity='.9';this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.opacity='1';this.style.transform=''">
                    Sign in to admin panel →
                </button>
            </form>

            <div class="mt-8 pt-6" style="border-top:1px solid rgba(255,255,255,.07)">
                <p class="font-mono text-center" style="font-size:10px;color:#6b6b80">
                    Not the school admin?
                    <a href="{{ rtrim(config('app.url'), '/') }}" style="color:#c8922a" onmouseover="this.style.opacity='.7'"
                        onmouseout="this.style.opacity='1'">
                        Go to school website
                    </a>
                </p>
            </div>

        </div>
    </div>

</body>

</html>
