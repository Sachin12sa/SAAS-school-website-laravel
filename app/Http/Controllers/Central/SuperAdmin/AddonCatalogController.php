<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AddonCatalog;
use Illuminate\Http\Request;

class AddonCatalogController extends Controller
{
    public function index()
    {
        $addons = AddonCatalog::orderBy('sort_order')->get();
        return view('central.superadmin.addons.index', compact('addons'));
    }

    public function update(Request $request, AddonCatalog $addon)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price'       => ['required', 'integer', 'min:0'],
            'badge'       => ['nullable', 'string', 'max:20'],
            'is_active'   => ['nullable'],
        ]);

        $addon->update([
            'name'        => $data['name'],
            'description' => $data['description'] ?? $addon->description,
            'price'       => $data['price'],
            'badge'       => $data['badge'] ?: null,
            'is_active'   => $request->boolean('is_active'),
        ]);

        return back()->with('success', "\"{$addon->name}\" updated.");
    }
}
