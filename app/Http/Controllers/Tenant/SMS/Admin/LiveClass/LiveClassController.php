<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\LiveClass;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\LiveClassModel;
use App\Models\LiveClassProviderSetting;
use App\Models\User;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\HigherEd\Batch as HEBatch;
use App\Services\VideoConferencing\GoogleMeetService;
use App\Services\VideoConferencing\ZoomService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class LiveClassController extends Controller
{
    public function index(Request $request)
    {
        $classes = $this->classesForUser($request->user());
        $programs = HEProgram::orderBy('name')->get();

        $records = LiveClassModel::with(['classModel', 'section', 'teacher', 'creator', 'heProgram', 'heBatch'])
            ->when($request->filled('provider'), fn ($q) => $q->where('provider', $request->provider))
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->program_id))
            ->when($request->filled('batch_id'), fn ($q) => $q->where('batch_id', $request->batch_id))
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->date))
            ->when($request->user()->user_type === 2, function ($q) use ($request) {
                $scope = $request->user()->teacherScope();
                $q->where(function ($inner) use ($scope, $request) {
                    $inner->where('teacher_id', $request->user()->id)
                        ->orWhereIn('section_id', $scope->assignedSectionIds())
                        ->orWhereIn('class_id', $scope->assignedClassIds());
                });
            })
            ->orderByDesc('starts_at')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.sms.admin.live_class.index', [
            'records'   => $records,
            'classes'   => $classes,
            'programs'  => $programs,
            'heBatches' => $request->filled('program_id') ? HEBatch::where('program_id', $request->program_id)->orderBy('name')->get() : collect(),
            'sections'  => $request->filled('class_id') ? ClassSectionModel::getSectionsByClass((int) $request->class_id) : collect(),
            'heEnabled' => tenant()->hasFeature('higher_education'),
        ]);
    }

    public function create(Request $request)
    {
        return view('tenant.sms.admin.live_class.create', [
            'classes'   => $this->classesForUser($request->user()),
            'programs'  => HEProgram::orderBy('name')->get(),
            'teachers'  => User::where('user_type', 2)->where('status', 1)->where('is_delete', 0)->orderBy('name')->get(),
            'providers' => $this->enabledProviders(),
            'heEnabled' => tenant()->hasFeature('higher_education'),
        ]);
    }

    public function store(Request $request, ZoomService $zoom, GoogleMeetService $googleMeet)
    {
        $providers = implode(',', array_keys($this->enabledProviders()));
        $isHE = $request->input('he_mode') === 'higher_ed';

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'provider' => ['required', Rule::in(array_keys($this->enabledProviders()))],
            'he_mode' => ['nullable', 'string'],
            'class_id' => [$isHE ? 'nullable' : 'required', 'nullable', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
            'section_id' => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))],
            'program_id' => ['nullable', 'integer'],
            'batch_id' => ['nullable', 'integer'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', tenant('id'))->where('user_type', 2)],
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'send_notification_sms' => ['nullable', 'boolean'],
        ], [
            'provider.in' => "Enable at least one live class provider first. Available providers: {$providers}.",
        ]);

        if (! $isHE) {
            $this->authorizeClassAccess($request->user(), (int) $data['class_id'], isset($data['section_id']) ? (int) $data['section_id'] : null);
        }

        $timezone = config('app.timezone', 'Asia/Kathmandu');
        $startsAt = Carbon::parse($data['date'] . ' ' . $data['start_time'], $timezone);
        $endsAt = $startsAt->copy()->addMinutes((int) $data['duration_minutes']);
        $setting = LiveClassProviderSetting::provider($data['provider']);

        if ($isHE && ! empty($data['program_id'])) {
            $students = User::where('user_type', 3)->where('status', 1)->where('is_delete', 0)
                ->whereHas('programEnrollments', function ($q) use ($data) {
                    $q->where('program_id', $data['program_id'])->where('status', 'active');
                    if (! empty($data['batch_id'])) {
                        $q->where('batch_id', $data['batch_id']);
                    }
                })
                ->whereNotNull('email')
                ->get(['email', 'name', 'last_name']);
        } else {
            $students = User::where('user_type', 3)
                ->where('status', 1)
                ->where('is_delete', 0)
                ->where('class_id', $data['class_id'])
                ->when(! empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
                ->whereNotNull('email')
                ->get(['email', 'name', 'last_name']);
        }

        $invitees = $students->map(fn ($student) => [
            'email' => $student->email,
            'name' => trim($student->name . ' ' . $student->last_name),
        ])->values()->all();

        $payload = [
            ...$data,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'timezone' => $timezone,
            'invitees' => $invitees,
        ];

        $providerMeeting = match ($data['provider']) {
            'zoom' => $zoom->createMeeting($payload, $setting),
            'google_meet' => $googleMeet->createMeeting($payload, $setting),
        };

        $liveClass = LiveClassModel::create([
            'provider' => $data['provider'],
            'title' => $data['title'],
            'class_id' => $isHE ? null : ($data['class_id'] ?? null),
            'section_id' => $isHE ? null : ($data['section_id'] ?? null),
            'program_id' => $isHE ? ($data['program_id'] ?? null) : null,
            'batch_id' => $isHE ? ($data['batch_id'] ?? null) : null,
            'he_mode' => $isHE ? 'higher_ed' : null,
            'teacher_id' => $data['teacher_id'] ?? ($request->user()->user_type === 2 ? $request->user()->id : null),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'duration_minutes' => $data['duration_minutes'],
            'timezone' => $timezone,
            'meeting_id' => $providerMeeting['id'] ?? $providerMeeting['conferenceData']['conferenceId'] ?? null,
            'meeting_password' => $providerMeeting['password'] ?? null,
            'join_url' => $providerMeeting['join_url'] ?? $providerMeeting['hangoutLink'] ?? null,
            'start_url' => $providerMeeting['start_url'] ?? $providerMeeting['htmlLink'] ?? null,
            'calendar_event_id' => $providerMeeting['id'] ?? null,
            'provider_payload' => $providerMeeting,
            'remarks' => $data['remarks'] ?? null,
            'send_notification_sms' => (bool) ($data['send_notification_sms'] ?? false),
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.live-classes.index')->with('success', 'Live class created. Students can join from the link.');
    }

    public function destroy(LiveClassModel $liveClass, ZoomService $zoom)
    {
        if ($liveClass->provider === 'zoom' && $liveClass->meeting_id) {
            rescue(fn () => $zoom->deleteMeeting($liveClass->meeting_id, LiveClassProviderSetting::provider('zoom')));
        }

        $liveClass->delete();

        return back()->with('success', 'Live class deleted.');
    }

    public function sections(Request $request)
    {
        $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
        ]);

        return ClassSectionModel::getSectionsForAjax((int) $request->class_id);
    }

    private function enabledProviders(): array
    {
        $providers = LiveClassProviderSetting::where('is_enabled', true)->pluck('provider')->all();

        return collect([
            'zoom' => 'Zoom',
            'google_meet' => 'Google Meet',
        ])->only($providers)->all();
    }

    private function classesForUser(User $user)
    {
        if ($user->user_type === 2) {
            return ClassModel::with('activeSections')
                ->whereIn('id', $user->teacherScope()->assignedClassIds())
                ->orderBy('name')
                ->get();
        }

        return ClassModel::getClass();
    }

    private function authorizeClassAccess(User $user, int $classId, ?int $sectionId): void
    {
        if ($user->user_type !== 2) {
            return;
        }

        $scope = $user->teacherScope();
        abort_unless(in_array($classId, $scope->assignedClassIds(), true), 403, 'You are not assigned to this class.');

        if ($sectionId) {
            abort_unless(in_array($sectionId, $scope->assignedSectionIds(), true), 403, 'You are not assigned to this section.');
        }
    }
}
