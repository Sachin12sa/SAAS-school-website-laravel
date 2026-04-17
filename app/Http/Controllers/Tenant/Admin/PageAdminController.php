<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageBlock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PageAdminController extends Controller
{
    public function index()
    {
        $pages = Page::withCount('blocks')->latest()->get();
        return view('tenant.website.admin.page.index', compact('pages'));
    }

    public function create()
    {
        return view('tenant.website.admin.page.form');
    }

    public function store(Request $request)
    {
        Page::create($request->validate([
            'slug'             => ['required', 'string', 'max:100'],
            'title'            => ['required', 'string', 'max:200'],
            'content'          => ['nullable', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:400'],
            'is_visible'       => ['nullable'],
        ]) + ['is_visible' => $request->boolean('is_visible', true)]);

        return redirect()->route('admin.pages.index')->with('success', 'Page created.');
    }

    public function edit(Page $page)
    {
        $page->load('blocks');
        return view('tenant.website.admin.page.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $page->update($request->validate([
            'title'            => ['required', 'string', 'max:200'],
            'content'          => ['nullable', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:400'],
            'is_visible'       => ['nullable'],
        ]) + ['is_visible' => $request->boolean('is_visible', true)]);

        return back()->with('success', 'Page updated.');
    }

    public function destroy(Page $page)
    {
        $page->delete();
        return back()->with('success', 'Page deleted.');
    }

    // ── Block management ──────────────────────────────────────────

    public function addBlock(Request $request, Page $page)
    {
        PageBlock::create($request->validate([
            'type'       => ['required', 'in:hero,feature,text,gallery,cta,stats,testimonials,map'],
            'title'      => ['nullable', 'string', 'max:200'],
            'content'    => ['nullable', 'string'],
            'image_path' => ['nullable', 'string'],
            'is_visible' => ['nullable'],
        ]) + [
            'page_id'    => $page->id,
            'tenant_id'  => tenant('id'),
            'sort_order' => PageBlock::where('page_id', $page->id)->max('sort_order') + 1,
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return back()->with('success', 'Block added.');
    }

    public function updateBlock(Request $request, Page $page, PageBlock $block)
    {
        $block->update($request->validate([
            'title'      => ['nullable', 'string', 'max:200'],
            'content'    => ['nullable', 'string'],
            'is_visible' => ['nullable'],
        ]) + ['is_visible' => $request->boolean('is_visible', true)]);

        return back()->with('success', 'Block updated.');
    }

    public function deleteBlock(Page $page, PageBlock $block)
    {
        $block->delete();
        return back()->with('success', 'Block removed.');
    }

    public function sortBlocks(Request $request, Page $page)
    {
        foreach ($request->validate(['ids' => 'required|array'])['ids'] as $order => $id) {
            PageBlock::where('id', $id)->where('page_id', $page->id)
                     ->update(['sort_order' => $order]);
        }
        Cache::forget('home_page_' . tenant('id'));
        return response()->json(['ok' => true]);
    }
}