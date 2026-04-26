<?php

namespace App\Http\Controllers\Tenant\SMS;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\StudentPromotionModel;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AcademicSessionController extends Controller
{
    public function hub()
    {
        $currentSession = AcademicSessionModel::getCurrent();
        $sessionCount = AcademicSessionModel::where('is_delete', 0)->count();

        return view('tenant.sms.admin.academic.index', [
            'currentSession' => $currentSession,
            'sessionCount' => $sessionCount,
            'classCount' => ClassModel::getTotalClass(),
            'sectionCount' => ClassSectionModel::getTotalSections(),
            'subjectCount' => Subject::where('is_delete', 0)->where('status', 0)->count(),
            'studentCount' => User::where('user_type', 3)->where('is_delete', 0)->count(),
            'pendingUpgradeCount' => StudentPromotionModel::where('is_confirmed', 0)->count(),
            'canUpgrade' => (bool) $currentSession && $sessionCount >= 2 && ClassModel::getTotalClass() > 0,
        ]);
    }

    // ── List ─────────────────────────────────────────────────────────────────
    public function index()
    {
        return view('tenant.sms.admin.academic_session.index', [
            'getRecord'  => AcademicSessionModel::getRecord(),
            'getCurrent' => AcademicSessionModel::getCurrent(),
        ]);
    }

    // ── Create Form ───────────────────────────────────────────────────────────
    public function create()
    {
        return view('tenant.sms.admin.academic_session.create');
    }

    // ── Store ─────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'name'       => ['required', 'string', 'max:50',
                $this->uniqueSessionNameRule()],
            'label'      => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $makeCurrent = ! AcademicSessionModel::where('is_delete', 0)->where('is_current', 1)->exists();

        AcademicSessionModel::create([
            'name'       => trim($request->name),
            'label'      => trim($request->label ?? ''),
            'start_date' => $request->start_date ?: null,
            'end_date'   => $request->end_date   ?: null,
            'is_current' => $makeCurrent,
            'status'     => 0,
            'is_delete'  => 0,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.sms.academic-sessions.index')
            ->with('success', 'Academic session created successfully.');
    }

    // ── Edit Form ─────────────────────────────────────────────────────────────
    public function edit(int $id)
    {
        $session = AcademicSessionModel::findOrFail($id);
        return view('tenant.sms.admin.academic_session.edit', compact('session'));
    }

    // ── Update ────────────────────────────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        $session = AcademicSessionModel::findOrFail($id);

        $request->validate([
            'name'       => ['required', 'string', 'max:50',
                $this->uniqueSessionNameRule($id)],
            'label'      => ['nullable', 'string', 'max:100'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $session->update([
            'name'       => trim($request->name),
            'label'      => trim($request->label ?? ''),
            'start_date' => $request->start_date ?: null,
            'end_date'   => $request->end_date   ?: null,
        ]);

        return redirect()->route('admin.sms.academic-sessions.index')
            ->with('success', 'Academic session updated successfully.');
    }

    // ── Soft Delete ───────────────────────────────────────────────────────────
    public function destroy(int $id)
    {
        $session = AcademicSessionModel::findOrFail($id);

        if ($session->is_current) {
            return back()->with('error', 'Cannot delete the currently active session.');
        }

        $session->update(['is_delete' => 1]);

        return redirect()->route('admin.sms.academic-sessions.index')
            ->with('success', 'Academic session deleted.');
    }

    // ── Set as Current ────────────────────────────────────────────────────────
    public function setAsCurrent(int $id)
    {
        $session = AcademicSessionModel::findOrFail($id);
        AcademicSessionModel::setAsCurrent($id);

        return redirect()->route('admin.sms.academic-sessions.index')
            ->with('success', '"' . $session->name . '" is now the active academic session.');
    }

    private function uniqueSessionNameRule(?int $ignoreId = null)
    {
        $rule = Rule::unique('academic_sessions', 'name')
            ->where('is_delete', 0);

        if (tenancy()->initialized) {
            $rule->where('tenant_id', tenant('id'));
        }

        if ($ignoreId) {
            $rule->ignore($ignoreId);
        }

        return $rule;
    }
}
