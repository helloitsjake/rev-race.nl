<?php

namespace App\Support;

/**
 * Tijdgebonden codes (RFC 6238: 30 seconden, 6 cijfers, SHA-1) zoals elke authenticator-app
 * ze maakt. Zelfde opzet als de inlog van mainbrain (8-12-2026).
 */
class Totp
{
    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function at(string $secret, int $step): string
    {
        $h = hash_hmac('sha1', pack('J', $step), self::unbase32($secret), true);
        $off = ord($h[19]) & 15;
        $code = (unpack('N', substr($h, $off, 4))[1] & 0x7fffffff) % 1000000;

        return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Geeft de tijdstap terug die klopt, of null. Eén stap speling voor klokverschil; een stap
     * die al gebruikt is ($lastStep) telt niet nog een keer, zodat een afgekeken code niet
     * opnieuw werkt.
     */
    public static function verify(string $secret, string $code, ?int $lastStep = null, ?int $now = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $step = intdiv($now ?? time(), 30);
        foreach ([$step - 1, $step, $step + 1] as $s) {
            if ($lastStep !== null && $s <= $lastStep) {
                continue;
            }
            if (hash_equals(self::at($secret, $s), $code)) {
                return $s;
            }
        }

        return null;
    }

    public static function uri(string $secret, string $account): string
    {
        return 'otpauth://totp/' . rawurlencode('RevRace beheer:' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode('RevRace beheer') . '&digits=6&period=30';
    }

    private static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    private static function unbase32(string $s): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($s, '='))) as $c) {
            $i = strpos(self::B32, $c);
            if ($i !== false) {
                $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT);
            }
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
