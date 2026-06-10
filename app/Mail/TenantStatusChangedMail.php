<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $status  'active' | 'suspended'
     */
    public function __construct(
        public readonly Tenant $tenant,
        public readonly string $status,
        public readonly ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->status === 'active'
            ? 'Your Shikshara school account has been reactivated'
            : 'Your Shikshara school account has been suspended';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant-status-changed',
        );
    }
}
