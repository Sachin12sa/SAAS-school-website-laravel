<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Helpers\ExportHelper;
use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\InventoryCategory;
use App\Models\InventoryProduct;
use App\Models\TransportFeeCollection;
use App\Models\User;
use App\Models\StudentAttendanceModel;
use App\Models\StudentFee;
use App\Models\TeacherAttendanceModel;
use App\Models\BookIssue;
use App\Models\HomeworkSubmitModel;
use App\Models\SavedReportView;
use App\Models\FeeType;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportsCenterController extends Controller
{
    public function index(Request $request)
    {
        $definitions = $this->definitions();
        abort_if($definitions->isEmpty(), 403);
        $activeKey = $definitions->has($request->get('report')) ? $request->get('report') : $definitions->keys()->first();
        $active = $definitions->get($activeKey);
        $payload = $this->build($activeKey, $request);
        $savedViews = SavedReportView::where('user_id', auth()->id())
            ->whereIn('report_key', $definitions->keys())
            ->orderBy('name')
            ->get();
        $selectedView = $request->filled('view')
            ? $savedViews->firstWhere('id', (int) $request->integer('view'))
            : null;
        $visibleColumns = collect($request->input('visible_columns', $selectedView?->visible_columns ?? $payload['columns']))
            ->filter(fn ($column) => in_array($column, $payload['columns'], true))
            ->values()
            ->all();
        $chartType = $request->get('chart_type', $selectedView?->chart_type ?? $payload['chart']['type']);

        return view('tenant.sms.admin.reports.workspace', [
            'definitions'  => $definitions,
            'activeKey'    => $activeKey,
            'active'       => $active,
            'savedViews'   => $savedViews,
            'selectedView' => $selectedView,
            'visibleColumns'=> $visibleColumns ?: $payload['columns'],
            'chartType'    => $chartType,
            'reportError'  => null,          // default — overridden by emptyReport() if needed
            ...$payload,
        ]);
    }


    public function storeView(Request $request)
    {
        $data=$request->validate([
            'report_key'=>'required|string',
            'name'=>'required|string|max:120',
            'visible_columns'=>'nullable|array',
            'chart_type'=>'nullable|string|max:40',
        ]);
        abort_unless($this->definitions()->has($data['report_key']), 403);
        SavedReportView::create([
            'user_id'=>auth()->id(),
            'report_key'=>$data['report_key'],
            'name'=>$data['name'],
            'filters'=>$request->except(['_token','name','visible_columns','chart_type','report_key']),
            'visible_columns'=>$data['visible_columns'] ?? [],
            'chart_type'=>$data['chart_type'] ?? null,
        ]);
        return back()->with('success','Report view saved.');
    }

    public function destroyView(SavedReportView $savedReportView)
    {
        abort_unless($savedReportView->user_id===auth()->id(),403);
        $savedReportView->delete();
        return back()->with('success','Saved view deleted.');
    }

    public function export(Request $request)
    {
        $definitions = $this->definitions();
        abort_if($definitions->isEmpty(), 403);
        $key = $definitions->has($request->get('report')) ? $request->get('report') : $definitions->keys()->first();
        $payload = $this->build($key, $request, true);
        $requestedColumns = collect($request->input('visible_columns', []))
            ->filter(fn ($column) => in_array($column, $payload['exportHeaders'], true))
            ->values();
        if ($requestedColumns->isNotEmpty()) {
            $indexes = $requestedColumns->map(fn ($column) => array_search($column, $payload['exportHeaders'], true));
            $payload['exportHeaders'] = $requestedColumns->all();
            $payload['exportRows'] = collect($payload['exportRows'])->map(
                fn ($row) => $indexes->map(fn ($index) => $row[$index] ?? null)->all()
            );
        }

        return ExportHelper::download(
            $payload['exportRows'],
            $payload['exportHeaders'],
            $key.'-report',
            $request->get('format', 'csv')
        );
    }

    private function definitions(): Collection
    {
        $user = auth()->user();
        return collect([
            'student_records' => [
                'group' => 'Students',
                'title' => 'Student Records',
                'description' => 'Enrollment, class, section, and student status overview.',
                'icon' => 'bi-people-fill',
                'filters' => ['search', 'class_id', 'section_id', 'status'], 'permissions'=>['student_record_report','students_records'],
            ],
            'student_attendance' => [
                'group' => 'Academics',
                'title' => 'Student Attendance',
                'description' => 'Attendance status, class trends, and student-level records.',
                'icon' => 'bi-calendar2-check-fill',
                'filters' => ['class_id', 'section_id', 'date_from', 'date_to'],
                'permissions'=>['daily_attendance','attendance_summary'],
            ],
            'employee_attendance' => [
                'group' => 'Academics',
                'title' => 'Employee Attendance',
                'description' => 'Attendance status and employee records across the selected period.',
                'icon' => 'bi-person-badge-fill',
                'filters' => ['date_from', 'date_to'],
                'permissions'=>['staff_absent_note','attendance_summary'],
            ],
            'homework_report' => [
                'group' => 'Academics',
                'title' => 'Homework Completion',
                'description' => 'Homework checklist completion and submission status.',
                'icon' => 'bi-journal-check',
                'filters' => ['status'],
                'permissions'=>['assignment_analytics'],
            ],
            'assignment_report' => [
                'group' => 'Academics',
                'title' => 'Assignment Performance',
                'description' => 'Assignment submission status and marks overview.',
                'icon' => 'bi-clipboard-data-fill',
                'filters' => ['status'],
                'permissions'=>['assignment_analytics'],
            ],
            'fee_collection' => [
                'group' => 'Finance',
                'title' => 'Fee Collection',
                'description' => 'Collected fees, payment methods, and fee-type performance.',
                'icon' => 'bi-receipt-cutoff',
                'filters' => ['date_from', 'date_to', 'payment_method'], 'permissions'=>['fee_report','finance_workspace'],
            ],
            'library_fines' => [
                'group' => 'Operations',
                'title' => 'Library Fines',
                'description' => 'Collected, unpaid, and waived library fines.',
                'icon' => 'bi-book-fill',
                'filters' => ['date_from', 'date_to'],
                'permissions'=>['library','library_issue_manage'],
            ],
            'inventory_stock' => [
                'group' => 'Operations',
                'title' => 'Inventory Stock',
                'description' => 'Stock quantity, valuation, and low-stock visibility.',
                'icon' => 'bi-box-seam-fill',
                'filters' => ['category_id'],
                'permissions'=>['inventory'],
            ],
            'hostel_occupancy' => [
                'group' => 'Operations',
                'title' => 'Hostel Occupancy',
                'description' => 'Room capacity, occupied beds, and available beds.',
                'icon' => 'bi-building-fill',
                'filters' => ['hostel_id'],
                'permissions'=>['hostel','hostel_rooms'],
            ],
            'transport_finance' => [
                'group' => 'Operations',
                'title' => 'Transport Finance',
                'description' => 'Monthly billing, collections, pending balance, and route performance.',
                'icon' => 'bi-bus-front-fill',
                'filters' => ['month', 'bus_id'],
                'permissions'=>['transport','transport_finance'],
            ],
            // ── New reports ──────────────────────────────────────────
            'exam_results' => [
                'group' => 'Academics',
                'title' => 'Exam Results',
                'description' => 'Class-wise pass/fail rates, GPA, and per-student result overview.',
                'icon' => 'bi-clipboard2-data-fill',
                'filters' => ['exam_id', 'class_id'],
                'permissions' => ['exams', 'result'],
            ],
            'staff_records' => [
                'group' => 'Students',
                'title' => 'Staff Records',
                'description' => 'Employee list with designation, department, joining date, and status.',
                'icon' => 'bi-person-badge-fill',
                'filters' => ['department_id', 'designation_id', 'status'],
                'permissions' => ['all_staffs', 'create_user', 'staff_view_only'],
            ],
            'fee_defaulters' => [
                'group' => 'Finance',
                'title' => 'Fee Defaulters',
                'description' => 'Students with unpaid or partially paid fee balances.',
                'icon' => 'bi-exclamation-triangle-fill',
                'filters' => ['class_id', 'section_id'],
                'permissions' => ['fee_report', 'finance_workspace'],
            ],
        ])->filter(function ($definition) use ($user) {
            $permissions = $definition['permissions'] ?? [];
            return $user && (empty($permissions) || $user->canAccessAny($permissions));
        });
    }

    private function build(string $key, Request $request, bool $forExport = false): array
    {
        try {
            return match ($key) {
                'student_attendance'  => $this->studentAttendance($request, $forExport),
                'employee_attendance' => $this->employeeAttendance($request, $forExport),
                'homework_report'     => $this->taskReport($request, $forExport, 'homework'),
                'assignment_report'   => $this->taskReport($request, $forExport, 'assignment'),
                'library_fines'       => $this->libraryFines($request, $forExport),
                'fee_collection'      => $this->feeCollection($request, $forExport),
                'inventory_stock'     => $this->inventoryStock($request, $forExport),
                'hostel_occupancy'    => $this->hostelOccupancy($request, $forExport),
                'transport_finance'   => $this->transportFinance($request, $forExport),
                'exam_results'        => $this->examResults($request, $forExport),
                'staff_records'       => $this->staffRecords($request, $forExport),
                'fee_defaulters'      => $this->feeDefaulters($request, $forExport),
                default               => $this->studentRecords($request, $forExport),
            };
        } catch (\Throwable $e) {
            \Log::warning("ReportsCenter [{$key}] error: " . $e->getMessage());
            return $this->emptyReport("Report failed: " . $e->getMessage());
        }
    }

    private function studentRecords(Request $request, bool $forExport): array
    {
        $query = User::query()->where('user_type', 3)->where('is_delete', 0)->with(['myClass', 'mySection'])
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.trim($request->search).'%';
                $q->where(fn ($inside) => $inside->where('name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('admission_number', 'like', $like)->orWhere('roll_number', 'like', $like));
            });
        $all = (clone $query)->get();
        return [
            'summary' => [
                ['label' => 'Students', 'value' => $all->count()],
                ['label' => 'Active', 'value' => $all->where('status', 1)->count()],
                ['label' => 'Inactive', 'value' => $all->where('status', 0)->count()],
                ['label' => 'Classes', 'value' => $all->pluck('class_id')->filter()->unique()->count()],
            ],
            'chart' => [
                'type' => 'bar',
                'title' => 'Students by class',
                'labels' => $all->groupBy(fn ($s) => $s->myClass?->name ?? 'Unassigned')->keys()->values(),
                'values' => $all->groupBy(fn ($s) => $s->myClass?->name ?? 'Unassigned')->map->count()->values(),
            ],
            'columns' => ['Student', 'Admission', 'Roll', 'Class', 'Section', 'Status'],
            'rows' => $forExport ? collect() : $query->orderBy('name')->paginate(20)->withQueryString(),
            'filtersData' => [
                'classes' => ClassModel::orderBy('name')->get(),
                'sections' => $request->filled('class_id') ? ClassSectionModel::where('class_id', $request->class_id)->orderBy('name')->get() : collect(),
            ],
            'exportHeaders' => ['Student','Admission','Roll','Class','Section','Status'],
            'exportRows' => $all->map(fn ($s) => [trim($s->name.' '.$s->last_name), $s->admission_number, $s->roll_number, $s->myClass?->name, $s->mySection?->name, $s->status ? 'Active' : 'Inactive']),
        ];
    }


    private function studentAttendance(Request $request, bool $forExport): array
    {
        $from = $request->get('date_from', now()->startOfMonth()->toDateString());
        $to = $request->get('date_to', now()->toDateString());
        $query = StudentAttendanceModel::query()
            ->with(['student', 'classRoom'])
            ->whereBetween('attendance_date', [$from, $to])
            ->when($request->filled('class_id'), fn($q)=>$q->where('class_id',$request->class_id))
            ->when($request->filled('section_id'), fn($q)=>$q->whereHas('student', fn($s)=>$s->where('section_id',$request->section_id)));
        $all = (clone $query)->get();
        $byStatus = $all->groupBy('attendance_type');
        $byClass = $all->groupBy(fn($r)=>$r->classRoom?->name ?? 'Unassigned');
        return [
            'summary'=>[
                ['label'=>'Records','value'=>$all->count()],
                ['label'=>'Present','value'=>$byStatus->get(1, collect())->count()],
                ['label'=>'Absent','value'=>$byStatus->get(2, collect())->count()],
                ['label'=>'Late / Half','value'=>$byStatus->get(3, collect())->count()+$byStatus->get(4, collect())->count()],
            ],
            'chart'=>['type'=>'bar','title'=>'Attendance records by class','labels'=>$byClass->keys()->values(),'values'=>$byClass->map->count()->values()],
            'columns'=>['Student','Class','Status','Date','Remarks'],
            'rows'=>$forExport?collect():$query->orderByDesc('attendance_date')->paginate(20)->withQueryString(),
            'filtersData'=>[
                'classes'=>ClassModel::orderBy('name')->get(),
                'sections'=>$request->filled('class_id')?ClassSectionModel::where('class_id',$request->class_id)->orderBy('name')->get():collect(),
                'date_from'=>$from,'date_to'=>$to,
            ],
            'exportHeaders'=>['Student','Class','Status','Date','Remarks'],
            'exportRows'=>$all->map(fn($r)=>[trim(($r->student?->name ?? '').' '.($r->student?->last_name ?? '')),$r->classRoom?->name,StudentAttendanceModel::typeMeta((int)$r->attendance_type)['label'] ?? $r->attendance_type,$r->attendance_date,$r->remarks]),
        ];
    }


    private function employeeAttendance(Request $request, bool $forExport): array
    {
        $from=$request->get('date_from',now()->startOfMonth()->toDateString());
        $to=$request->get('date_to',now()->toDateString());
        $query=TeacherAttendanceModel::with('teacher')->whereBetween('attendance_date',[$from,$to]);
        $all=(clone $query)->get(); $byStatus=$all->groupBy('attendance_type');
        return [
            'summary'=>[['label'=>'Records','value'=>$all->count()],['label'=>'Present','value'=>$byStatus->get(1,collect())->count()],['label'=>'Absent','value'=>$byStatus->get(2,collect())->count()],['label'=>'Late / Half','value'=>$byStatus->get(3,collect())->count()+$byStatus->get(4,collect())->count()]],
            'chart'=>['type'=>'doughnut','title'=>'Employee attendance status','labels'=>collect([1,2,3,4])->map(fn($i)=>TeacherAttendanceModel::typeMeta($i)['label']),'values'=>collect([1,2,3,4])->map(fn($i)=>$byStatus->get($i,collect())->count())],
            'columns'=>['Employee','Status','Date','Remarks'],
            'rows'=>$forExport?collect():$query->orderByDesc('attendance_date')->paginate(20)->withQueryString(),
            'filtersData'=>['date_from'=>$from,'date_to'=>$to],
            'exportHeaders'=>['Employee','Status','Date','Remarks'],
            'exportRows'=>$all->map(fn($r)=>[trim(($r->teacher?->name??'').' '.($r->teacher?->last_name??'')),TeacherAttendanceModel::typeMeta((int)$r->attendance_type)['label'],$r->attendance_date,$r->remarks]),
        ];
    }

    private function taskReport(Request $request, bool $forExport, string $type): array
    {
        $query=HomeworkSubmitModel::query()
            ->select('homework_submits.*','homeworks.title','homeworks.max_marks','users.name as student_name','users.last_name as student_last_name')
            ->join('homeworks','homeworks.id','=','homework_submits.homework_id')
            ->join('users','users.id','=','homework_submits.student_id')
            ->where('homeworks.task_type',$type)->where('homeworks.is_delete',0)
            ->when($request->filled('status'),fn($q)=>$q->where('homework_submits.status',$request->status));
        $all=(clone $query)->get(); $byStatus=$all->groupBy(fn($r)=>$r->status ?: 'unknown');
        return [
            'summary'=>[['label'=>'Submissions','value'=>$all->count()],['label'=>'Reviewed / Completed','value'=>$all->whereIn('status',$type==='assignment'?['reviewed','accepted']:['completed'])->count()],['label'=>'Pending','value'=>$all->where('status','pending')->count()],['label'=>'Needs Attention','value'=>$all->whereIn('status',$type==='assignment'?['needs_revision']:['incomplete'])->count()]],
            'chart'=>['type'=>'bar','title'=>ucfirst($type).' by status','labels'=>$byStatus->keys()->values(),'values'=>$byStatus->map->count()->values()],
            'columns'=>['Student','Task','Status','Marks'],
            'rows'=>$forExport?collect():$query->orderByDesc('homework_submits.id')->paginate(20)->withQueryString(),
            'filtersData'=>[],
            'exportHeaders'=>['Student','Task','Status','Marks'],
            'exportRows'=>$all->map(fn($r)=>[trim($r->student_name.' '.$r->student_last_name),$r->title,$r->status,$r->marks]),
        ];
    }

    private function libraryFines(Request $request, bool $forExport): array
    {
        $from=$request->get('date_from',now()->startOfMonth()->toDateString());
        $to=$request->get('date_to',now()->toDateString());
        $query=BookIssue::with(['book','member'])->where('is_delete',0)->where('status','returned')->whereBetween('return_date',[$from,$to])->where('fine_amount','>',0);
        $all=(clone $query)->get(); $byStatus=$all->groupBy(fn($r)=>$r->fine_status ?: 'unknown');
        return [
            'summary'=>[['label'=>'Fine Cases','value'=>$all->count()],['label'=>'Collected','value'=>'Rs. '.number_format((float)$all->where('fine_status','paid')->sum('fine_amount'),2)],['label'=>'Unpaid','value'=>'Rs. '.number_format((float)$all->where('fine_status','unpaid')->sum('fine_amount'),2)],['label'=>'Waived','value'=>'Rs. '.number_format((float)$all->where('fine_status','waived')->sum('fine_amount'),2)]],
            'chart'=>['type'=>'doughnut','title'=>'Fine status','labels'=>$byStatus->keys()->values(),'values'=>$byStatus->map(fn($g)=>(float)$g->sum('fine_amount'))->values()],
            'columns'=>['Member','Book','Fine','Status','Returned'],
            'rows'=>$forExport?collect():$query->orderByDesc('return_date')->paginate(20)->withQueryString(),
            'filtersData'=>['date_from'=>$from,'date_to'=>$to],
            'exportHeaders'=>['Member','Book','Fine','Status','Returned'],
            'exportRows'=>$all->map(fn($r)=>[trim(($r->member?->name??'').' '.($r->member?->last_name??'')),$r->book?->title,(float)$r->fine_amount,$r->fine_status,$r->return_date]),
        ];
    }

    private function feeCollection(Request $request, bool $forExport): array
    {
        $from = $request->get('date_from', now()->startOfMonth()->toDateString());
        $to   = $request->get('date_to',   now()->toDateString());

        // FIX: include all fees created in the period, not just paid ones
        $query = StudentFee::with(['student', 'feeType'])
            ->where('is_delete', 0)
            ->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->payment_method));

        $all     = (clone $query)->get();
        $paid    = $all->where('status', 'paid');
        $unpaid  = $all->where('status', '!=', 'paid');
        $byMethod = $paid->groupBy(fn ($r) => $r->payment_method ?: 'Unknown');

        return [
            'summary' => [
                ['label' => 'Total Billed',  'value' => 'Rs. ' . number_format((float) $all->sum('final_amount'), 2)],
                ['label' => 'Collected',     'value' => 'Rs. ' . number_format((float) $paid->sum('paid_amount'), 2)],
                ['label' => 'Unpaid',        'value' => 'Rs. ' . number_format((float) $unpaid->sum('final_amount'), 2)],
                ['label' => 'Payments',      'value' => $paid->count()],
            ],
            'chart' => [
                'type'   => 'doughnut',
                'title'  => 'Collection by payment method',
                'labels' => $byMethod->keys()->values(),
                'values' => $byMethod->map(fn ($g) => (float) $g->sum('paid_amount'))->values(),
            ],
            'columns' => ['Student', 'Fee Type', 'Billed', 'Paid', 'Status', 'Method', 'Date'],
            'rows'    => $forExport ? collect() : $query->orderByDesc('created_at')->paginate(20)->withQueryString(),
            'filtersData' => [
                'date_from' => $from, 'date_to' => $to,
                'fee_types' => FeeType::orderBy('name')->get(),
            ],
            'exportHeaders' => ['Student', 'Fee Type', 'Billed', 'Paid', 'Status', 'Method', 'Date'],
            'exportRows'    => $all->map(fn ($r) => [
                trim(($r->student?->name ?? '') . ' ' . ($r->student?->last_name ?? '')),
                $r->feeType?->name,
                (float) $r->final_amount,
                (float) $r->paid_amount,
                ucfirst($r->status),
                $r->payment_method ?: '—',
                $r->payment_date ?? '—',
            ]),
        ];
    }

    // ── NEW: Exam Results ─────────────────────────────────────────────────────
    private function examResults(Request $request, bool $forExport): array
    {
        $examId  = $request->get('exam_id');
        $classId = $request->get('class_id');

        $exams = \App\Models\ExamModel::where('is_delete', 0)->orderByDesc('id')->get(['id', 'name']);

        if (! $examId) {
            return array_merge($this->emptyReport('Select an exam above to view results.'), [
                'filtersData' => ['exams' => $exams, 'classes' => ClassModel::orderBy('name')->get()],
                'columns' => ['Student', 'Class', 'Total', '%', 'GPA', 'Result', 'Rank'],
            ]);
        }

        $positions = DB::table('exam_positions')
            ->where('exam_id', $examId)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->join('users', 'users.id', '=', 'exam_positions.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'exam_positions.class_id')
            ->select([
                'exam_positions.*',
                'users.name', 'users.last_name', 'users.admission_number',
                'classes.name as class_name',
            ])
            ->orderBy('exam_positions.class_rank')
            ->get();

        $total    = $positions->count();
        $passed   = $positions->where('is_pass', 1)->count();
        $failed   = $positions->where('is_pass', 0)->where('is_absent', 0)->count();
        $absent   = $positions->where('is_absent', 1)->count();
        $avgPct   = $total > 0 ? round($positions->avg('percentage'), 1) : 0;

        return [
            'summary' => [
                ['label' => 'Total Students', 'value' => $total],
                ['label' => 'Passed',         'value' => $passed . ($total ? ' (' . round($passed / $total * 100) . '%)' : '')],
                ['label' => 'Failed / NG',    'value' => $failed],
                ['label' => 'Avg. Percentage','value' => $avgPct . '%'],
            ],
            'chart' => [
                'type'   => 'doughnut',
                'title'  => 'Pass / Fail breakdown',
                'labels' => collect(['Pass', 'Fail', 'Absent']),
                'values' => collect([$passed, $failed, $absent]),
            ],
            'columns' => ['Student', 'Class', 'Total Marks', 'Percentage', 'GPA', 'Result', 'Rank'],
            'rows'    => $forExport ? collect() : collect($positions)->forPage(request('page', 1), 20),
            'filtersData' => [
                'exams'   => $exams,
                'classes' => ClassModel::orderBy('name')->get(),
            ],
            'exportHeaders' => ['Student', 'Admission', 'Class', 'Total Obtained', 'Total Marks', 'Percentage', 'GPA', 'Result', 'Rank'],
            'exportRows' => $positions->map(fn ($r) => [
                trim($r->name . ' ' . $r->last_name),
                $r->admission_number,
                $r->class_name ?? '—',
                round($r->total_obtained, 1),
                round($r->total_full_marks, 0),
                round($r->percentage, 1) . '%',
                $r->gpa ?? '—',
                $r->is_absent ? 'AB' : ($r->is_pass ? 'Pass' : 'Fail'),
                $r->class_rank ?? '—',
            ]),
        ];
    }

    // ── NEW: Staff Records ────────────────────────────────────────────────────
    private function staffRecords(Request $request, bool $forExport): array
    {
        $query = User::with(['designation', 'department'])
            ->whereIn('user_type', [2, 5, 6])
            ->where('is_delete', 0)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('designation_id'), fn ($q) => $q->where('designation_id', $request->designation_id));

        $all = (clone $query)->get();

        return [
            'summary' => [
                ['label' => 'Total Staff',   'value' => $all->count()],
                ['label' => 'Active',        'value' => $all->where('status', 1)->count()],
                ['label' => 'Inactive',      'value' => $all->where('status', 0)->count()],
                ['label' => 'Departments',   'value' => $all->pluck('department_id')->filter()->unique()->count()],
            ],
            'chart' => [
                'type'   => 'bar',
                'title'  => 'Staff by designation',
                'labels' => $all->groupBy(fn ($e) => $e->designation?->name ?? 'Unassigned')->keys()->values(),
                'values' => $all->groupBy(fn ($e) => $e->designation?->name ?? 'Unassigned')->map->count()->values(),
            ],
            'columns' => ['Name', 'Username', 'Designation', 'Department', 'Mobile', 'Status'],
            'rows'    => $forExport ? collect() : $query->orderBy('name')->paginate(20)->withQueryString(),
            'filtersData' => [
                'departments'  => \App\Models\Department::orderBy('name')->get(),
                'designations' => \App\Models\Designation::orderBy('name')->get(),
            ],
            'exportHeaders' => ['Name', 'Email', 'Username', 'Designation', 'Department', 'Mobile', 'Joining Date', 'Status'],
            'exportRows' => $all->map(fn ($e) => [
                trim($e->name . ' ' . $e->last_name),
                $e->email,
                $e->username,
                $e->designation?->name,
                $e->department?->name,
                $e->mobile_number,
                $e->joining_date,
                $e->status ? 'Active' : 'Inactive',
            ]),
        ];
    }

    // ── NEW: Fee Defaulters ───────────────────────────────────────────────────
    private function feeDefaulters(Request $request, bool $forExport): array
    {
        $query = StudentFee::with(['student.myClass', 'student.mySection', 'feeType'])
            ->where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->whereNotNull('student_id')
            ->when($request->filled('class_id'),   fn ($q) => $q->where('class_id',   $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('section_id', $request->section_id)));

        $all      = (clone $query)->get();
        $overdue  = $all->filter(fn ($r) => $r->due_date && $r->due_date < now()->toDateString());
        $total    = (float) $all->sum('final_amount') - (float) $all->sum('paid_amount');

        return [
            'summary' => [
                ['label' => 'Defaulters',      'value' => $all->pluck('student_id')->unique()->count()],
                ['label' => 'Total Balance',   'value' => 'Rs. ' . number_format($total, 2)],
                ['label' => 'Overdue Records', 'value' => $overdue->count()],
                ['label' => 'Overdue Balance', 'value' => 'Rs. ' . number_format((float) $overdue->sum('final_amount') - (float) $overdue->sum('paid_amount'), 2)],
            ],
            'chart' => [
                'type'   => 'bar',
                'title'  => 'Defaulters by class',
                'labels' => $all->groupBy(fn ($r) => $r->student?->myClass?->name ?? 'Unassigned')->keys()->values(),
                'values' => $all->groupBy(fn ($r) => $r->student?->myClass?->name ?? 'Unassigned')->map->count()->values(),
            ],
            'columns' => ['Student', 'Class', 'Fee Type', 'Balance', 'Due Date', 'Status'],
            'rows'    => $forExport ? collect() : $query->orderBy('due_date')->paginate(20)->withQueryString(),
            'filtersData' => [
                'classes'  => ClassModel::orderBy('name')->get(),
                'sections' => $request->filled('class_id') ? ClassSectionModel::where('class_id', $request->class_id)->orderBy('name')->get() : collect(),
            ],
            'exportHeaders' => ['Student', 'Admission', 'Class', 'Section', 'Fee Type', 'Balance', 'Due Date'],
            'exportRows' => $all->map(fn ($r) => [
                trim(($r->student?->name ?? '') . ' ' . ($r->student?->last_name ?? '')),
                $r->student?->admission_number,
                $r->student?->myClass?->name,
                $r->student?->mySection?->name,
                $r->feeType?->name,
                number_format((float) $r->final_amount - (float) $r->paid_amount, 2),
                $r->due_date ?? '—',
            ]),
        ];
    }

    // ── Empty report fallback ─────────────────────────────────────────────────
    private function emptyReport(string $message = 'No data available.'): array
    {
        return [
            'summary'      => [['label' => 'Status', 'value' => '—']],
            'chart'        => ['type' => 'bar', 'title' => '', 'labels' => collect(), 'values' => collect()],
            'columns'      => ['Info'],
            'rows'         => collect([]),
            'filtersData'  => [],
            'exportHeaders'=> ['Info'],
            'exportRows'   => collect([[$message]]),
            'reportError'  => $message,   // becomes $reportError in view via spread
        ];
    }

    private function inventoryStock(Request $request, bool $forExport): array
    {
        $query = InventoryProduct::with('category')->when($request->filled('category_id'), fn ($q) => $q->where('inventory_category_id', $request->category_id));
        $all = (clone $query)->get();
        $byCategory = $all->groupBy(fn ($p) => $p->category?->name ?? 'Unassigned');
        return [
            'summary' => [
                ['label' => 'Products', 'value' => $all->count()],
                ['label' => 'Units', 'value' => number_format((float)$all->sum('stock_qty'), 2)],
                ['label' => 'Stock Value', 'value' => 'Rs. '.number_format($all->sum(fn($p)=>(float)$p->stock_qty*(float)$p->purchase_price),2)],
                ['label' => 'Low Stock', 'value' => $all->filter(fn($p)=>(float)$p->stock_qty<=5)->count()],
            ],
            'chart' => ['type'=>'bar','title'=>'Stock value by category','labels'=>$byCategory->keys()->values(),'values'=>$byCategory->map(fn($g)=>round($g->sum(fn($p)=>(float)$p->stock_qty*(float)$p->purchase_price),2))->values()],
            'columns' => ['Product','Category','Qty','Purchase Price','Stock Value'],
            'rows' => $forExport ? collect() : $query->orderBy('name')->paginate(20)->withQueryString(),
            'filtersData' => ['categories'=>InventoryCategory::orderBy('name')->get()],
            'exportHeaders' => ['Product','Category','Qty','Purchase Price','Stock Value'],
            'exportRows' => $all->map(fn($p)=>[$p->name,$p->category?->name,(float)$p->stock_qty,(float)$p->purchase_price,(float)$p->stock_qty*(float)$p->purchase_price]),
        ];
    }

    private function hostelOccupancy(Request $request, bool $forExport): array
    {
        $query = HostelRoom::with('hostel')->withCount(['allotments as occupied_count'=>fn($q)=>$q->where('status','Active')])
            ->when($request->filled('hostel_id'), fn($q)=>$q->where('hostel_id',$request->hostel_id));
        $all = (clone $query)->get();
        $byHostel = $all->groupBy(fn($r)=>$r->hostel?->name ?? 'Unassigned');
        return [
            'summary' => [
                ['label'=>'Rooms','value'=>$all->count()],['label'=>'Capacity','value'=>(int)$all->sum('capacity')],['label'=>'Occupied','value'=>(int)$all->sum('occupied_count')],['label'=>'Available','value'=>(int)$all->sum(fn($r)=>max(0,$r->capacity-$r->occupied_count))],
            ],
            'chart'=>['type'=>'bar','title'=>'Occupied beds by hostel','labels'=>$byHostel->keys()->values(),'values'=>$byHostel->map(fn($g)=>(int)$g->sum('occupied_count'))->values()],
            'columns'=>['Hostel','Room','Capacity','Occupied','Available','Occupancy'],
            'rows'=>$forExport?collect():$query->orderBy('hostel_id')->orderBy('room_no')->paginate(20)->withQueryString(),
            'filtersData'=>['hostels'=>Hostel::orderBy('name')->get()],
            'exportHeaders'=>['Hostel','Room','Capacity','Occupied','Available','Occupancy %'],
            'exportRows'=>$all->map(fn($r)=>[$r->hostel?->name,$r->room_no,$r->capacity,$r->occupied_count,max(0,$r->capacity-$r->occupied_count),$r->capacity?round(($r->occupied_count/$r->capacity)*100,1):0]),
        ];
    }

    private function transportFinance(Request $request, bool $forExport): array
    {
        $month=$request->get('month', now()->format('Y-m'));
        $query=TransportFeeCollection::with(['route','bus'])->whereDate('billing_month',$month.'-01')->when($request->filled('bus_id'),fn($q)=>$q->where('bus_id',$request->bus_id));
        $all=(clone $query)->get();
        $byRoute=$all->groupBy(fn($r)=>$r->route?->route_name ?? $r->route?->name ?? 'Unassigned');
        return [
            'summary'=>[
                ['label'=>'Billed','value'=>'Rs. '.number_format((float)$all->sum('amount'),2)],['label'=>'Collected','value'=>'Rs. '.number_format((float)$all->sum('paid_amount'),2)],['label'=>'Pending','value'=>'Rs. '.number_format((float)$all->sum(fn($r)=>max(0,(float)$r->amount-(float)$r->paid_amount)),2)],['label'=>'Students','value'=>$all->pluck('student_id')->filter()->unique()->count()],
            ],
            'chart'=>['type'=>'bar','title'=>'Collection by route','labels'=>$byRoute->keys()->values(),'values'=>$byRoute->map(fn($g)=>(float)$g->sum('paid_amount'))->values()],
            'columns'=>['Route','Students','Billed','Collected','Pending'],
            'rows'=>$forExport?collect():$byRoute->map(function($g,$route){return (object)['route'=>$route,'students'=>$g->pluck('student_id')->filter()->unique()->count(),'billed'=>(float)$g->sum('amount'),'collected'=>(float)$g->sum('paid_amount'),'pending'=>(float)$g->sum(fn($r)=>max(0,(float)$r->amount-(float)$r->paid_amount))];})->values(),
            'filtersData'=>['buses'=>Bus::orderBy('bus_number')->get(),'month'=>$month],
            'exportHeaders'=>['Route','Students','Billed','Collected','Pending'],
            'exportRows'=>$byRoute->map(fn($g,$route)=>[$route,$g->pluck('student_id')->filter()->unique()->count(),(float)$g->sum('amount'),(float)$g->sum('paid_amount'),(float)$g->sum(fn($r)=>max(0,(float)$r->amount-(float)$r->paid_amount))])->values(),
        ];
    }
}
