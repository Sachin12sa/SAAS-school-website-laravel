<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Super admin can search across ALL schools.
 *
 * Route: GET /superadmin/search
 * - ?school=  searches school name/subdomain
 * - ?type=    students | teachers | parents | admins
 * - ?q=       name/email search within that school
 */
class GlobalSearchController extends Controller
{
    public function index(Request $request)
    {
        $tenants         = collect();
        $users           = collect();
        $selectedTenant  = null;

        // ── Step 1: find matching schools ───────────────────────────
        if ($request->filled('school')) {
            $tenants = Tenant::query()
                ->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->school.'%')
                      ->orWhere('subdomain', 'like', '%'.$request->school.'%')
                      ->orWhereHas('domains', fn($d) =>
                          $d->where('domain', 'like', '%'.$request->school.'%')
                      );
                })
                ->with('domains')
                ->limit(20)
                ->get();
        }

        // ── Step 2: if a specific school is selected, search its users
        if ($request->filled('tenant_id')) {
            $selectedTenant = Tenant::findOrFail($request->tenant_id);

            // Initialize tenancy for this specific tenant so HasTenantScope works
            tenancy()->initialize($selectedTenant);

            $type = $request->input('type', 'students');

            $typeMap = [
                'students'    => 3,
                'teachers'    => 2,
                'parents'     => 4,
                'admins'      => 1,
                'accountants' => 5,
                'librarians'  => 6,
            ];

            $userType = $typeMap[$type] ?? 3;

            $users = User::where('user_type', $userType)
                ->where('is_delete', 0)
                ->when($request->filled('q'), function ($query) use ($request) {
                    $q = $request->q;
                    $query->where(fn($sq) =>
                        $sq->where('name',          'like', "%{$q}%")
                           ->orWhere('last_name',   'like', "%{$q}%")
                           ->orWhere('email',        'like', "%{$q}%")
                           ->orWhere('mobile_number','like', "%{$q}%")
                           ->orWhere('admission_number','like',"%{$q}%")
                    );
                })
                ->limit(50)
                ->get();

            // End tenancy — go back to central context
            tenancy()->end();
        }

        return view('central.superadmin.search-index', compact(
            'tenants',
            'users',
            'selectedTenant',
        ));
    }

    /**
     * AJAX endpoint — returns schools matching search term.
     * Used for the live search dropdown.
     * GET /superadmin/search/schools?q=green
     */
    public function schools(Request $request)
    {
        $results = Tenant::query()
            ->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->q.'%')
                  ->orWhere('subdomain', 'like', '%'.$request->q.'%')
                  ->orWhereHas('domains', fn($d) =>
                      $d->where('domain', 'like', '%'.$request->q.'%')
                  );
            })
            ->with('domains')
            ->limit(10)
            ->get()
            ->map(fn($t) => [
                'id'       => $t->id,
                'name'     => $t->name ?? $t->id,
                'domain'   => $t->domains->first()?->domain ?? '—',
                'plan'     => $t->planModel()?->name ?? '—',
            ]);

        return response()->json($results);
    }
}