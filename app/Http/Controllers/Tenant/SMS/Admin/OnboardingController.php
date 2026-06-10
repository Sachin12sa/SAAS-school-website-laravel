<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Services\OnboardingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * First-login setup wizard for school admins.
 * Thin controller — all logic lives in OnboardingService.
 */
class OnboardingController extends Controller
{
    // School-admin-only access is enforced by EnforceAdminRoutePermissions:
    // 'admin/onboarding*' is listed in ADMIN_ONLY_PATHS (user_type 1 only).
    public function __construct(private readonly OnboardingService $onboarding) {}

    public function show(Request $request)
    {
        $status = $this->onboarding->status();

        if ($status['completed']) {
            return redirect('/admin/dashboard');
        }

        return view('tenant.sms.admin.onboarding.index', [
            'status'       => $status,
            'step'         => (int) ($request->query('step') ?: $this->onboarding->currentStep()),
            'classPreset'  => OnboardingService::NEPALI_CLASS_PRESET,
            'frequencies'  => OnboardingService::FEE_FREQUENCIES,
        ]);
    }

    public function storeSession(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:20',
                Rule::unique('academic_sessions', 'name')
                    ->where('tenant_id', tenant('id'))
                    ->where('is_delete', 0),
            ],
            'label'      => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $this->onboarding->createSession($data);

        return redirect()->route('admin.onboarding.show', ['step' => 2])
            ->with('success', 'Academic session "'.$data['name'].'" created and set as current.');
    }

    public function storeClasses(Request $request)
    {
        $data = $request->validate([
            'classes'            => ['required', 'array', 'min:1'],
            'classes.*.name'     => ['nullable', 'string', 'max:100'],
            'classes.*.sections' => ['nullable', 'string', 'max:255'],
        ]);

        $created = $this->onboarding->createClasses($data['classes']);

        if ($created === 0 && ! $this->onboarding->status()['classes']) {
            return back()->withErrors(['classes' => 'Add at least one class name.'])->withInput();
        }

        return redirect()->route('admin.onboarding.show', ['step' => 3])
            ->with('success', $created.' class(es) created with their sections.');
    }

    public function storeFees(Request $request)
    {
        $data = $request->validate([
            'fees'             => ['nullable', 'array'],
            'fees.*.name'      => ['nullable', 'string', 'max:100'],
            'fees.*.amount'    => ['nullable', 'numeric', 'min:0'],
            'fees.*.frequency' => ['nullable', Rule::in(OnboardingService::FEE_FREQUENCIES)],
        ]);

        $rows = array_filter($data['fees'] ?? [], fn ($row) => filled($row['name'] ?? null));

        if ($rows !== []) {
            $this->onboarding->createFeeTypes($rows);
        }

        $this->onboarding->markCompleted();

        return redirect('/admin/dashboard')
            ->with('success', 'Your school is set up! You can refine everything later from the admin menus.');
    }

    public function skip()
    {
        $this->onboarding->markSkipped();

        return redirect('/admin/dashboard')
            ->with('info', 'Setup skipped — you can configure sessions, classes and fees any time from the admin menus.');
    }
}
