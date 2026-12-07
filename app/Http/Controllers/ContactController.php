<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191'],
            'message' => ['required', 'string', 'max:4000'],
            'website' => ['prohibited'],
        ]);

        \App\Support\Inbox::send(
            new ContactMessage($data['name'], $data['email'], $data['message']),
            ['type' => 'contact', 'name' => $data['name'], 'email' => $data['email'], 'message' => $data['message']]
        );

        return back()->with('status', 'Bedankt, je bericht is verstuurd.')
            ->with('track', ['event' => 'generate_lead', 'lead_type' => 'contact']);
    }
}
