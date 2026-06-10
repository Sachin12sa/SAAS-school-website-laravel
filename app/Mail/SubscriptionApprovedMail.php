<?php

namespace App\Mail;

use App\Models\Plan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly Plan $plan,
        public readonly SubscriptionTransaction $transaction,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payment confirmed — {$this->plan->name} plan is now active",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-approved',
        );
    }
}
