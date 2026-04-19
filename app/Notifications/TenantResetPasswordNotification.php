<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantResetPasswordNotification extends Notification
{
    public function __construct(protected string $resetUrl) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $schoolName = \App\Models\SiteSetting::get('school_name', tenant('name') ?? 'School Portal');

        return (new MailMessage)
            ->subject("Reset Your {$schoolName} Password")
            ->greeting("Hello {$notifiable->name},")
            ->line("You are receiving this email because we received a password reset request for your account at **{$schoolName}**.")
            ->action('Reset Password', $this->resetUrl)
            ->line('This password reset link will expire in **60 minutes**.')
            ->line('If you did not request a password reset, no further action is required.')
            ->salutation("— {$schoolName} Team");
    }
}
