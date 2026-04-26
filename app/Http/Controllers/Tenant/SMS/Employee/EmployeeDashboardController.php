<?php

namespace App\Http\Controllers\Tenant\SMS\Employee;

use App\Http\Controllers\Controller;
use App\Models\HomeworkModel;
use Illuminate\Support\Facades\Auth;

class EmployeeDashboardController extends Controller
{
    public function index()
    {
        $user     = Auth::user();
        $userType = (int) $user->user_type;

        $data = ['header_title' => 'Dashboard'];

        if ($userType === 2) {
            try {
                $scope      = $user->teacherScope();
                $studentIds = $scope->assignedStudentIds();
                $classIds   = $scope->assignedClassIds();

                $data['TotalStudent']  = count($studentIds);
                $data['TotalSubject']  = \DB::table('class_subject_timetables')
                    ->where('teacher_id', $user->id)
                    ->where('tenant_id', tenant('id'))
                    ->distinct()
                    ->count('subject_id');
                $data['TotalHomework'] = $classIds
                    ? HomeworkModel::whereIn('class_id', $classIds)->where('is_delete', 0)->count()
                    : 0;
                $data['TotalNotice']   = 0;
            } catch (\Throwable $e) {
                $data += ['TotalStudent' => 0, 'TotalSubject' => 0, 'TotalHomework' => 0, 'TotalNotice' => 0];
            }
        }

        return view('tenant.sms.employee.dashboard', $data);
    }
}
