<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomForm;
use App\Models\CustomFormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormBuilderController extends Controller
{
    public const FIELD_TYPES = [
        'text' => 'Short text',
        'textarea' => 'Long text',
        'email' => 'Email',
        'phone' => 'Phone',
        'number' => 'Number',
        'date' => 'Date',
        'select' => 'Dropdown',
        'radio' => 'Radio choices',
        'checkbox' => 'Checkboxes',
        'file' => 'File upload',
    ];

    public const PURPOSES = [
        'general' => 'General',
        'admission' => 'Admission',
        'health' => 'Health',
        'visitor' => 'Visitor',
        'survey' => 'Survey',
        'request' => 'Request',
    ];

    public function index()
    {
        return view('tenant.sms.admin.form_builder.index', [
            'forms' => CustomForm::withCount('submissions')->latest()->get(),
            'fieldTypes' => self::FIELD_TYPES,
            'purposes' => self::PURPOSES,
        ]);
    }

    public function store(Request $request)
    {
        CustomForm::create($this->validated($request) + ['created_by' => auth()->id()]);
        return back()->with('success', 'Form created.');
    }

    public function edit(CustomForm $form)
    {
        return view('tenant.sms.admin.form_builder.edit', [
            'form' => $form,
            'fieldTypes' => self::FIELD_TYPES,
            'purposes' => self::PURPOSES,
        ]);
    }

    public function update(Request $request, CustomForm $form)
    {
        $form->update($this->validated($request, $form));
        return redirect()->route('admin.form-builder.index')->with('success', 'Form updated.');
    }

    public function destroy(CustomForm $form)
    {
        $form->delete();
        return back()->with('success', 'Form deleted.');
    }

    public function preview(CustomForm $form)
    {
        return view('tenant.sms.admin.form_builder.preview', compact('form'));
    }

    /**
     * Public form view — accessible by students, parents, and anonymous visitors.
     * Uses the same preview template but renders outside the admin shell.
     */
    public function publicPreview(CustomForm $form)
    {
        abort_unless($form->is_active, 404, 'This form is not currently accepting responses.');
        return view('tenant.sms.admin.form_builder.preview', compact('form') + [
            'isPublic'   => true,
            'submitRoute'=> 'admin.form-builder.public.submit',
        ]);
    }

    public function submissions(CustomForm $form)
    {
        return view('tenant.sms.admin.form_builder.submissions', [
            'form' => $form,
            'submissions' => $form->submissions()->latest('submitted_at')->paginate(20),
        ]);
    }

    public function submit(Request $request, CustomForm $form)
    {
        abort_unless($form->is_active, 404);
        $rules = [];
        foreach ($form->fields ?? [] as $field) {
            $key = $field['key'];
            $rules[$key] = [$field['required'] ? 'required' : 'nullable'];
            if (($field['type'] ?? null) === 'email')  $rules[$key][] = 'email';
            if (($field['type'] ?? null) === 'number') $rules[$key][] = 'numeric';
            if (($field['type'] ?? null) === 'date')   $rules[$key][] = 'date';
            if (($field['type'] ?? null) === 'checkbox') $rules[$key][] = 'array';
            // Audit C1 FIX: restrict to safe document/image types — blocks PHP, shell scripts, executables
            // Never allow server-executable file types to be uploaded through dynamic forms
            if (($field['type'] ?? null) === 'file')   $rules[$key][] = 'file|max:5120|mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,gif,webp';
            // BUG FIX: phone field now validates as phone number
            if (($field['type'] ?? null) === 'phone')  $rules[$key][] = 'regex:/^[\d\s\+\-\(\)]{7,20}$/';
        }
        $validated = $request->validate($rules);
        foreach (($form->fields ?? []) as $field) {
            if (($field['type'] ?? null) === 'file' && $request->hasFile($field['key'])) {
                $validated[$field['key']] = $request->file($field['key'])->store('custom-forms', 'public');
            }
        }
        CustomFormSubmission::create([
            'custom_form_id' => $form->id,
            'submitted_by' => auth()->id(),
            'payload' => $validated,
            'submitted_at' => now(),
        ]);
        return back()->with('success', 'Response submitted.');
    }

    private function validated(Request $request, ?CustomForm $form = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'slug' => ['nullable','string','max:180', Rule::unique('custom_forms','slug')->ignore($form?->id)->where(fn($q)=>$q->where('tenant_id', tenant('id')))],
            'purpose' => ['required', Rule::in(array_keys(self::PURPOSES))],
            'description' => 'nullable|string',
            'fields_json' => 'required|string',
            'is_active' => 'nullable|boolean',
        ]);
        $fields = json_decode($data['fields_json'], true);
        if (! is_array($fields) || count($fields) === 0) {
            throw ValidationException::withMessages(['fields_json' => 'Add at least one field.']);
        }
        $allowed = array_keys(self::FIELD_TYPES);
        $keys = [];
        $fields = collect($fields)->map(function ($field) use (&$keys, $allowed) {
            $label = trim((string)($field['label'] ?? ''));
            $type = (string)($field['type'] ?? 'text');
            if ($label === '' || ! in_array($type, $allowed, true)) {
                throw ValidationException::withMessages(['fields_json' => 'Each field needs a label and valid type.']);
            }
            $key = Str::slug((string)($field['key'] ?? $label), '_');
            if (in_array($key, $keys, true)) {
                throw ValidationException::withMessages(['fields_json' => 'Field keys must be unique.']);
            }
            $keys[] = $key;
            return [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'required' => (bool)($field['required'] ?? false),
                'placeholder' => trim((string)($field['placeholder'] ?? '')),
                'options' => collect($field['options'] ?? [])->filter()->values()->all(),
            ];
        })->values()->all();
        unset($data['fields_json']);
        $data['slug'] = $data['slug'] ? Str::slug($data['slug']) : null;
        $data['fields'] = $fields;
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
