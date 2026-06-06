<?php

namespace App\Services\Finance;

use App\Models\Finance\DocumentTemplate;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\View;

class DocumentTemplateService
{
    /**
     * Get the active default template for a type.
     * If none configured, returns default layout config.
     */
    public function getTemplate(string $type): DocumentTemplate
    {
        $template = DocumentTemplate::defaultFor($type)->first();

        if (!$template) {
            $template = new DocumentTemplate([
                'template_type' => $type,
                'name'          => 'Default',
                'layout_config' => DocumentTemplate::defaultLayoutConfig(),
                'is_default'    => true,
                'is_active'     => true,
            ]);
        }

        return $template;
    }

    /**
     * Render a template type with data, returning an HTML string for PDF/print.
     */
    public function render(string $type, array $data): string
    {
        $template = $this->getTemplate($type);
        $config   = $template->layout_config ?? DocumentTemplate::defaultLayoutConfig();

        $schoolData = [
            'school_name'    => SiteSetting::get('school_name', 'Shikshara School'),
            'school_logo'    => SiteSetting::get('school_logo'),
            'school_address' => SiteSetting::get('school_address', ''),
            'school_phone'   => SiteSetting::get('school_phone', ''),
            'school_email'   => SiteSetting::get('school_email', ''),
            'school_pan'     => SiteSetting::get('school_pan', ''),
        ];

        $viewData = array_merge($data, $schoolData, ['config' => $config, 'template' => $template]);

        $viewName = match ($type) {
            'invoice'     => 'tenant.sms.admin.finance.invoices.print',
            'receipt'     => 'tenant.sms.admin.finance.payments.receipt_print',
            'credit_note' => 'tenant.sms.admin.finance.credit_notes.print',
            'debit_note'  => 'tenant.sms.admin.finance.debit_notes.print',
            'statement'   => 'tenant.sms.admin.finance.reports.student_statement',
            default       => throw new \InvalidArgumentException("Unknown template type: {$type}"),
        };

        return View::make($viewName, $viewData)->render();
    }

    /**
     * Save or update a template and mark it as default for its type (if flagged).
     */
    public function saveTemplate(array $data, ?int $templateId = null): DocumentTemplate
    {
        if (!empty($data['is_default'])) {
            // Unset all other defaults for this type
            DocumentTemplate::ofType($data['template_type'])
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        if ($templateId) {
            $template = DocumentTemplate::findOrFail($templateId);
            $template->update($data);
            return $template->fresh();
        }

        return DocumentTemplate::create($data + ['created_by' => auth()->id()]);
    }
}
