<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/** Eén mail per keer met alles wat aandacht vraagt. $bikes: [['name', 'url', 'lines' => [...]], ...] */
class GarageReminder extends Mailable
{
    use Queueable;

    public string $stop;

    public function __construct(public User $user, public array $bikes)
    {
        $this->stop = rtrim(config('app.url'), '/') . URL::signedRoute('garage.unsubscribe', ['user' => $user->id], absolute: false);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: count($this->bikes) === 1 ? $this->bikes[0]['name'] . ' vraagt aandacht' : count($this->bikes) . ' motoren in je garage vragen aandacht',
            replyTo: [config('revrace.inbox')],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<' . $this->stop . '>']);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.garage-reminder');
    }
}
