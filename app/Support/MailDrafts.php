<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Conceptmails in de mailbox van hello@rev-race.nl (9-12-2026, leadmachine). Via IMAP APPEND in de map
 * Concepten, met de vlag \Draft: Apple Mail synchroniseert ze en Jake verstuurt zelf. Geen php-imap
 * nodig (zit niet op productie): een kleine IMAP-client over TLS. Tijdens tests wordt alleen
 * bijgehouden wat er klaargezet zou worden (self::$fake).
 */
class MailDrafts
{
    /** @var array<int, array>|null */
    public static ?array $fake = null;

    public static function fake(): void
    {
        self::$fake = [];
    }

    /** Zet een concept klaar. Geeft true als het gelukt is; mislukt het, dan staat het in de log. */
    public static function put(string $to, string $subject, string $body, ?string $replyTo = null): bool
    {
        $draft = compact('to', 'subject', 'body', 'replyTo');
        if (self::$fake === null && app()->runningUnitTests()) {
            return true; // nooit echt IMAP vanuit tests
        }
        if (self::$fake !== null) {
            self::$fake[] = $draft;

            return true;
        }
        $cfg = config('leads.drafts');
        if (! $cfg['host'] || ! $cfg['user'] || ! $cfg['password']) {
            Log::warning('Concept niet klaargezet: IMAP niet ingesteld', ['subject' => $subject]);

            return false;
        }
        try {
            self::append($cfg, self::message($cfg['user'], $to, $subject, $body, $replyTo));

            return true;
        } catch (Throwable $e) {
            Log::error('Concept niet klaargezet', ['subject' => $subject, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public static function message(string $from, string $to, string $subject, string $body, ?string $replyTo = null): string
    {
        $enc = fn ($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'From: ' . $enc(config('mail.from.name', 'RevRace')) . ' <' . $from . '>',
            'To: ' . $to,
            'Subject: ' . $enc($subject),
            'Date: ' . now()->format(DATE_RFC2822),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@rev-race.nl>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
    }

    private static function append(array $cfg, string $msg): void
    {
        $fp = stream_socket_client('ssl://' . $cfg['host'] . ':' . $cfg['port'], $errno, $err, 10);
        if (! $fp) {
            throw new \RuntimeException("IMAP verbinding mislukt: $err");
        }
        stream_set_timeout($fp, 15);
        $read = function (string $tag) use ($fp) {
            $all = '';
            while (($line = fgets($fp)) !== false) {
                $all .= $line;
                if (str_starts_with($line, $tag . ' ')) {
                    if (! str_starts_with($line, $tag . ' OK')) {
                        throw new \RuntimeException('IMAP: ' . trim($line));
                    }

                    return $all;
                }
                if ($tag === '+' && str_starts_with($line, '+')) {
                    return $all;
                }
            }
            throw new \RuntimeException('IMAP: verbinding verbroken');
        };
        fgets($fp); // begroeting
        $q = fn ($s) => '"' . addcslashes($s, '"\\') . '"';
        fwrite($fp, 'a1 LOGIN ' . $q($cfg['user']) . ' ' . $q($cfg['password']) . "\r\n");
        $read('a1');
        fwrite($fp, 'a2 APPEND ' . $q($cfg['folder']) . ' (\\Draft \\Seen) {' . strlen($msg) . "}\r\n");
        $line = fgets($fp);
        if (! str_starts_with((string) $line, '+')) {
            throw new \RuntimeException('IMAP APPEND geweigerd: ' . trim((string) $line));
        }
        fwrite($fp, $msg . "\r\n");
        $read('a2');
        fwrite($fp, "a3 LOGOUT\r\n");
        fclose($fp);
    }
}
