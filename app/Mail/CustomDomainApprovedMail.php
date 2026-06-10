<?php

namespace App\Mail;

use App\Models\CustomDomain;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomDomainApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly CustomDomain $customDomain,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your custom domain {$this->customDomain->custom_domain} is live",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-domain-approved',
        );
    }
}
