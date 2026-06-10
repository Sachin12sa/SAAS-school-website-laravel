<?php

namespace App\Mail;

use App\Models\CustomDomain;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomDomainRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly CustomDomain $customDomain,
        public readonly ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Custom domain request for {$this->customDomain->custom_domain} was not approved",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-domain-rejected',
        );
    }
}
