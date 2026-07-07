<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $schoolName,
        public readonly string $adminName,
        public readonly string $adminEmail,
        public readonly ?string $adminPhone,
        public readonly string $subdomain,
        public readonly string $siteUrl,
        public readonly string $loginUrl,
        public readonly string $resetUrl,
        public readonly string $planName,
        public readonly string $billingCycle,
        public readonly string $supportEmail,
        public readonly ?string $adminPassword = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🎉 {$this->schoolName} is live on Shikshara. Your account is ready",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.school-welcome',
        );
    }
}
