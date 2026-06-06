<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmitCardTemplate;
use App\Models\ClassModel;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Admit Card Builder + Generator.
 *
 * Schools design their own admit-card template (header, logo, photo, fields,
 * instructions, signature) and print one per student with their exam schedule.
 */
class AdmitCardController extends Controller
{
    // ── Builder ──────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        return view('tenant.sms.admin.examination.admit_card.builder', [
            'templates'  => AdmitCardTemplate::orderByDesc('id')->get(),
            'editRecord' => $request->filled('edit') ? AdmitCardTemplate::find($request->integer('edit')) : null,
            'defaultHeader'       => $this->defaultHeader(),
            'defaultInstructions' => $this->defaultInstructions(),
            'builtIns'            => $this->builtInTemplates(),
        ]);
    }

    /**
     * One-click: create a real, editable template from a built-in preset.
     */
    public function useBuiltIn(Request $request, string $key)
    {
        $presets = $this->builtInTemplates();
        abort_unless(isset($presets[$key]), 404);

        $preset = $presets[$key];
        $template = AdmitCardTemplate::create($preset['config'] + [
            'name'       => $preset['name'],
            'style'      => $key,
            'header_content' => $this->defaultHeader(),
            'instructions'   => $this->defaultInstructions(),
            'status'     => true,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.report-card.admit-card.index', ['edit' => $template->id])
            ->with('success', "“{$preset['name']}” added. Customize it or print right away.");
    }

    /**
     * The premium, ready-to-use presets shipped with the system.
     * Each carries a distinct visual style + sensible field config.
     */
    private function builtInTemplates(): array
    {
        $base = [
            'page_layout' => 'a4_portrait', 'cards_per_page' => 2,
            'top_space' => 24, 'bottom_space' => 24, 'left_space' => 24, 'right_space' => 24,
            'show_photo' => true, 'photo_size' => 90,
            'show_roll_no' => true, 'show_symbol_no' => true, 'show_section' => true,
            'show_room' => true, 'show_schedule' => true,
        ];

        return [
            'classic' => [
                'name' => 'Classic Bordered',
                'desc' => 'Formal double-bordered card — the traditional school standard.',
                'accent' => '#0f172a',
                'config' => $base + ['style' => 'classic', 'accent_color' => '#0f172a', 'photo_style' => 'square', 'signature_label' => 'Principal'],
            ],
            'modern' => [
                'name' => 'Modern Accent',
                'desc' => 'Clean layout with a coloured accent bar — sharp and contemporary.',
                'accent' => '#1d4ed8',
                'config' => $base + ['style' => 'modern', 'accent_color' => '#1d4ed8', 'photo_style' => 'rounded', 'signature_label' => 'Exam Controller'],
            ],
            'elegant' => [
                'name' => 'Elegant Gradient',
                'desc' => 'Soft gradient header with refined typography — premium feel.',
                'accent' => '#7c3aed',
                'config' => $base + ['style' => 'elegant', 'accent_color' => '#7c3aed', 'photo_style' => 'circle', 'signature_label' => 'Vice Principal'],
            ],
            'official' => [
                'name' => 'Board Exam (Official)',
                'desc' => 'Heavy official styling for SEE/NEB exam centres — watermark + seals.',
                'accent' => '#b91c1c',
                'config' => $base + ['style' => 'official', 'accent_color' => '#b91c1c', 'photo_style' => 'square', 'signature_label' => 'Examination Controller'],
            ],
            'compact' => [
                'name' => 'Compact 4-up',
                'desc' => 'Dense 4-per-page layout — economical for large classes.',
                'accent' => '#0891b2',
                'config' => $base + ['style' => 'compact', 'accent_color' => '#0891b2', 'cards_per_page' => 4, 'photo_size' => 70, 'photo_style' => 'square', 'signature_label' => 'Class Teacher'],
            ],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:120'],
            'style'           => ['nullable', 'in:classic,modern,elegant,official,compact'],
            'accent_color'    => ['nullable', 'string', 'max:16'],
            'page_layout'     => ['required', 'in:a4_portrait,a4_landscape'],
            'cards_per_page'  => ['required', 'integer', 'in:1,2,4'],
            'top_space'       => ['required', 'integer', 'min:0', 'max:200'],
            'bottom_space'    => ['required', 'integer', 'min:0', 'max:200'],
            'left_space'      => ['required', 'integer', 'min:0', 'max:200'],
            'right_space'     => ['required', 'integer', 'min:0', 'max:200'],
            'photo_style'     => ['required', 'in:square,rounded,circle'],
            'photo_size'      => ['required', 'integer', 'min:40', 'max:200'],
            'signature_label' => ['nullable', 'string', 'max:80'],
            'header_content'  => ['nullable', 'string'],
            'instructions'    => ['nullable', 'string'],
            'logo_image'      => ['nullable', 'image', 'max:2048'],
            'background_image'=> ['nullable', 'image', 'max:4096'],
            'signature_image' => ['nullable', 'image', 'max:2048'],
        ]);

        // Checkbox toggles (default false when unchecked).
        foreach (['show_photo', 'show_roll_no', 'show_symbol_no', 'show_section', 'show_room', 'show_schedule'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        $data['signature_label'] = $data['signature_label'] ?: 'Exam Controller';
        $data['header_content']  = $data['header_content'] ?: $this->defaultHeader();
        $data['instructions']    = $data['instructions'] ?: $this->defaultInstructions();

        $template = $request->filled('id')
            ? AdmitCardTemplate::findOrFail($request->integer('id'))
            : new AdmitCardTemplate(['status' => true, 'created_by' => Auth::id()]);

        foreach (['logo_image', 'background_image', 'signature_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($template->{$field}) {
                    Storage::disk('public')->delete($template->{$field});
                }
                $data[$field] = $request->file($field)->store('admit-card-templates', 'public');
            } else {
                unset($data[$field]);
            }
        }

        $template->fill($data)->save();

        return redirect()->route('admin.report-card.admit-card.index')
            ->with('success', 'Admit card template saved.');
    }

    public function destroy(int $id)
    {
        $template = AdmitCardTemplate::findOrFail($id);
        foreach (['logo_image', 'background_image', 'signature_image'] as $field) {
            if ($template->{$field}) {
                Storage::disk('public')->delete($template->{$field});
            }
        }
        $template->delete();

        return redirect()->route('admin.report-card.admit-card.index')->with('success', 'Admit card template deleted.');
    }

    // ── Generator: pick exam + class → print ─────────────────────────────────

    public function generate(Request $request)
    {
        $exams      = ExamModel::where('is_delete', 0)->orderByDesc('id')->get();
        $classes    = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $templates  = AdmitCardTemplate::where('status', true)->orderByDesc('id')->get();

        return view('tenant.sms.admin.examination.admit_card.generate', compact('exams', 'classes', 'templates'));
    }

    public function render(Request $request)
    {
        $data = $request->validate([
            'exam_id'     => ['required', 'exists:exams,id'],
            'class_id'    => ['required', 'exists:classes,id'],
            'section_id'  => ['nullable', 'integer'],
            'template_id' => ['required', 'exists:admit_card_templates,id'],
        ]);

        $exam     = ExamModel::findOrFail($data['exam_id']);
        $class    = ClassModel::findOrFail($data['class_id']);
        $template = AdmitCardTemplate::findOrFail($data['template_id']);

        // Students of the class/section.
        $students = User::where('user_type', 3)->where('is_delete', 0)->where('status', 1)
            ->where('class_id', $data['class_id'])
            ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
            ->orderBy('roll_number')->orderBy('name')
            ->get();

        // Exam schedule (subject + date + time + room) for this exam/class.
        $schedule = ExamScheduleModel::with('subject:id,name')
            ->where('exam_id', $data['exam_id'])
            ->where('class_id', $data['class_id'])
            ->when(! empty($data['section_id']), fn ($q) => $q->where(fn ($w) => $w->where('section_id', $data['section_id'])->orWhereNull('section_id')))
            ->orderBy('exam_date')->orderBy('start_time')
            ->get();

        return view('tenant.sms.admin.examination.admit_card.print', compact(
            'exam', 'class', 'template', 'students', 'schedule'
        ));
    }

    // ── Defaults ─────────────────────────────────────────────────────────────

    private function defaultHeader(): string
    {
        return '<div style="font-size:20px;font-weight:800;letter-spacing:.5px">{{school_name}}</div>'
            . '<div style="font-size:11px;color:#555">{{school_address}}</div>';
    }

    private function defaultInstructions(): string
    {
        return "1. Bring this admit card to every examination.\n"
            . "2. Reach the exam hall 15 minutes before the start time.\n"
            . "3. Electronic devices are strictly prohibited.\n"
            . "4. Follow the invigilator's instructions at all times.";
    }
}
