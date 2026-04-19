<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class ImpersonationEntryController extends Controller
{
    /**
     * Decrypt the impersonation payload, validate expiry, and log in as the
     * school admin on this subdomain.
     *
     * NOT protected by auth middleware — the super admin is not yet authenticated
     * on this subdomain. Security comes from APP_KEY-signed Crypt::encrypt().
     *
     * Why Crypt instead of Cache?
     * stancl/tenancy's CacheTenancyBootstrapper prefixes every Cache:: key with
     * the tenant ID when on a subdomain. A token stored on the central domain
     * (yoursaas.test) is therefore invisible here (madane.yoursaas.test).
     * Crypt uses only the APP_KEY — it's completely domain-agnostic.
     */
    public function enter(Request $request)
    {
        $raw = $request->query('token');

        if (! $raw) {
            abort(403, 'Missing impersonation token.');
        }

        try {
            $data = Crypt::decrypt(urldecode($raw));
        } catch (DecryptException) {
            abort(403, 'Invalid impersonation token — it may have been tampered with.');
        }

        // Enforce the 120-second expiry that was baked into the payload
        if (($data['expires_at'] ?? 0) < now()->timestamp) {
            abort(403, 'This impersonation link has expired (valid for 2 minutes). Please try again from the super admin panel.');
        }

        // Restore the impersonation session data on THIS subdomain's session
        session(['impersonating' => $data['session']]);

        // Log in as the school admin — session is correctly scoped to this subdomain
        Auth::loginUsingId($data['user_id']);

        return redirect('/admin/dashboard')
            ->with('info', $data['message']);
    }
}
