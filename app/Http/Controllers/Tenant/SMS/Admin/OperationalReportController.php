<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Hostel;
use App\Models\HostelAllotment;
use App\Models\HostelRoom;
use App\Models\InventoryProduct;
use App\Models\TransportFeeCollection;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\User;
use App\Helpers\ExportHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationalReportController extends Controller
{

    public function studentRecords(Request $request)
    {
        $students = User::query()
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->with(['myClass', 'mySection'])
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.trim($request->search).'%';
                $q->where(fn ($inside) => $inside->where('name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('admission_number', 'like', $like)
                    ->orWhere('roll_number', 'like', $like));
            });

        $rows = (clone $students)->get();
        $summary = [
            'students' => $rows->count(),
            'active' => $rows->where('status', 1)->count(),
            'inactive' => $rows->where('status', 0)->count(),
            'classes' => $rows->pluck('class_id')->filter()->unique()->count(),
        ];
        $classDistribution = $rows->groupBy(fn ($student) => $student->myClass?->name ?? 'Unassigned')
            ->map(fn ($group, $label) => ['label' => $label, 'value' => $group->count()])
            ->sortByDesc('value')->values();

        return view('tenant.sms.admin.reports.student_records', [
            'records' => $students->orderBy('name')->paginate(20)->withQueryString(),
            'summary' => $summary,
            'classDistribution' => $classDistribution,
            'classes' => ClassModel::orderBy('name')->get(),
            'sections' => $request->filled('class_id') ? ClassSectionModel::where('class_id', $request->class_id)->orderBy('name')->get() : collect(),
        ]);
    }

    public function exportStudentRecords(Request $request)
    {
        $rows = User::query()
            ->where('user_type', 3)->where('is_delete', 0)
            ->with(['myClass', 'mySection'])
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->get()
            ->map(fn ($student) => [
                trim($student->name.' '.$student->last_name),
                $student->admission_number,
                $student->roll_number,
                $student->myClass?->name,
                $student->mySection?->name,
                $student->status ? 'Active' : 'Inactive',
            ]);

        return ExportHelper::download($rows, ['Student','Admission No','Roll No','Class','Section','Status'], 'student-records-report', $request->get('format','csv'));
    }
    public function inventoryStock(Request $request)
    {
        $products = InventoryProduct::with('category')
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_category_id', $request->category_id))
            ->orderBy('name')
            ->get();

        $summary = [
            'products' => $products->count(),
            'units' => (float) $products->sum('stock_qty'),
            'stock_value' => (float) $products->sum(fn ($p) => (float) $p->stock_qty * (float) $p->purchase_price),
            'low_stock' => $products->filter(fn ($p) => (float) $p->stock_qty <= 5)->count(),
        ];
        $categories = \App\Models\InventoryCategory::orderBy('name')->get();

        return view('tenant.sms.admin.reports.inventory_stock', compact('products', 'summary', 'categories'));
    }

    public function hostelOccupancy(Request $request)
    {
        $rooms = HostelRoom::with('hostel')
            ->withCount(['allotments as occupied_count' => fn ($q) => $q->where('status', 'Active')])
            ->when($request->filled('hostel_id'), fn ($q) => $q->where('hostel_id', $request->hostel_id))
            ->orderBy('hostel_id')
            ->orderBy('room_no')
            ->get();

        $summary = [
            'rooms' => $rooms->count(),
            'capacity' => (int) $rooms->sum('capacity'),
            'occupied' => (int) $rooms->sum('occupied_count'),
            'available' => (int) $rooms->sum(fn ($r) => max(0, $r->capacity - $r->occupied_count)),
        ];
        $summary['occupancy_rate'] = $summary['capacity'] > 0 ? round(($summary['occupied'] / $summary['capacity']) * 100, 1) : 0;
        $hostels = Hostel::orderBy('name')->get();

        return view('tenant.sms.admin.reports.hostel_occupancy', compact('rooms', 'summary', 'hostels'));
    }

    public function transportFinance(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        $collections = TransportFeeCollection::with(['bus', 'route'])
            ->whereDate('billing_month', $month.'-01')
            ->when($request->filled('bus_id'), fn ($q) => $q->where('bus_id', $request->bus_id))
            ->get();

        $summary = [
            'billed' => (float) $collections->sum('amount'),
            'collected' => (float) $collections->sum('paid_amount'),
            'pending' => (float) $collections->sum(fn ($r) => max(0, (float) $r->amount - (float) $r->paid_amount)),
            'students' => $collections->pluck('student_id')->filter()->unique()->count(),
        ];

        $byRoute = $collections->groupBy('bus_route_id')->map(function ($rows) {
            $first = $rows->first();
            return [
                'route' => $first->route?->name ?? 'Unassigned',
                'billed' => (float) $rows->sum('amount'),
                'collected' => (float) $rows->sum('paid_amount'),
                'pending' => (float) $rows->sum(fn ($r) => max(0, (float) $r->amount - (float) $r->paid_amount)),
                'students' => $rows->pluck('student_id')->filter()->unique()->count(),
            ];
        })->sortByDesc('billed')->values();

        $buses = Bus::orderBy('bus_number')->get();

        return view('tenant.sms.admin.reports.transport_finance', compact('month', 'summary', 'byRoute', 'buses'));
    }
}
