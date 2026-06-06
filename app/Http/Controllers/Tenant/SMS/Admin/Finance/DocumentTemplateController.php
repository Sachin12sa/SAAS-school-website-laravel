<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\DocumentTemplate;
use App\Services\Finance\DocumentTemplateService;
use Illuminate\Http\Request;

class DocumentTemplateController extends Controller
{
    public function __construct(private DocumentTemplateService $service) {}

    public function index()
    {
        $templates = DocumentTemplate::orderBy('template_type')->orderByDesc('is_default')->get();
        return view('tenant.sms.admin.finance.templates.index', compact('templates'));
    }

    public function create()
    {
        return view('tenant.sms.admin.finance.templates.editor', [
            'template' => null,
            'defaults' => DocumentTemplate::defaultLayoutConfig(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateTemplate($request);
        $this->service->saveTemplate($data);

        return redirect()->route('admin.finance.templates.index')
            ->with('success', 'Document template created.');
    }

    public function edit(DocumentTemplate $template)
    {
        return view('tenant.sms.admin.finance.templates.editor', [
            'template' => $template,
            'defaults' => DocumentTemplate::defaultLayoutConfig(),
        ]);
    }

    public function update(Request $request, DocumentTemplate $template)
    {
        $data = $this->validateTemplate($request);
        $this->service->saveTemplate($data, $template->id);

        return redirect()->route('admin.finance.templates.index')
            ->with('success', 'Template updated.');
    }

    public function destroy(DocumentTemplate $template)
    {
        if ($template->is_default) {
            return back()->with('error', 'Cannot delete the default template. Set another as default first.');
        }
        $template->delete();
        return redirect()->route('admin.finance.templates.index')->with('success', 'Template deleted.');
    }

    public function setDefault(DocumentTemplate $template)
    {
        $this->service->saveTemplate(['is_default' => true, 'template_type' => $template->template_type], $template->id);
        return back()->with('success', "{$template->name} is now the default {$template->template_type} template.");
    }

    private function validateTemplate(Request $request): array
    {
        $data = $request->validate([
            'template_type'            => 'required|in:invoice,receipt,statement,credit_note,debit_note',
            'name'                     => 'required|string|max:255',
            'is_default'               => 'nullable|boolean',
            'is_active'                => 'nullable|boolean',
            'layout_config'            => 'nullable|array',
            'layout_config.show_logo'          => 'nullable|boolean',
            'layout_config.show_school_address'=> 'nullable|boolean',
            'layout_config.show_student_photo' => 'nullable|boolean',
            'layout_config.show_bank_details'  => 'nullable|boolean',
            'layout_config.show_qr_code'       => 'nullable|boolean',
            'layout_config.primary_color'      => 'nullable|string|max:20',
            'layout_config.footer_text'        => 'nullable|string|max:500',
        ]);

        $data['is_default'] = $request->boolean('is_default');
        $data['is_active']  = $request->boolean('is_active', true);

        return $data;
    }
}
