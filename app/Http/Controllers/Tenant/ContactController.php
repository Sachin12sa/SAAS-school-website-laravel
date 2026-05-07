<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsPageSection;
use App\Models\Contact;
use App\Models\PageHero;
use App\Support\WebsiteTemplate;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show()
    {
        $sections = CmsPageSection::forPage(tenant('id'), 'contact');
        $hero     = PageHero::forPage('contact');
        return view(WebsiteTemplate::view('contact'), compact('sections', 'hero'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'email'   => ['required', 'email', 'max:200'],
            'phone'   => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        Contact::create($data);

        return back()->with('success', 'Thank you! We will get back to you soon.');
    }
}
