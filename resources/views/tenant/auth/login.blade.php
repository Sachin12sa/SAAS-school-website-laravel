<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0d2545'
                        },
                        gold: {
                            DEFAULT: '#c8922a'
                        }
                    },
                    fontFamily: {
                        sans: ['"DM Sans"', 'sans-serif']
                    }
                }
            }
        }
    </script>
</head>

<body class="min-h-screen bg-gray-50 flex items-center justify-center font-sans">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-navy flex items-center justify-center mx-auto mb-4">
                <span class="text-gold font-bold text-2xl">{{ strtoupper(substr(tenant('name'), 0, 1)) }}</span>
            </div>
            <h1 class="text-xl font-semibold text-gray-900">{{ tenant('name') }}</h1>
            <p class="text-sm text-gray-500 mt-1">Admin panel sign in</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-8">
            @if ($errors->any())
                <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Email address</label>
                    <input name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Password</label>
                    <input name="password" type="password" required
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 transition-all">
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-600">Remember me</span>
                </label>
                <button type="submit"
                    class="w-full py-3 bg-navy hover:bg-navy/90 text-white font-semibold text-sm rounded-xl transition-all hover:shadow-md mt-2">
                    Sign in →
                </button>
            </form>
        </div>

        <p class="text-center mt-6 text-xs text-gray-400">
            <a href="/" class="hover:text-gray-600">← Back to website</a>
        </p>
    </div>
</body>

</html>
