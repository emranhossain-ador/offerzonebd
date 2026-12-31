<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class AdminRequestSubmitted extends Mailable
{
    use Queueable;
    use SerializesModels;

    /** @param array<string, mixed> $details */
    public function __construct(public array $details)
    {
    }

    public function envelope(): Envelope
    {
        $replyTo = $this->details['reply_to'] ?? $this->configuredReplyTo();
        $validReplyTo = is_string($replyTo) && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : null;

        return new Envelope(
            replyTo: $validReplyTo !== null ? [$validReplyTo] : [],
            subject: $this->details['subject'],
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'Auto-Submitted' => 'auto-generated',
                'X-Auto-Response-Suppress' => 'All',
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin.request-submitted',
            text: 'emails.admin.request-submitted-text',
            with: ['details' => $this->details],
        );
    }

    private function configuredReplyTo(): ?string
    {
        $address = trim((string) config('admin-notifications.reply_to'));

        return filter_var($address, FILTER_VALIDATE_EMAIL) ? $address : null;
    }
}
