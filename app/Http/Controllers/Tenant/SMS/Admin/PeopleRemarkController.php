<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeopleRemark;
use App\Models\User;
use Illuminate\Http\Request;

class PeopleRemarkController extends Controller
{
    /** Allowed remark categories — kept in sync with the directory modal. */
    public const CATEGORIES = ['behaviour', 'academic', 'attendance', 'discipline', 'general'];

    /**
     * Add one remark to every selected person (students or staff).
     * Posted from the people-directory "Remarks" bulk action — the selected
     * row ids arrive as user_ids[] (the full cross-page selection).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_ids'   => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
            'category'   => ['nullable', 'in:' . implode(',', self::CATEGORIES)],
            'remark'     => ['required', 'string', 'max:2000'],
        ]);

        // Only keep ids that are real, non-deleted people in THIS tenant
        // (global scope already limits the query to the current tenant).
        $validIds = User::whereIn('id', $validated['user_ids'])
            ->where('is_delete', 0)
            ->pluck('id');

        if ($validIds->isEmpty()) {
            return back()->with('error', 'None of the selected people could be found.');
        }

        $now      = now();
        $authorId = auth()->id();
        $category = $validated['category'] ?? 'general';
        $remark   = trim($validated['remark']);

        $rows = $validIds->map(fn ($id) => [
            'tenant_id'  => tenant('id'),
            'user_id'    => $id,
            'category'   => $category,
            'remark'     => $remark,
            'created_by' => $authorId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        PeopleRemark::insert($rows);

        return back()->with('success', 'Remark added to ' . count($rows) . ' selected ' . \Illuminate\Support\Str::plural('person', count($rows)) . '.');
    }

    /** Remove a single remark (from the person's detail page). */
    public function destroy(PeopleRemark $remark)
    {
        $remark->delete();

        return back()->with('success', 'Remark removed.');
    }
}
