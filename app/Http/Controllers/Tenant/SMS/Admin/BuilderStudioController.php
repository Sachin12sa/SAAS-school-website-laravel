<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;

class BuilderStudioController extends Controller
{
    public function index()
    {
        $tenant = tenant();
        $user = auth()->user();

        // Document Builder spans two independent plan features (certificate / id_cards).
        // Point its primary "Open" at whichever the plan actually has, so it never 403s.
        $documentBuilderRoute = ($tenant && $tenant->hasFeature('certificate'))
            ? 'admin.certificate.list'
            : 'admin.id-card.list';

        $builders = collect([
            [
                'group' => 'Operations',
                'title' => 'Form Builder',
                'description' => 'Create reusable forms for admissions, health intake, visitors, surveys, and school requests.',
                'icon' => 'bi-ui-checks',
                'route' => 'admin.form-builder.index',
                'tone' => 'sky',
                'actions' => [
                    ['label' => 'Forms', 'route' => 'admin.form-builder.index'],
                ],
            ],
            [
                'group' => 'Academics',
                'title' => 'Timetable Builder',
                'description' => 'Build the school day: operating hours, periods and breaks (time slots), classrooms, substitutions, and teacher workload.',
                'icon' => 'bi-clock-history',
                'route' => 'admin.smart-timetable.setup',
                'features' => ['smart_timetable'],
                'permissions' => ['smart_timetable'],
                'tone' => 'sky',
                'actions' => [
                    ['label' => 'Setup & Slots',   'route' => 'admin.smart-timetable.setup'],
                    ['label' => 'Substitutions',   'route' => 'admin.smart-timetable.substitutions'],
                    ['label' => 'Period Exchange', 'route' => 'admin.smart-timetable.exchanges'],
                    ['label' => 'Workload',        'route' => 'admin.smart-timetable.workload'],
                ],
            ],
            [
                'group' => 'Operations',
                'title' => 'Workflow Builder',
                'description' => 'Design approval chains for admissions, leave, purchases, hostel passes, and maintenance.',
                'icon' => 'bi-diagram-3-fill',
                'route' => 'admin.workflows.index',
                'tone' => 'emerald',
                'actions' => [
                    ['label' => 'Workflows', 'route' => 'admin.workflows.index'],
                    ['label' => 'Action Center', 'route' => 'admin.actions.index'],
                ],
            ],
            [
                'group' => 'Academics',
                'title' => 'Report Card Builder',
                'description' => 'Design marksheet templates, layouts, signatures, and result-card presentation.',
                'icon' => 'bi-file-earmark-richtext-fill',
                'route' => 'admin.report-card.templates',
                'features' => ['examination'],
                'tone' => 'rose',
                'actions' => [
                    ['label' => 'Templates', 'route' => 'admin.report-card.templates'],
                    ['label' => 'Print', 'route' => 'admin.report-card.print'],
                ],
            ],
            [
                'group' => 'Academics',
                'title' => 'Exam Builder',
                'description' => 'Create exams, configure terms, and shape schedules from one academic setup flow.',
                'icon' => 'bi-ui-checks-grid',
                'route' => 'admin.examination.exam.list',
                'features' => ['examination'],
                'tone' => 'emerald',
                'actions' => [
                    ['label' => 'Exam List', 'route' => 'admin.examination.exam.list'],
                    ['label' => 'Create Exam', 'route' => 'admin.examination.exam.add'],
                    ['label' => 'Schedule', 'route' => 'admin.examination.schedule'],
                ],
            ],
            [
                'group' => 'Website',
                'title' => 'Website Studio',
                'description' => 'Compose the public website: pages, homepage sections, hero media, menus, and global theme settings.',
                'icon' => 'bi-layout-text-window-reverse',
                'route' => 'admin.frontend.page-section.index',
                'features' => ['website'],
                'permissions' => ['website'],
                'tone' => 'violet',
                'actions' => [
                    ['label' => 'Pages', 'route' => 'admin.frontend.page-section.index'],
                    ['label' => 'Blocks', 'route' => 'admin.frontend.homepage-blocks.index'],
                    ['label' => 'Hero', 'route' => 'admin.frontend.heroes.index'],
                    ['label' => 'Menus', 'route' => 'admin.frontend.menus.index'],
                    ['label' => 'Theme', 'route' => 'admin.frontend.setting.index'],
                ],
            ],
            [
                'group' => 'Documents',
                'title' => 'Document Builder',
                'description' => 'Design certificate and ID-card templates, then generate them for students and staff.',
                'icon' => 'bi-grid-1x2-fill',
                'route' => $documentBuilderRoute,
                'features' => ['certificate', 'id_cards'],
                'tone' => 'amber',
                'actions' => [
                    ['label' => 'Certificates', 'route' => 'admin.certificate.list', 'feature' => 'certificate'],
                    ['label' => 'ID Cards', 'route' => 'admin.id-card.list', 'feature' => 'id_cards'],
                ],
            ],
            [
                'group' => 'Academics',
                'title' => 'Admit Card Builder',
                'description' => 'Design and generate exam admit cards for students by class and exam.',
                'icon' => 'bi-card-heading',
                'route' => 'admin.report-card.admit-card.index',
                'features' => ['examination'],
                'tone' => 'rose',
                'actions' => [
                    ['label' => 'Admit Cards', 'route' => 'admin.report-card.admit-card.index'],
                    ['label' => 'Generate', 'route' => 'admin.report-card.admit-card.generate'],
                ],
            ],
        ])->map(function (array $builder) use ($tenant, $user) {
            $featureKeys = $builder['features'] ?? [];
            $hasFeature = empty($featureKeys) || ! $tenant || collect($featureKeys)->contains(fn ($feature) => $tenant->hasFeature($feature));
            $hasPermission = empty($builder['permissions']) || ! $user || $user->canAccessAny($builder['permissions']);
            $routeExists = Route::has($builder['route']);

            $builder['actions'] = collect($builder['actions'] ?? [])
                ->filter(fn ($action) => Route::has($action['route'])
                    && (empty($action['feature']) || ! $tenant || $tenant->hasFeature($action['feature'])))
                ->map(fn ($action) => array_merge($action, ['url' => route($action['route'])]))
                ->values();

            return array_merge($builder, [
                'available' => $hasFeature && $hasPermission && $routeExists,
                'url' => $routeExists ? route($builder['route']) : '#',
                'locked_reason' => ! $hasFeature ? 'Not in current plan' : (! $hasPermission ? 'No permission' : 'Unavailable'),
            ]);
        });

        $availableBuilders = $builders->where('available', true)->values();
        $lockedBuilders = $builders->where('available', false)->values();
        $groups = $availableBuilders->groupBy('group');

        return view('tenant.sms.admin.builders.index', compact(
            'builders',
            'availableBuilders',
            'lockedBuilders',
            'groups',
        ));
    }
}
