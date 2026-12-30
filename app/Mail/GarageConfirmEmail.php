<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Eerst het adres bevestigen, dan pas herinneringen (29-12-2026): registreren kan met elk adres. */
class GarageConfirmEmail extends Mailable
{
    use Queueable;

    public function __construct(public User $user, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bevestig je e-mailadres voor herinneringen van RevRace', replyTo: [config('revrace.inbox')]);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.garage-confirm');
    }
}
