<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CheckUserType
{
    public function handle(Request $request, Closure $next, string ...$types): mixed
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('info', 'Please log in to continue.');
        }

        $user = Auth::user();

        // School admin (user_type=1) can access all SMS routes
        if ($user->user_type == 1) {
            return $next($request);
        }

        // Check if user's type is in the allowed list for this route group
        if (in_array((string) $user->user_type, $types)) {
            return $next($request);
        }

        $designation = $user->getAttribute('designation') ?: optional($user->designation()->first())->name;
        $designationKey = Str::of((string) $designation)
            ->lower()
            ->replace(['-', ' '], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();

        if ($designationKey !== '' && in_array($designationKey, $types, true)) {
            return $next($request);
        }

        abort(403, 'You do not have permission to access this area.');
    }
}
