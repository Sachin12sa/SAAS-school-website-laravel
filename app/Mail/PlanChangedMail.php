<?php

namespace App\Mail;

use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlanChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly ?Plan $oldPlan,
        public readonly Plan $newPlan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Shikshara plan has been updated to {$this->newPlan->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.plan-changed',
        );
    }
}
