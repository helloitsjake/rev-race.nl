<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Meldingen van formulieren naar config('revrace.inbox') (7-12-2026). Een mislukte mail mag de
 * bezoeker nooit een foutpagina geven en mag het bericht niet kwijtraken: dan komt het in
 * storage/app/leads/berichten.jsonl en in de log. Aanleiding: de mailserver weigerde maandenlang
 * het oude adres, waardoor het contactformulier een fout gaf en berichten verdwenen.
 */
class Inbox
{
    public static function send(Mailable $mail, array $record): bool
    {
        try {
            Mail::to(config('revrace.inbox'))->send($mail);

            return true;
        } catch (\Throwable $e) {
            Log::error('Melding kon niet gemaild worden: ' . $e->getMessage());
            $path = storage_path('app/leads/berichten.jsonl');
            if (! is_dir(dirname($path))) {
                @mkdir(dirname($path), 0750, true);
            }
            @file_put_contents($path, json_encode($record + ['mail_error' => mb_substr($e->getMessage(), 0, 200), 'created_at' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);

            return false;
        }
    }
}
