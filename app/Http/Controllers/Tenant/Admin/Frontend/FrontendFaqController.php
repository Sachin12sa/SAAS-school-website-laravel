<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FrontendFaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::orderBy('sort_order')->orderByDesc('id')->get();
        return view('tenant.admin.frontend.faq.index', compact('faqs'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'question' => 'required|string|max:500',
            'answer'   => 'required|string',
        ]);

        $data['tenant_id'] = tenant('id');
        Faq::create($data);

        return redirect()->route('admin.frontend.faqs.index')
                         ->with('success', 'FAQ added.');
    }

    public function update(Request $request, Faq $faq)
    {
        $data = $request->validate([
            'question' => 'required|string|max:500',
            'answer'   => 'required|string',
        ]);

        $faq->update($data);

        return redirect()->route('admin.frontend.faqs.index')
                         ->with('success', 'FAQ updated.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();
        return redirect()->route('admin.frontend.faqs.index')
                         ->with('success', 'FAQ deleted.');
    }
}
