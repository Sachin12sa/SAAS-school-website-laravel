<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmartTrigger;
use App\Models\SmartTriggerDraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Manage Smart Trigger rules.
 *
 * Routes (all under admin group, check_feature:smart_triggers):
 *   GET    smart-triggers            → index()
 *   GET    smart-triggers/create     → create()
 *   POST   smart-triggers            → store()
 *   GET    smart-triggers/{t}/edit   → edit()
 *   PUT    smart-triggers/{t}        → update()
 *   DELETE smart-triggers/{t}        → destroy()
 *   PATCH  smart-triggers/{t}/toggle → toggle()
 */
class SmartTriggerController extends Controller
{
    // ── List ──────────────────────────────────────────────────────────────────

    public function index()
    {
        $triggers = SmartTrigger::withCount([
            'drafts as pending_count' => fn ($q) => $q->where('status', 'pending'),
        ])
        ->orderByDesc('is_active')
        ->orderBy('trigger_type')
        ->get();

        $totalPending = SmartTriggerDraft::pending()->count();

        return view('tenant.sms.admin.smart-triggers.index', compact('triggers', 'totalPending'));
    }

    // ── Create form ───────────────────────────────────────────────────────────

    public function create()
    {
        $types    = SmartTrigger::TYPES;
        $tones    = SmartTrigger::TONES;
        $channels = SmartTrigger::CHANNELS;

        return view('tenant.sms.admin.smart-triggers.form', compact('types', 'tones', 'channels'));
    }

    // ── Store ─────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $data = $this->validated($request);

        SmartTrigger::create([
            'tenant_id'       => tenant('id'),
            'name'            => $data['name'],
            'trigger_type'    => $data['trigger_type'],
            'conditions'      => $this->buildConditions($data),
            'message_channel' => $data['message_channel'],
            'message_tone'    => $data['message_tone'],
            'is_active'       => true,
            'created_by'      => Auth::id(),
        ]);

        return redirect()
            ->route('admin.smart-triggers.index')
            ->with('success', 'Smart Trigger created. It will evaluate tonight at 07:00.');
    }

    // ── Load recommended starter triggers ───────────────────────────────────────

    public function loadDefaults()
    {
        $count = SmartTrigger::createDefaults((string) tenant('id'), Auth::id());

        return redirect()
            ->route('admin.smart-triggers.index')
            ->with(
                $count > 0 ? 'success' : 'info',
                $count > 0
                    ? "Added {$count} recommended trigger(s) — active and fully editable. Tweak thresholds, tone or channel, or turn any off."
                    : 'The recommended triggers are already set up.'
            );
    }

    // ── Edit form ─────────────────────────────────────────────────────────────

    public function edit(SmartTrigger $trigger)
    {
        abort_unless($trigger->tenant_id === tenant('id'), 404);

        $types    = SmartTrigger::TYPES;
        $tones    = SmartTrigger::TONES;
        $channels = SmartTrigger::CHANNELS;

        return view('tenant.sms.admin.smart-triggers.form', compact('trigger', 'types', 'tones', 'channels'));
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function update(Request $request, SmartTrigger $trigger)
    {
        abort_unless($trigger->tenant_id === tenant('id'), 404);

        $data = $this->validated($request);

        $trigger->update([
            'name'            => $data['name'],
            'trigger_type'    => $data['trigger_type'],
            'conditions'      => $this->buildConditions($data),
            'message_channel' => $data['message_channel'],
            'message_tone'    => $data['message_tone'],
        ]);

        return redirect()
            ->route('admin.smart-triggers.index')
            ->with('success', 'Smart Trigger updated.');
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(SmartTrigger $trigger)
    {
        abort_unless($trigger->tenant_id === tenant('id'), 404);

        $trigger->delete(); // cascade deletes drafts

        return redirect()
            ->route('admin.smart-triggers.index')
            ->with('success', 'Smart Trigger deleted.');
    }

    // ── Toggle active ─────────────────────────────────────────────────────────

    public function toggle(SmartTrigger $trigger)
    {
        abort_unless($trigger->tenant_id === tenant('id'), 404);

        $trigger->update(['is_active' => ! $trigger->is_active]);

        $state = $trigger->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Trigger \"{$trigger->name}\" {$state}.");
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'            => ['required', 'string', 'max:150'],
            'trigger_type'    => ['required', Rule::in(array_keys(SmartTrigger::TYPES))],
            // Required only for types with a configurable condition; condition-less
            // types (e.g. birthday) fire automatically and submit no value.
            'condition_value' => [
                Rule::requiredIf(fn () => $this->typeHasCondition($request->input('trigger_type'))),
                'nullable', 'integer', 'min:1', 'max:500',
            ],
            'message_channel' => ['required', Rule::in(['sms', 'email', 'both'])],
            'message_tone'    => ['required', Rule::in(array_keys(SmartTrigger::TONES))],
        ]);
    }

    /** Does this trigger type have a configurable numeric condition? */
    private function typeHasCondition(?string $type): bool
    {
        return $type !== null
            && (SmartTrigger::TYPES[$type]['condition_field'] ?? null) !== null;
    }

    private function buildConditions(array $data): array
    {
        $typeInfo = SmartTrigger::TYPES[$data['trigger_type']] ?? [];
        $field    = $typeInfo['condition_field'] ?? null;

        // Condition-less type (e.g. birthday) — fires automatically, no threshold.
        if ($field === null) {
            return [];
        }

        return [$field => (int) ($data['condition_value'] ?? 0)];
    }
}
