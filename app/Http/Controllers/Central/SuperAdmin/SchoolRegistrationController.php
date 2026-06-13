<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\SchoolWelcomeMail;
use App\Models\Admin;
use App\Models\SchoolRegistration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class SchoolRegistrationController extends Controller
{
    public function index(Request $request)
    {
        $query = SchoolRegistration::latest();

        $status = $request->input('status', 'all');
        $type = $request->input('type', 'all');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($type === 'demo') {
            $query->where('request_type', 'demo');
        } elseif ($type === 'registration') {
            $query->where('request_type', 'registration');
        }

        $registrations = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => SchoolRegistration::count(),
            'pending' => SchoolRegistration::where('status', 'pending')->count(),
            'approved' => SchoolRegistration::where('status', 'approved')->count(),
            'rejected' => SchoolRegistration::where('status', 'rejected')->count(),
            'demo' => SchoolRegistration::where('request_type', 'demo')->count(),
        ];

        return view('central.superadmin.registrations.index', compact('registrations', 'stats', 'status', 'type'));
    }

    public function show(SchoolRegistration $reg)
    {
        return view('central.superadmin.registrations.show', compact('reg'));
    }

    public function approve(Request $request, SchoolRegistration $reg, TenantProvisioningService $provisioning)
    {
        abort_unless($reg->isPending(), 422, 'This registration is no longer pending.');

        // The super admin can correct the admin email at approval time — a
        // school admin's email must be unique system-wide so the landing-page
        // login can route each admin to the right school.
        $adminEmail = trim((string) $request->input('admin_email', $reg->admin_email));

        $validator = Validator::make(['admin_email' => $adminEmail], [
            'admin_email' => ['required', 'email', 'max:255'],
        ]);
        $validator->after(function ($v) use ($adminEmail) {
            $taken = User::withoutGlobalScope('tenant')
                    ->where('user_type', 1)
                    ->whereRaw('LOWER(email) = ?', [mb_strtolower($adminEmail)])
                    ->exists()
                || Tenant::whereRaw('LOWER(email) = ?', [mb_strtolower($adminEmail)])->exists()
                || Admin::whereRaw('LOWER(email) = ?', [mb_strtolower($adminEmail)])->exists();

            if ($taken) {
                $v->errors()->add('admin_email', "\"{$adminEmail}\" already belongs to another school admin. Enter a different email to provision this school.");
            }
        });

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->with('approve_reg_id', $reg->id)
                ->withInput();
        }

        // Ensure subdomain is still unique
        if (Tenant::where('subdomain', $reg->subdomain)->exists()) {
            return back()->with('error', "The subdomain \"{$reg->subdomain}\" is already in use. Cannot provision this school.");
        }

        // Persist a corrected email back onto the registration record.
        if ($reg->admin_email !== $adminEmail) {
            $reg->update(['admin_email' => $adminEmail]);
        }

        // Create the tenant + seed all default tenant data (settings, pages, menus, admin user).
        // provision() is atomic — on failure nothing is persisted, so the
        // registration stays cleanly pending and can be retried.
        try {
            $tenant = $provisioning->provision([
                'name'           => $reg->school_name,
                'email'          => $adminEmail,
                'subdomain'      => $reg->subdomain,
                'plan'           => $reg->plan_slug ?? 'starter',
                'mobile_no'      => $reg->admin_phone,
                'city'           => $reg->address,
                'admin_name'     => $reg->admin_name,
                'admin_email'    => $adminEmail,
                'admin_password' => $reg->admin_password, // already bcrypt hashed at registration time
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', "Could not provision \"{$reg->school_name}\": {$e->getMessage()}");
        }

        // Mark registration as approved
        $reg->update([
            'status' => 'approved',
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
            'tenant_id' => $tenant->id,
        ]);

        // Send welcome email
        try {
            Mail::to($reg->admin_email)->send(new SchoolWelcomeMail(
                schoolName: $reg->school_name,
                adminName: $reg->admin_name,
                adminEmail: $reg->admin_email,
                adminPassword: '(the password you set during registration)',
                loginUrl: $provisioning->loginUrl($tenant),
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('superadmin.registrations.index')
            ->with('success', "School \"{$reg->school_name}\" has been provisioned and welcome email sent to {$reg->admin_email}.");
    }

    public function reject(Request $request, SchoolRegistration $reg)
    {
        abort_unless($reg->isPending(), 422, 'This registration is no longer pending.');

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $reg->update([
            'status' => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
        ]);

        // Send rejection email
        try {
            Mail::raw(
                "Dear {$reg->admin_name},\n\nThank you for your interest in Shikshara.\n\nUnfortunately, we were unable to approve your registration request for {$reg->school_name} at this time.\n\nReason: {$data['rejection_reason']}\n\nIf you have questions or would like to re-apply, please contact us.\n\nBest regards,\nThe Shikshara Team",
                function ($message) use ($reg) {
                    $message->to($reg->admin_email, $reg->admin_name)
                        ->subject('Shikshara — Registration request update');
                }
            );
        } catch (\Throwable) {
            // Mail failure should not block rejection
        }

        return redirect()->route('superadmin.registrations.index')
            ->with('success', "Registration from \"{$reg->school_name}\" has been rejected and the applicant notified.");
    }
}
