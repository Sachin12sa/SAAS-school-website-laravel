<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Bus;
use App\Models\CertificateTemplate;
use App\Models\ReceptionComplaint;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = trim((string) $request->string('q'));
        if (mb_strlen($query) < 2) {
            return response()->json(['groups' => []]);
        }

        $like = '%'.$query.'%';
        $groups = [];

        if ($user->canAccessAny(['student_profile_detail', 'students_records', 'student_record_report', 'student_add_update'])) {
            $students = User::query()
                ->where('user_type', 3)
                ->where('is_delete', 0)
                ->when((int) $user->user_type === 2, function ($studentQuery) use ($user) {
                    $scope = $user->teacherScope();
                    $sectionIds = $scope->assignedSectionIds();
                    $classIds = $scope->assignedClassIds();

                    if (! $sectionIds && ! $classIds) {
                        $studentQuery->whereRaw('1 = 0');
                        return;
                    }

                    $studentQuery->where(function ($q) use ($scope) {
                        $sectionIds = $scope->assignedSectionIds();
                        $classIds = $scope->assignedClassIds();

                        if ($sectionIds) {
                            $q->orWhereIn('section_id', $sectionIds);
                        }

                        if ($classIds) {
                            $q->orWhere(function ($classQuery) use ($classIds) {
                                $classQuery->whereIn('class_id', $classIds)->whereNull('section_id');
                            });
                        }
                    });
                })
                ->where(function ($builder) use ($like) {
                    $builder->where('name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('admission_number', 'like', $like)
                        ->orWhere('roll_number', 'like', $like);
                })
                ->limit(5)
                ->get();
            if ($students->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Students',
                    'icon' => 'bi-mortarboard-fill',
                    'items' => $students->map(fn ($student) => [
                        'title' => trim($student->name.' '.$student->last_name),
                        'subtitle' => 'Admission '.$student->admission_number.' · Roll '.$student->roll_number,
                        'url' => route('admin.students.show', $student),
                    ])->values(),
                ];
            }
        }

        if ($user->canAccessAny(['staff_assigned', 'all_staffs', 'staff_view_only', 'create_user'])) {
            $employees = User::query()
                ->where('user_type', 2)
                ->where('is_delete', 0)
                ->where(function ($builder) use ($like) {
                    $builder->where('name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('username', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->limit(5)
                ->get();
            if ($employees->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Employees',
                    'icon' => 'bi-person-workspace',
                    'items' => $employees->map(fn ($employee) => [
                        'title' => trim($employee->name.' '.$employee->last_name),
                        'subtitle' => $employee->username ?: $employee->email,
                        'url' => route('admin.employees.show', $employee->id),
                    ])->values(),
                ];
            }
        }

        if ($user->canAccessAny(['finance_workspace', 'fee_collection', 'fee_report'])) {
            $fees = StudentFee::with(['student', 'feeType'])
                ->where('is_delete', 0)
                ->where(function ($builder) use ($like) {
                    $builder->where('transaction_id', 'like', $like)
                        ->orWhereHas('student', fn ($student) => $student
                            ->where('name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('admission_number', 'like', $like));
                })
                ->latest()
                ->limit(5)
                ->get();
            if ($fees->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Fees',
                    'icon' => 'bi-cash-coin',
                    'items' => $fees->map(fn ($fee) => [
                        'title' => trim(($fee->student?->name ?? 'Student').' '.($fee->student?->last_name ?? '')),
                        'subtitle' => ($fee->feeType?->name ?? 'Fee').' · '.$fee->status.' · Rs. '.number_format((float) $fee->final_amount, 2),
                        'url' => route('admin.fee.student', $fee->student_id),
                    ])->values(),
                ];
            }
        }

        if ($user->canAccess('certificate_print')) {
            $certificates = CertificateTemplate::notDeleted()
                ->where('name', 'like', $like)
                ->limit(5)
                ->get();
            if ($certificates->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Certificate Templates',
                    'icon' => 'bi-patch-check-fill',
                    'items' => $certificates->map(fn ($template) => [
                        'title' => $template->name,
                        'subtitle' => ucfirst((string) $template->applicable_user).' · '.$template->page_layout_label,
                        'url' => route('admin.certificate.edit', $template->id),
                    ])->values(),
                ];
            }
        }

        if ($user->canAccess('reception')) {
            $complaints = ReceptionComplaint::query()
                ->where(function ($builder) use ($like) {
                    $builder->where('complainant_name', 'like', $like)
                        ->orWhere('mobile_no', 'like', $like)
                        ->orWhere('description', 'like', $like);
                })
                ->latest()
                ->limit(5)
                ->get();
            if ($complaints->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Complaints',
                    'icon' => 'bi-chat-left-text-fill',
                    'items' => $complaints->map(fn ($complaint) => [
                        'title' => $complaint->complainant_name,
                        'subtitle' => ucfirst($complaint->status).' · '.$complaint->mobile_no,
                        'url' => route('admin.reception.complaints'),
                    ])->values(),
                ];
            }
        }

        if ($user->canAccessAny(['library', 'library_manage', 'library_issue_manage'])) {
            $books = Book::query()
                ->where('is_delete', 0)
                ->where(function ($builder) use ($like) {
                    $builder->where('title', 'like', $like)
                        ->orWhere('author', 'like', $like)
                        ->orWhere('isbn', 'like', $like)
                        ->orWhere('accession_number', 'like', $like);
                })
                ->limit(5)
                ->get();
            if ($books->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Books',
                    'icon' => 'bi-book-fill',
                    'items' => $books->map(fn ($book) => [
                        'title' => $book->title,
                        'subtitle' => ($book->author ?: 'Unknown author').' · '.($book->accession_number ?: 'No accession'),
                        'url' => route('admin.library.book.edit', $book->id),
                    ])->values(),
                ];
            }
        }

        if ($user->canAccessAny(['transport', 'transport_buses'])) {
            $buses = Bus::query()
                ->where(function ($builder) use ($like) {
                    $builder->where('bus_number', 'like', $like)
                        ->orWhere('model', 'like', $like)
                        ->orWhere('driver_name', 'like', $like);
                })
                ->limit(5)
                ->get();
            if ($buses->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Buses',
                    'icon' => 'bi-bus-front-fill',
                    'items' => $buses->map(fn ($bus) => [
                        'title' => $bus->bus_number,
                        'subtitle' => ($bus->model ?: 'Bus').' · '.$bus->driver_name,
                        'url' => route('admin.transport.buses'),
                    ])->values(),
                ];
            }
        }

        return response()->json(['groups' => $groups]);
    }
}
