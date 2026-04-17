<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeacherWebsite;
use Illuminate\Http\Request;

class TeacherAdminController extends Controller
{
    public function index()
    {
        $teachers = TeacherWebsite::ordered()->paginate(20);
        return view('tenant.website.admin.teachers.index', compact('teachers'));
    }

    public function create()
    {
        return view('tenant.website.admin.teachers.form');
    }

    public function store(Request $request)
    {
        TeacherWebsite::create($this->validated($request));
        return redirect()->route('admin.teachers.index')->with('success', 'Teacher added.');
    }

    public function edit(TeacherWebsite $teacher)
    {
        return view('tenant.website.admin.teachers.form', compact('teacher'));
    }

    public function update(Request $request, TeacherWebsite $teacher)
    {
        $teacher->update($this->validated($request));
        return redirect()->route('admin.teachers.index')->with('success', 'Teacher updated.');
    }

    public function destroy(TeacherWebsite $teacher)
    {
        $teacher->delete();
        return back()->with('success', 'Teacher removed.');
    }

    // Called via POST /admin/teachers/sort — receives ordered array of IDs
    public function sort(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        foreach ($request->ids as $order => $id) {
            TeacherWebsite::where('id', $id)->update(['sort_order' => $order]);
        }
        return response()->json(['ok' => true]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:150'],
            'department'  => ['nullable', 'string', 'max:150'],
            'bio'         => ['nullable', 'string'],
            'email'       => ['nullable', 'email'],
            'facebook'    => ['nullable', 'url'],
            'twitter'     => ['nullable', 'url'],
            'is_featured' => ['nullable'],
            'sort_order'  => ['nullable', 'integer'],
            'photo'       => ['nullable', 'image', 'max:2048'],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('tenant/teachers', 'public');
        } else {
            unset($data['photo']);
        }

        return $data;
    }
}