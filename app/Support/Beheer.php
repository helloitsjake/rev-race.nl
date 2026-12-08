<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

/**
 * Beheerders van /beheer (8-12-2026). Los van de gewone RevRace-accounts: iedereen kan een
 * account aanmaken, dus een beheerrol op dat systeem is één bug verwijderd van een lek.
 * Inloggen met e-mail, wachtwoord en een code uit een authenticator-app, net als mainbrain.
 *
 * Opslag: storage/app/beheer/beheerders.json. Wachtwoord als bcrypt-hash, het TOTP-geheim
 * versleuteld met de APP_KEY. Een sessie is een willekeurig token in een versleutelde cookie;
 * hier staat alleen de hash, zodat uitloggen of een nieuw token oude sessies ongeldig maakt.
 */
class Beheer
{
    public const COOKIE = 'rr_beheer';

    public static function path(): string
    {
        return storage_path('app/beheer/beheerders.json');
    }

    public static function find(string $email): ?array
    {
        return JsonFile::read(self::path())[mb_strtolower(trim($email))] ?? null;
    }

    public static function exists(): bool
    {
        return JsonFile::read(self::path()) !== [];
    }

    /** Nieuwe beheerder of nieuw wachtwoord plus geheim. Alleen via de instelpagina (BEHEER_SETUP). */
    public static function save(string $email, string $name, string $password, string $secret): void
    {
        $email = mb_strtolower(trim($email));
        JsonFile::update(self::path(), function (array $all) use ($email, $name, $password, $secret) {
            $all[$email] = [
                'name' => $name,
                'password' => Hash::make($password),
                'secret' => Crypt::encryptString($secret),
                'last_step' => null,
                'sessions' => [],
                'created_at' => now()->toIso8601String(),
            ];

            return $all;
        });
    }

    /**
     * Controleert wachtwoord en code. Bij succes: de tijdstap wordt vastgelegd (een code werkt
     * één keer) en er komt een sessietoken terug. Altijd dezelfde controles, ook bij een
     * onbekend adres, zodat de responstijd niet verraadt welke adressen bestaan.
     */
    public static function attempt(string $email, string $password, string $code): ?string
    {
        $email = mb_strtolower(trim($email));
        $admin = self::find($email);
        // Onbekend adres: toch een bcrypt-ronde, anders is het verschil in responstijd te meten.
        $passOk = $admin ? Hash::check($password, $admin['password']) : (Hash::make($password) && false);
        if (! $admin || ! $passOk) {
            return null;
        }
        $step = Totp::verify(Crypt::decryptString($admin['secret']), $code, $admin['last_step']);
        if ($step === null) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        JsonFile::update(self::path(), function (array $all) use ($email, $step, $token) {
            $all[$email]['last_step'] = $step;
            $sessions = array_filter($all[$email]['sessions'] ?? [], fn ($s) => $s['until'] > time());
            $sessions[hash('sha256', $token)] = ['until' => self::sessionEnd()->getTimestamp(), 'at' => time()];
            $all[$email]['sessions'] = $sessions;
            $all[$email]['last_login'] = now()->toIso8601String();

            return $all;
        });

        return $email . '|' . $token;
    }

    /** E-mailadres bij een geldige sessiecookie, anders null. */
    public static function check(?string $cookie): ?string
    {
        if (! $cookie || ! str_contains($cookie, '|')) {
            return null;
        }
        [$email, $token] = explode('|', $cookie, 2);
        $session = self::find($email)['sessions'][hash('sha256', $token)] ?? null;

        return $session && $session['until'] > time() ? $email : null;
    }

    public static function logout(?string $cookie): void
    {
        if (! $cookie || ! str_contains($cookie, '|')) {
            return;
        }
        [$email, $token] = explode('|', $cookie, 2);
        JsonFile::update(self::path(), function (array $all) use ($email, $token) {
            unset($all[$email]['sessions'][hash('sha256', $token)]);

            return $all;
        });
    }

    /**
     * Ingelogd blijven tot de eerstvolgende maandag 05:00 (Nederlandse tijd), zoals mainbrain:
     * elke week één keer wachtwoord plus code. Minimaal 12 uur, zodat inloggen op zondagavond
     * niet om 05:00 alweer verloopt.
     */
    public static function sessionEnd(): CarbonImmutable
    {
        $now = CarbonImmutable::now('Europe/Amsterdam');
        $end = $now->next(CarbonImmutable::MONDAY)->setTime(5, 0);
        if ($now->dayOfWeek === CarbonImmutable::MONDAY && $now->hour < 5) {
            $end = $now->setTime(5, 0);
        }

        return $end->diffInHours($now, true) < 12 ? $end->addWeek() : $end;
    }
}
