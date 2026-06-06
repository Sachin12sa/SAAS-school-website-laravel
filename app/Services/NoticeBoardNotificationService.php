<?php

namespace App\Services;

use App\Models\NoticeBoardModel;
use App\Models\User;
use App\Notifications\SchoolAlertNotification;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

/**
 * Dispatches notifications whenever a notice is published or updated.
 *
 * Two-track delivery:
 *  Track A — Admin / Teacher bell (via Laravel Notification + NotificationPreference)
 *            These users manage the school and need the web bell + email.
 *  Track B — Student / Parent mobile push (direct FCM multicast, chunked)
 *            Parents and students primarily check their phones, not the portal.
 *            We bypass the Notification system for these two types and do a
 *            direct token multicast to avoid creating thousands of DB notification rows.
 *
 * Extracted from CommunicateController so it can be reused by
 * AiNoticeController and any API controller that publishes notices.
 */
class NoticeBoardNotificationService
{
    /** FCM multicast chunk size — Meta / FCM limit is 500 tokens per request. */
    private const FCM_CHUNK = 500;

    public function __construct(private readonly FirebaseService $firebase) {}

    /**
     * Dispatch a notification for a published/updated notice.
     *
     * @param  NoticeBoardModel  $notice
     * @param  int[]             $messageTo  e.g. [2, 3, 4]  — user_type values
     */
    public function dispatch(NoticeBoardModel $notice, array $messageTo): void
    {
        try {
            $rawBody   = strip_tags($notice->message ?? '');
            $notifBody = $rawBody !== ''
                ? mb_substr($rawBody, 0, 120) . (mb_strlen($rawBody) > 120 ? '…' : '')
                : null;

            // ── Track A: Admin (1) + Teacher (2) bell/email via Notification ─────
            $notifyTypes = [1];
            if (in_array(2, $messageTo, strict: true)) {
                $notifyTypes[] = 2;
            }

            $webRecipients = User::whereIn('user_type', $notifyTypes)
                ->where('is_delete', 0)
                ->get();

            if ($webRecipients->isNotEmpty()) {
                $notif = new SchoolAlertNotification(
                    category: 'notice',
                    title:    '📋 ' . $notice->title,
                    body:     $notifBody,
                    url:      $this->noticeUrl(),
                    icon:     'bi-megaphone-fill',
                    tone:     'info',
                );

                foreach ($webRecipients as $recipient) {
                    $recipient->notify($notif);
                }

                Log::info('[Notice] Web bell notifications dispatched', ['count' => $webRecipients->count()]);
            }

            // ── Track B: Student (3) + Parent (4) FCM multicast ──────────────────
            // We collect FCM tokens and fire a single multicast call per chunk.
            // This avoids creating one DB notification row per student/parent
            // (could be thousands) and is much faster for large schools.
            $mobileTypes = array_intersect($messageTo, [3, 4]);

            if (! empty($mobileTypes) && $this->firebase->isConfigured()) {
                $this->multicastToMobileUsers($notice, $notifBody, $mobileTypes);
            }

        } catch (\Throwable $e) {
            Log::warning('[Notice] Notification dispatch failed', [
                'notice_id' => $notice->id ?? null,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    /**
     * Collect FCM tokens for the given user types and multicast the notice push.
     * Chunked to stay within FCM's 500-token-per-request limit.
     *
     * @param  int[]  $userTypes  e.g. [3, 4]
     */
    private function multicastToMobileUsers(
        NoticeBoardModel $notice,
        ?string          $body,
        array            $userTypes,
    ): void {
        $title    = '📋 ' . $notice->title;
        $bodyText = $body ?? 'New school notice published.';
        $data     = [
            'type'      => 'notice',
            'notice_id' => (string) $notice->id,
            'deep_link' => 'shikshara://notices',
        ];

        // Stream FCM tokens in chunks — avoids loading all students/parents into memory
        User::whereIn('user_type', $userTypes)
            ->where('is_delete', 0)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->select('fcm_token')
            ->chunk(self::FCM_CHUNK, function ($rows) use ($title, $bodyText, $data) {
                $tokens = $rows->pluck('fcm_token')->all();

                if (empty($tokens)) {
                    return;
                }

                $result = $this->firebase->sendMulticast($tokens, $title, $bodyText, $data);

                Log::info('[Notice] FCM multicast sent', [
                    'token_count'   => count($tokens),
                    'success_count' => $result['success_count'] ?? 0,
                    'failure_count' => $result['failure_count'] ?? 0,
                ]);
            });
    }

    /**
     * Build the notice board admin URL without relying on route() which can fail
     * when called inside a queued listener where tenant context may differ.
     */
    private function noticeUrl(): string
    {
        try {
            return route('admin.communicate.notice_board');
        } catch (\Throwable) {
            return '/admin/communicate/notice_board';
        }
    }
}
