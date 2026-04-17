<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqAdminController extends Controller
{
    public function index()
    {
        $faqs = Faq::orderBy('sort_order')->get();
        return view('tenant.website.admin.faqs.index', compact('faqs'));
    }

    public function store(Request $request)
    {
        Faq::create($request->validate([
            'question'   => ['required', 'string', 'max:500'],
            'answer'     => ['required', 'string'],
            'is_visible' => ['nullable'],
            'sort_order' => ['nullable', 'integer'],
        ]) + ['is_visible' => $request->boolean('is_visible')]);

        return back()->with('success', 'FAQ added.');
    }

    public function update(Request $request, Faq $faq)
    {
        $faq->update($request->validate([
            'question'   => ['required', 'string', 'max:500'],
            'answer'     => ['required', 'string'],
            'is_visible' => ['nullable'],
        ]) + ['is_visible' => $request->boolean('is_visible')]);

        return back()->with('success', 'FAQ updated.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();
        return back()->with('success', 'FAQ deleted.');
    }

    public function sort(Request $request)
    {
        foreach ($request->validate(['ids' => 'required|array'])['ids'] as $order => $id) {
            Faq::where('id', $id)->update(['sort_order' => $order]);
        }
        return response()->json(['ok' => true]);
    }
}