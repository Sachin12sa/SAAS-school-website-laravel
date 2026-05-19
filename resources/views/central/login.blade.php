<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in — Shikshara</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;1,400&family=DM+Sans:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0C447C',
                            mid: '#08335F',
                            light: '#185FA5'
                        },
                        gold: {
                            DEFAULT: '#534AB7',
                            light: '#7B73D8',
                            pale: '#E6F1FB'
                        },
                    },
                    fontFamily: {
                        display: ['"Playfair Display"', 'serif'],
                        sans: ['"DM Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'DM Sans', sans-serif;
        }

        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 100px #E6F1FB inset !important;
            -webkit-text-fill-color: #0C447C !important;
        }
    </style>
</head>

<body class="min-h-screen flex" style="background:#F1EFE8">

    {{-- Left panel: branding --}}
    <div class="hidden lg:flex lg:w-5/12 bg-navy flex-col justify-between p-12 relative overflow-hidden">

        {{-- Background grid --}}
        <div class="absolute inset-0 opacity-[0.04]"
            style="background-image:repeating-linear-gradient(0deg,transparent,transparent 39px,rgba(255,255,255,1) 40px),
                repeating-linear-gradient(90deg,transparent,transparent 39px,rgba(255,255,255,1) 40px)">
        </div>
        <div class="absolute bottom-0 right-0 w-64 h-64 rounded-full opacity-10"
            style="background:radial-gradient(circle,#534AB7,transparent 70%);transform:translate(30%,30%)">
        </div>

        <div class="relative">
            <div class="flex items-center gap-3 mb-16">
                <div
                    class="w-10 h-10 rounded-xl bg-gold flex items-center justify-center font-display font-bold text-navy text-lg">
                    S</div>
                <div>
                    <p class="text-white font-display font-semibold text-lg leading-tight">Shikshara</p>
                    <p class="text-white/40 text-xs">School management platform</p>
                </div>
            </div>

            <h1 class="font-display text-4xl text-white leading-snug mb-4">
                One login.<br>
                <em class="italic text-gold-light">Every door.</em>
            </h1>
            <p class="text-white/55 text-base leading-relaxed max-w-xs">
                Sign in with your account and we'll take you to the right place automatically.
            </p>
        </div>

        <div class="relative space-y-4">
            @foreach ([['School admin', 'Manage your school website content'], ['Super admin', 'Platform control — all schools']] as [$role, $desc])
                <div class="flex items-center gap-3 bg-white/5 border border-white/10 rounded-xl px-4 py-3">
                    <div class="w-2 h-2 rounded-full bg-gold flex-shrink-0"></div>
                    <div>
                        <p class="text-white text-sm font-medium">{{ $role }}</p>
                        <p class="text-white/40 text-xs mt-0.5">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
            <p class="text-white/25 text-xs pt-2">
                Use the same form — the system detects your role automatically.
            </p>
        </div>
    </div>

    {{-- Right panel: login form --}}
    <div class="flex-1 flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">

            {{-- Mobile logo --}}
            <div class="flex lg:hidden items-center gap-2.5 mb-8">
                <div
                    class="w-9 h-9 rounded-lg bg-navy flex items-center justify-center font-display font-bold text-gold text-base">
                    S</div>
                <p class="font-display font-semibold text-navy text-lg">Shikshara</p>
            </div>

            <h2 class="font-display text-3xl text-navy font-semibold mb-1.5">Welcome back</h2>
            <p class="text-gray-500 text-sm mb-8">Sign in to your account to continue.</p>

            {{-- Session info message --}}
            @if (session('info'))
                <div class="mb-5 px-4 py-3 bg-blue-50 border border-blue-200 text-blue-800 text-sm rounded-xl">
                    {{ session('info') }}
                </div>
            @endif

            {{-- Error --}}
            @if ($errors->any())
                <div
                    class="mb-5 px-4 py-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-xl flex items-start gap-2">
                    <svg class="w-4 h-4 text-red-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd" />
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Email address
                    </label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        autocomplete="email" placeholder="you@yourschool.edu.np"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-navy
                        focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                        transition-all placeholder:text-gray-300">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm text-navy
                        focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10
                        transition-all placeholder:text-gray-300">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember"
                            class="w-4 h-4 rounded border-gray-300 text-navy focus:ring-navy">
                        <span class="text-sm text-gray-600">Remember me</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full py-3.5 bg-navy hover:bg-navy-mid text-white font-semibold text-sm
                       rounded-xl transition-all hover:-translate-y-0.5 hover:shadow-lg">
                    Sign in →
                </button>
            </form>

            {{-- Hint --}}
            <div class="mt-8 pt-6 border-t border-gray-100">
                <p class="text-xs text-gray-400 text-center leading-relaxed">
                    School admins can also sign in directly at<br>
                    <span class="font-mono text-gray-500">{yourschool}.yoursaas.test/admin/login</span>
                </p>
            </div>

            <p class="text-center mt-5">
                <a href="{{ route('landing') }}" class="text-xs text-gray-400 hover:text-gray-600 transition-colors">
                    ← Back to homepage
                </a>
            </p>

        </div>
    </div>

</body>

</html>
