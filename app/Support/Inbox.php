<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Meldingen van formulieren naar config('revrace.inbox') (7-12-2026). Een mislukte mail mag de
 * bezoeker nooit een foutpagina geven en mag het bericht niet kwijtraken. Sinds 8-12-2026 komt
 * elk bericht ook in storage/app/leads/berichten.jsonl, zodat /beheer alles op één plek toont
 * ('mailed' zegt of de mail gelukt is). Bewaartermijn 12 maanden (privacyverklaring).
 */
class Inbox
{
    public const KEEP_MONTHS = 12;

    public static function path(): string
    {
        return storage_path('app/leads/berichten.jsonl');
    }

    public static function send(Mailable $mail, array $record): bool
    {
        $error = null;
        try {
            Mail::to(config('revrace.inbox'))->send($mail);
        } catch (\Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 200);
            Log::error('Melding kon niet gemaild worden: ' . $error);
        }
        // Tests die de opslag niet omleiden, schrijven niet in de echte lokale storage.
        if (app()->runningUnitTests() && storage_path() === base_path('storage')) {
            return $error === null;
        }
        if (! is_dir(dirname(self::path()))) {
            @mkdir(dirname(self::path()), 0750, true);
        }
        @file_put_contents(self::path(), json_encode($record + ['mailed' => $error === null, 'mail_error' => $error, 'created_at' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);

        return $error === null;
    }

    /** @return Collection<int, array<string, mixed>> nieuwste eerst, binnen de bewaartermijn */
    public static function recent(int $limit = 200): Collection
    {
        if (! is_file(self::path())) {
            return collect();
        }
        $from = now()->subMonths(self::KEEP_MONTHS)->toIso8601String();

        return collect(file(self::path(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn (string $l) => json_decode($l, true))
            ->filter(fn ($r) => is_array($r) && ($r['created_at'] ?? '') >= $from)
            ->reverse()->take($limit)->values();
    }
}
