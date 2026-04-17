<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsPageSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FrontendPageSectionController extends Controller
{
    public function index(string $page = 'home')
    {
        abort_unless(array_key_exists($page, CmsPageSection::PAGES), 404);

        $sections = CmsPageSection::forPage(tenant('id'), $page);
        $pages    = CmsPageSection::PAGES;

        return view('tenant.admin.frontend.page-section.index', compact('page', 'sections', 'pages'));
    }

    public function save(Request $request, string $page, string $section)
    {
        abort_unless(array_key_exists($page, CmsPageSection::PAGES), 404);

        $data = $request->except(['_token', '_method']);

        // Handle file uploads (photo, banner_photo, parallax_photo, etc.)
        $fileFields = ['photo', 'banner_photo', 'parallax_photo', 'about_photo', 'box_photo', 'admission_form'];
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                // Remove old file if exists
                $old = CmsPageSection::getSection(tenant('id'), $page, $section)[$field] ?? null;
                if ($old) Storage::disk('public')->delete($old);

                $path = $request->file($field)->store("tenant/cms/{$page}", 'public');
                $data[$field] = $path;
            } else {
                // Keep existing value if no new file uploaded
                $existing = CmsPageSection::getSection(tenant('id'), $page, $section)[$field] ?? null;
                if ($existing) $data[$field] = $existing;
                unset($data[$field]); // Remove from data if not set, keep existing
            }
        }

        // Re-merge file fields with existing data
        $existing = CmsPageSection::getSection(tenant('id'), $page, $section);
        foreach ($fileFields as $field) {
            if (!$request->hasFile($field) && isset($existing[$field])) {
                $data[$field] = $existing[$field];
            }
        }

        // Handle checkboxes / toggles
        $boolFields = ['show_website', 'print_attendance', 'print_grade_scale'];
        foreach ($boolFields as $field) {
            $data[$field] = $request->boolean($field) ? '1' : '0';
        }

        // Handle admission fields_setting (array of field enable/required)
        if ($section === 'fields_setting') {
            $data['active']   = $request->input('active', []);
            $data['required'] = $request->input('required', []);
        }

        // Handle statistics widgets
        if ($section === 'statistics') {
            $data['widgets'] = $request->input('widgets', []);
        }

        CmsPageSection::saveSection(tenant('id'), $page, $section, $data);

        return back()->with('success', 'Section saved successfully.');
    }
}
