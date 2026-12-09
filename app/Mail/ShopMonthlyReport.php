<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Maandrapport voor een geverifieerde zaak (9-12-2026): bekeken, op de kaart, route, bellen, website. */
class ShopMonthlyReport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $claim, public string $monthLabel, public array $stats, public array $previous) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->claim['shop_name'] . ' op RevRace in ' . $this->monthLabel . ': ' . $this->stats['view'] . ' keer bekeken',
            replyTo: [config('revrace.inbox')],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.shop-monthly');
    }
}
