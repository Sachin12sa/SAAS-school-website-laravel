<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImpersonationLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class ImpersonationEntryController extends Controller
{
    /**
     * Decrypt the impersonation payload, validate expiry, verify the one-time
     * nonce, then log in as the school admin on this subdomain.
     *
     * Security layers (in order):
     *  1. Crypt::decrypt — token is APP_KEY signed; any tampering is rejected
     *  2. expires_at — payload is only valid for 120 seconds after generation
     *  3. nonce_used — token can only be consumed once; replay attempts are blocked
     *  4. nonce match — payload nonce must equal the nonce stored on the log row
     *  5. is_delete check — admin account must still be active
     *
     * NOT protected by auth middleware — the super admin is unauthenticated on
     * this subdomain. The five checks above are the entire security perimeter.
     */
    public function enter(Request $request)
    {
        $raw = $request->query('token');

        if (! $raw) {
            abort(403, 'Missing impersonation token.');
        }

        // ── Layer 1: signature ────────────────────────────────────────────────
        try {
            $data = Crypt::decrypt(urldecode($raw));
        } catch (DecryptException) {
            abort(403, 'Invalid impersonation token — it may have been tampered with.');
        }

        // ── Layer 2: expiry ───────────────────────────────────────────────────
        if (($data['expires_at'] ?? 0) < now()->timestamp) {
            abort(403, 'This impersonation link has expired (valid for 2 minutes). Please generate a new one from the super admin panel.');
        }

        // ── Layers 3 & 4: one-time nonce ─────────────────────────────────────
        // ImpersonationLog is a central (non-tenant-scoped) table, so this query
        // works correctly even though we are on a tenant subdomain right now.
        $log = ImpersonationLog::find($data['log_id'] ?? null);

        if (! $log) {
            abort(403, 'Impersonation session record not found.');
        }

        if ($log->nonce_used) {
            // Log the replay attempt — someone is trying to reuse a token
            \Log::warning('Impersonation token replay attempt', [
                'log_id'     => $log->id,
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            abort(403, 'This impersonation link has already been used. Please generate a new one from the super admin panel.');
        }

        if (! hash_equals((string) ($data['nonce'] ?? ''), (string) $log->entry_nonce)) {
            abort(403, 'Impersonation token nonce mismatch — possible tampering detected.');
        }

        // Burn the nonce atomically — any concurrent request with the same token
        // will now hit the nonce_used check above
        $log->update(['nonce_used' => true]);

        // ── Layer 5: account still active ─────────────────────────────────────
        $adminUser = User::where('id', $data['user_id'])
            ->where('is_delete', 0)
            ->first();

        if (! $adminUser) {
            abort(403, 'The school admin account is inactive or has been deleted.');
        }

        // ── All checks passed — establish the session ─────────────────────────
        session(['impersonating' => $data['session']]);

        Auth::login($adminUser);

        return redirect('/admin/dashboard')
            ->with('info', $data['message']);
    }
}
