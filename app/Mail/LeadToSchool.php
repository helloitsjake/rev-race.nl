<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Een exclusieve lead voor een rijschoolpartner (9-12-2026), met de spelregels erbij. */
class LeadToSchool extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $lead, public array $partner, public int $price) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nieuwe leerling via RevRace: ' . $this->lead['name'] . ' (' . $this->lead['postcode'] . ')',
            replyTo: [config('revrace.inbox')],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.lead-to-school');
    }
}
