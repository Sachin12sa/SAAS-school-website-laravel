<?php

namespace App\Notifications;

use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to students and their parents when fees are overdue or due soon.
 *
 * Triggered by: php artisan fees:send-reminders
 * Scheduled:    daily at 09:00 in routes/console.php
 */
class FeeReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  User          $student       The student who owes fees
     * @param  float         $totalDue      Total outstanding balance
     * @param  int           $overdueCount  Number of overdue fee entries
     * @param  string|null   $schoolName    Tenant school name
     */
    public function __construct(
        public readonly User    $student,
        public readonly float   $totalDue,
        public readonly int     $overdueCount,
        public readonly ?string $schoolName = null,
    ) {
        // Set the queue via the trait's helper instead of redeclaring its
        // $queue property — a redeclaration with a different initial value is a
        // fatal composition error on PHP 8.3+.
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        // Always mail + database; FCM when push pref is on (handled by FcmChannel token check)
        return ['mail', 'database', 'fcm'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $studentName = trim($this->student->name . ' ' . ($this->student->last_name ?? ''));
        $school      = $this->schoolName ?? config('app.name');
        $amount      = number_format($this->totalDue, 2);
        $isParent    = ($notifiable->id !== $this->student->id);

        $greeting = $isParent
            ? "Dear {$notifiable->name},"
            : "Dear {$studentName},";

        $intro = $isParent
            ? "This is a friendly reminder that your child **{$studentName}** has outstanding school fees."
            : "This is a friendly reminder that you have outstanding school fees at {$school}.";

        $message = (new MailMessage)
            ->subject("{$school} — Fee Reminder: NPR {$amount} outstanding")
            ->greeting($greeting)
            ->line($intro)
            ->line("**Outstanding Amount:** NPR {$amount}")
            ->line("**Overdue Fee Entries:** {$this->overdueCount}");

        if ($this->overdueCount > 0) {
            $message->line('⚠️ Some fees are past their due date. Please clear them as soon as possible to avoid additional fines.');
        }

        return $message
            ->line('Please log in to the school portal or contact the accounts office to make your payment.')
            ->salutation($school . ' Accounts Team');
    }

    /** FCM push notification payload. */
    public function toFcm(object $notifiable): array
    {
        $studentName = trim($this->student->name . ' ' . ($this->student->last_name ?? ''));
        $amount      = number_format($this->totalDue, 2);
        $school      = $this->schoolName ?? config('app.name');

        return [
            'title' => 'Fee Reminder — ' . $school,
            'body'  => "NPR {$amount} outstanding for {$studentName}. Tap to view details.",
            'data'  => [
                'type'          => 'fee_reminder',
                'student_id'    => (string) $this->student->id,
                'total_due'     => (string) $this->totalDue,
                'overdue_count' => (string) $this->overdueCount,
                'deep_link'     => 'shikshara://fees',
            ],
        ];
    }

    /** Stored in database notifications for the in-app bell. */
    public function toDatabase(object $notifiable): array
    {
        $studentName = trim($this->student->name . ' ' . ($this->student->last_name ?? ''));
        $amount      = number_format($this->totalDue, 2);

        return [
            'category'      => 'fee',
            'title'         => 'Fee Reminder',
            'body'          => "NPR {$amount} outstanding for {$studentName}.",
            'icon'          => 'bi-cash-coin',
            'tone'          => $this->overdueCount > 0 ? 'danger' : 'warning',
            'student_id'    => $this->student->id,
            'total_due'     => $this->totalDue,
            'overdue_count' => $this->overdueCount,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
