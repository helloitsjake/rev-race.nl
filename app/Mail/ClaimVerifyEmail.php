<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Stap 1 van claimen (8-12-2026): de aanvrager bevestigt zijn e-mailadres. */
class ClaimVerifyEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $claim, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bevestig je e-mailadres voor ' . $this->claim['shop_name'] . ' op RevRace');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.claim-verify');
    }
}
