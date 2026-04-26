<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentCategory;
use Illuminate\Http\Request;

/**
 * AdmissionCategoryController
 *
 * Manages student admission categories (split-pane: form + list).
 * Rule 3: Thin controller — validate, model call, return view/redirect.
 */
class AdmissionCategoryController extends Controller
{
    public function index()
    {
        $categories = StudentCategory::orderBy('name')->get();
        return view('tenant.sms.admin.admission.category', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        StudentCategory::create($data);
        return back()->with('success', 'Category added successfully.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        StudentCategory::findOrFail($id)->update($data);
        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(int $id)
    {
        StudentCategory::findOrFail($id)->delete();
        return back()->with('success', 'Category deleted successfully.');
    }
}
