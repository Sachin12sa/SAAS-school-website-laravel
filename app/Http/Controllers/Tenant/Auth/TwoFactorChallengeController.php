<?php

namespace App\Http\Controllers\Tenant\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Second factor step (P2.3). After a correct password, LoginController parks the
 * user id in the session (NOT logged in) and sends them here. Login only
 * completes once a valid TOTP code or an unused recovery code is presented.
 */
class TwoFactorChallengeController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function show(Request $request)
    {
        if (! $request->session()->has('2fa.user_id')) {
            return redirect()->route('tenant.login');
        }

        return view('tenant.sms.auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code'          => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        $userId = $request->session()->get('2fa.user_id');
        $user   = $userId ? User::find($userId) : null;

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['2fa.user_id', '2fa.remember']);

            return redirect()->route('tenant.login')
                ->withErrors(['email' => 'Your two-factor session expired. Please sign in again.']);
        }

        if (! $this->passesChallenge($user, $request)) {
            return back()->withErrors(['code' => 'Invalid authentication code. Please try again.']);
        }

        $remember = (bool) $request->session()->get('2fa.remember', false);
        $request->session()->forget(['2fa.user_id', '2fa.remember']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect($this->dashboardPathFor((int) $user->user_type));
    }

    /** True for a valid TOTP code, or a matching unused recovery code (consumed on use). */
    private function passesChallenge(User $user, Request $request): bool
    {
        $code = trim((string) $request->input('code'));
        if ($code !== '' && $this->twoFactor->verify((string) $user->two_factor_secret, $code)) {
            return true;
        }

        $recovery = strtoupper(trim((string) $request->input('recovery_code')));
        if ($recovery === '') {
            return false;
        }

        $codes = array_map('strtoupper', (array) ($user->two_factor_recovery_codes ?? []));
        if (! in_array($recovery, $codes, true)) {
            return false;
        }

        // Consume the recovery code so it can't be reused.
        $remaining = array_values(array_filter(
            (array) $user->two_factor_recovery_codes,
            fn ($c) => strtoupper($c) !== $recovery
        ));
        $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();

        return true;
    }

    private function dashboardPathFor(int $userType): string
    {
        return match ($userType) {
            2, 5, 6 => '/sms/employee/dashboard',
            3       => '/sms/student/dashboard',
            default => '/admin/dashboard',
        };
    }
}
