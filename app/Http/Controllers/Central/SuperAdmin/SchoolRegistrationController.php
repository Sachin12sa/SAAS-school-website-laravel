<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\SchoolRegistration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RegistrationNotifier;
use App\Services\TenantProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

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

        $plans = Plan::where('is_active', true)->orderBy('price')->get();

        return view('central.superadmin.registrations.index', compact('registrations', 'stats', 'status', 'type', 'plans'));
    }

    public function show(SchoolRegistration $reg)
    {
        return view('central.superadmin.registrations.show', compact('reg'));
    }

    public function approve(Request $request, SchoolRegistration $reg, TenantProvisioningService $provisioning, RegistrationNotifier $notifier)
    {
        abort_unless($reg->isPending(), 422, 'This registration is no longer pending.');

        // The super admin can correct the admin email at approval time — a
        // school admin's email must be unique system-wide so the landing-page
        // login can route each admin to the right school.
        $adminEmail    = trim((string) $request->input('admin_email', $reg->admin_email));
        $planSlug      = (string) $request->input('plan', $reg->plan_slug ?? 'free');
        $plainPassword = (string) $request->input('admin_password', '');

        $validator = Validator::make([
            'admin_email'    => $adminEmail,
            'plan'           => $planSlug,
            'admin_password' => $plainPassword,
        ], [
            'admin_email'    => ['required', 'email', 'max:255'],
            'plan'           => ['required', 'string', Rule::exists('plans', 'slug')->where('is_active', 1)],
            'admin_password' => ['required', 'string', 'min:8'],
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
                'plan'           => $planSlug,
                'mobile_no'      => $reg->admin_phone,
                'city'           => $reg->address,
                'admin_name'     => $reg->admin_name,
                'admin_email'    => $adminEmail,
                'admin_password' => Hash::make($plainPassword), // super-admin-set password, emailed below
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', "Could not provision \"{$reg->school_name}\": {$e->getMessage()}");
        }

        // Mark registration as approved
        $reg->update([
            'status' => 'approved',
            'plan_slug' => $planSlug,
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
            'tenant_id' => $tenant->id,
        ]);

        // Send + track the welcome email (and queue the SMS seam for later).
        $emailed = $notifier->sendWelcomeEmail($reg, $tenant, $plainPassword);
        $notifier->sendWelcomeSms($reg, $tenant);

        $msg = $emailed
            ? "School \"{$reg->school_name}\" is provisioned and the welcome email was sent to {$reg->admin_email}."
            : "School \"{$reg->school_name}\" is provisioned, but the welcome email could not be sent. Use “Resend welcome email” on the registration to try again.";

        return redirect()->route('superadmin.registrations.show', $reg)
            ->with($emailed ? 'success' : 'error', $msg);
    }

    /**
     * Re-send the welcome email for an already-approved school (e.g. the first
     * attempt failed, or the admin lost it). Only valid once provisioned.
     */
    public function resendWelcome(SchoolRegistration $reg, RegistrationNotifier $notifier)
    {
        $tenant = $reg->tenant_id ? Tenant::find($reg->tenant_id) : null;
        if ($reg->status !== 'approved' || ! $tenant) {
            return back()->with('error', 'This school is not provisioned yet, so there is nothing to resend.');
        }

        $ok = $notifier->sendWelcomeEmail($reg, $tenant);

        return back()->with(
            $ok ? 'success' : 'error',
            $ok ? "Welcome email re-sent to {$reg->admin_email}." : 'Could not send the welcome email — check the mail configuration and the error shown on this page.'
        );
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
