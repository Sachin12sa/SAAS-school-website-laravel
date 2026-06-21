<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentAbsentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public string $queue = 'notifications';

    public function __construct(
        public readonly User    $student,
        public readonly string  $attendanceDate,
        public readonly ?string $remarks = null,
    ) {}

    /** Channels: mail always; fcm when the parent has an FCM token (token check is in FcmChannel). */
    public function via(object $notifiable): array
    {
        $channels = ['mail', 'fcm'];

        // Always store in database so parents can view history in-app even without email
        $channels[] = 'database';

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $studentName = trim($this->student->name . ' ' . $this->student->last_name);
        $date        = \Carbon\Carbon::parse($this->attendanceDate)->format('d M Y');

        return (new MailMessage)
            ->subject("Attendance Alert: {$studentName} was absent on {$date}")
            ->greeting('Dear ' . ($this->student->guardian_name ?: 'Parent/Guardian') . ',')
            ->line("This is to inform you that **{$studentName}** was marked **Absent** on **{$date}**.")
            ->when($this->remarks, fn ($m) => $m->line("Remarks: {$this->remarks}"))
            ->line('Please contact the school office if you have any questions.')
            ->salutation('Shikshara School Management System');
    }

    /** Payload sent as FCM push notification to the parent's phone. */
    public function toFcm(object $notifiable): array
    {
        $studentName = trim($this->student->name . ' ' . $this->student->last_name);
        $date        = \Carbon\Carbon::parse($this->attendanceDate)->format('d M Y');

        return [
            'title' => 'Attendance Alert',
            'body'  => "{$studentName} was marked absent on {$date}.",
            'data'  => [
                'type'            => 'attendance_absent',
                'student_id'      => (string) $this->student->id,
                'attendance_date' => $this->attendanceDate,
                'deep_link'       => 'shikshara://attendance',
            ],
        ];
    }

    /** Stored in the database notifications table for in-app notification bell. */
    public function toDatabase(object $notifiable): array
    {
        $studentName = trim($this->student->name . ' ' . $this->student->last_name);
        $date        = \Carbon\Carbon::parse($this->attendanceDate)->format('d M Y');

        return [
            'category'    => 'attendance',
            'title'       => 'Attendance Alert',
            'body'        => "{$studentName} was marked absent on {$date}.",
            'icon'        => 'bi-person-x-fill',
            'tone'        => 'warning',
            'student_id'  => $this->student->id,
            'date'        => $this->attendanceDate,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
