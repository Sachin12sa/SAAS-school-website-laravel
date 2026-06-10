<?php

namespace App\Mail;

use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly SubscriptionTransaction $transaction,
        public readonly ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Action needed — your Shikshara payment could not be verified',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-rejected',
        );
    }
}
