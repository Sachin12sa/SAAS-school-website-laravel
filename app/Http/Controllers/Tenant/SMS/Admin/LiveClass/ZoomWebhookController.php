<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\LiveClass;

use App\Http\Controllers\Controller;
use App\Models\LiveClassAttendance;
use App\Models\LiveClassModel;
use App\Models\LiveClassProviderSetting;
use App\Models\StudentAttendanceModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ZoomWebhookController extends Controller
{
    public function handle(Request $request)
    {
        if ($request->input('event') === 'endpoint.url_validation') {
            $plainToken = (string) $request->input('payload.plainToken');
            $secret = $this->webhookSecret();

            return response()->json([
                'plainToken' => $plainToken,
                'encryptedToken' => hash_hmac('sha256', $plainToken, $secret),
            ]);
        }

        if (! $this->hasValidSignature($request)) {
            return response()->json(['message' => 'Invalid Zoom signature.'], 401);
        }

        if ($request->input('event') === 'meeting.participant_joined') {
            $this->participantJoined($request);
        }

        if ($request->input('event') === 'meeting.participant_left') {
            $this->participantLeft($request);
        }

        return response()->json(['status' => 'success']);
    }

    private function participantJoined(Request $request): void
    {
        $meetingId = (string) $request->input('payload.object.id');
        $participant = (array) $request->input('payload.object.participant', []);
        $email = strtolower((string) ($participant['email'] ?? ''));

        $liveClass = LiveClassModel::where('provider', 'zoom')->where('meeting_id', $meetingId)->first();
        if (! $liveClass) {
            return;
        }

        $student = $email ? User::where('user_type', 3)->where('email', $email)->first() : null;
        $joinedAt = Carbon::parse($participant['join_time'] ?? now());

        LiveClassAttendance::updateOrCreate(
            [
                'tenant_id' => tenant('id'),
                'live_class_id' => $liveClass->id,
                'participant_email' => $email ?: null,
            ],
            [
                'student_id' => $student?->id,
                'participant_name' => $participant['user_name'] ?? $participant['participant_user_name'] ?? null,
                'participant_user_id' => $participant['user_id'] ?? null,
                'joined_at' => $joinedAt,
                'provider_payload' => $participant,
            ]
        );

        if ($student) {
            StudentAttendanceModel::updateOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'student_id' => $student->id,
                    'class_id' => $liveClass->class_id,
                    'attendance_date' => $liveClass->starts_at->toDateString(),
                ],
                [
                    'attendance_type' => 1,
                    'created_by' => $liveClass->created_by,
                ]
            );
        }
    }

    private function participantLeft(Request $request): void
    {
        $meetingId = (string) $request->input('payload.object.id');
        $participant = (array) $request->input('payload.object.participant', []);
        $email = strtolower((string) ($participant['email'] ?? ''));

        $liveClass = LiveClassModel::where('provider', 'zoom')->where('meeting_id', $meetingId)->first();
        if (! $liveClass || ! $email) {
            return;
        }

        $leftAt = Carbon::parse($participant['leave_time'] ?? now());
        $attendance = LiveClassAttendance::where('live_class_id', $liveClass->id)->where('participant_email', $email)->first();

        if ($attendance) {
            $attendance->left_at = $leftAt;
            $attendance->duration_seconds = $attendance->joined_at ? max(0, $attendance->joined_at->diffInSeconds($leftAt)) : 0;
            $attendance->provider_payload = array_merge($attendance->provider_payload ?? [], ['left' => $participant]);
            $attendance->save();
        }
    }

    private function hasValidSignature(Request $request): bool
    {
        $secret = $this->webhookSecret();
        $timestamp = $request->header('x-zm-request-timestamp');
        $signature = $request->header('x-zm-signature');

        if (! $secret || ! $timestamp || ! $signature || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $message = 'v0:' . $timestamp . ':' . $request->getContent();
        $expected = 'v0=' . hash_hmac('sha256', $message, $secret);

        return hash_equals($expected, $signature);
    }

    private function webhookSecret(): string
    {
        $credentials = LiveClassProviderSetting::provider('zoom')?->credentials ?? [];

        return (string) ($credentials['webhook_secret'] ?? config('services.zoom.webhook_secret', ''));
    }
}
