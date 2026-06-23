<?php

namespace App\Http\Controllers\Tenant\SMS;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;

/**
 * Two-factor (TOTP) enrolment for school admin + staff (P2.3).
 *
 * Enable is a two-step dance: generate a secret + recovery codes (held in the
 * session, not yet persisted), then confirm with a real code before we trust it.
 * This stops a half-finished setup from locking the user out at next login.
 */
class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    public function show(Request $request)
    {
        $user   = $request->user();
        $secret = $request->session()->get('2fa.setup.secret');

        return view('tenant.sms.account.two-factor', [
            'header_title'  => 'Two-Factor Authentication',
            'enabled'       => $user->hasTwoFactorEnabled(),
            'setupSecret'   => $secret,
            'setupKey'      => $secret ? $this->twoFactor->formatSecret($secret) : null,
            'otpauthUri'    => $secret ? $this->twoFactor->otpauthUri($secret, $user->email ?: $user->username, $this->issuer()) : null,
            'recoveryCodes' => $request->session()->get('2fa.setup.recovery'),
            'backUrl'       => $this->accountUrl($user),
        ]);
    }

    public function enable(Request $request)
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('security.two-factor');
        }

        $request->session()->put('2fa.setup.secret', $this->twoFactor->generateSecret());
        $request->session()->put('2fa.setup.recovery', $this->twoFactor->generateRecoveryCodes());

        return redirect()->route('security.two-factor');
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);

        $user     = $request->user();
        $secret   = $request->session()->get('2fa.setup.secret');
        $recovery = $request->session()->get('2fa.setup.recovery');

        if (! $secret || ! $this->twoFactor->verify($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is invalid or expired. Please try again.']);
        }

        $user->forceFill([
            'two_factor_secret'         => $secret,
            'two_factor_recovery_codes' => $recovery,
            'two_factor_confirmed_at'   => now(),
        ])->save();

        $request->session()->forget(['2fa.setup.secret', '2fa.setup.recovery']);

        return redirect()->route('security.two-factor')
            ->with('success', 'Two-factor authentication is now enabled. Keep your recovery codes somewhere safe.');
    }

    public function cancel(Request $request)
    {
        $request->session()->forget(['2fa.setup.secret', '2fa.setup.recovery']);

        return redirect()->route('security.two-factor');
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();

        // A School Admin cannot opt out while the school mandates 2FA.
        if ((int) $user->user_type === 1 && $this->schoolRequiresAdmin2fa()) {
            return back()->withErrors([
                'password' => 'Your school requires two-factor authentication for admins, so it cannot be turned off.',
            ]);
        }

        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
        ])->save();

        return redirect()->route('security.two-factor')
            ->with('success', 'Two-factor authentication has been disabled.');
    }

    private function schoolRequiresAdmin2fa(): bool
    {
        try {
            return SiteSetting::get('require_2fa_admin', 'false') === 'true';
        } catch (\Throwable) {
            return false;
        }
    }

    private function issuer(): string
    {
        return tenant('name') ?: config('app.name', 'Shikshara');
    }

    private function accountUrl($user): string
    {
        return match ((int) $user->user_type) {
            2, 5, 6 => route('sms.employee.account'),
            default => route('admin.account'),
        };
    }
}
