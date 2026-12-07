<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopClaimReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $claim) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Zaak geclaimd op RevRace: ' . $this->claim['shop_name'] . ', ' . $this->claim['city'],
            replyTo: [$this->claim['email']],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.shop-claim');
    }
}
