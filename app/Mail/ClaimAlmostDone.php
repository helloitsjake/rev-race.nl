<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "Je bent bijna klaar" (8-12-2026): wat er nog ontbreekt om een claim te verifiëren. */
class ClaimAlmostDone extends Mailable
{
    use Queueable, SerializesModels;

    /** @param list<string> $missing 'email' en/of 'proof' */
    public function __construct(public array $claim, public array $missing, public ?string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bijna klaar: nog één stap voor ' . $this->claim['shop_name'] . ' op RevRace',
            replyTo: [config('revrace.inbox')],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.claim-almost-done');
    }
}
