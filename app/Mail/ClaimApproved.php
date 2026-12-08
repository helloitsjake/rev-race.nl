<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Welkom (8-12-2026): de claim is goedgekeurd, met de badge voor de eigen website. */
class ClaimApproved extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $claim, public string $badgeUrl, public string $snippet) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welkom bij RevRace: ' . $this->claim['shop_name'] . ' is geverifieerd',
            replyTo: [config('revrace.inbox')],
        );
    }

    public function content(): Content
    {
        return new Content(html: 'emails.claim-approved', text: 'emails.claim-approved-text');
    }
}
