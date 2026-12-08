<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Automatische checks op een claim (8-12-2026), zodat Jake in /beheer alleen nog hoeft te kijken
 * naar wat niet vanzelf klopt. Alles gratis: geen KvK-API (betaald), wel de eigen website van de
 * zaak en de open data van de RDW.
 *
 *  - email:  het e-mailadres is bevestigd via de link (verplicht)
 *  - domain: het maildomein hoort bij de website van de zaak (jan@zaak.nl bij zaak.nl)
 *  - kvk:    het opgegeven KvK-nummer staat op de website van de zaak (meestal in de footer)
 *  - rdw:    op het adres van de zaak zit een RDW-erkend bedrijf (extra bevestiging)
 *
 * Oordeel: ok = e-mail bevestigd plus domein of KvK klopt; check = e-mail bevestigd maar geen
 * sterk bewijs; incomplete = e-mail nog niet bevestigd.
 */
class ClaimChecks
{
    public const FREE_MAIL = ['gmail.com', 'googlemail.com', 'hotmail.com', 'hotmail.nl', 'outlook.com', 'outlook.nl', 'live.nl', 'live.com',
        'icloud.com', 'me.com', 'yahoo.com', 'yahoo.nl', 'kpnmail.nl', 'kpnplanet.nl', 'planet.nl', 'ziggo.nl', 'home.nl', 'xs4all.nl',
        'hetnet.nl', 'casema.nl', 'upcmail.nl', 'telfort.nl', 'chello.nl', 'quicknet.nl', 'zeelandnet.nl', 'msn.com', 'proton.me', 'protonmail.com'];

    public static function run(array $claim, array $shop): array
    {
        $site = $shop['website'] ?? null;
        $shop['website'] = $site ? (str_starts_with($site, 'http') ? $site : 'https://' . $site) : null;

        return [
            'email' => ['ok' => ! empty($claim['email_verified_at']), 'detail' => ! empty($claim['email_verified_at']) ? 'Bevestigd' : 'Nog niet bevestigd'],
            'domain' => self::domain($claim['email'], $shop['website'] ?? null),
            'kvk' => self::kvkOnSite($claim['kvk'] ?? '', $shop['website'] ?? null),
            'rdw' => self::rdw($shop),
            'ran_at' => now()->toIso8601String(),
        ];
    }

    public static function verdict(array $checks): string
    {
        if (empty($checks['email']['ok'])) {
            return 'incomplete';
        }

        return ! empty($checks['domain']['ok']) || ! empty($checks['kvk']['ok']) ? 'ok' : 'check';
    }

    /** Wat ontbreekt er nog, in woorden voor de "bijna klaar"-mail. */
    public static function missing(array $claim): array
    {
        $out = [];
        if (empty($claim['checks']['email']['ok'])) {
            $out[] = 'email';
        }
        if (($claim['verdict'] ?? '') !== 'ok') {
            $out[] = 'proof';
        }

        return $out;
    }

    public static function domain(string $email, ?string $website): array
    {
        $mailDomain = mb_strtolower(substr(strrchr($email, '@') ?: '', 1));
        if (in_array($mailDomain, self::FREE_MAIL, true)) {
            return ['ok' => false, 'detail' => 'Algemeen mailadres (' . $mailDomain . ')'];
        }
        if (! $website) {
            return ['ok' => false, 'detail' => 'Zaak heeft bij ons geen website'];
        }
        $siteDomain = self::base(parse_url($website, PHP_URL_HOST) ?: $website);
        $ok = self::base($mailDomain) === $siteDomain;

        return ['ok' => $ok, 'detail' => $ok ? $mailDomain . ' hoort bij ' . $siteDomain : $mailDomain . ' is niet ' . $siteDomain];
    }

    public static function kvkOnSite(string $kvk, ?string $website): array
    {
        $kvk = preg_replace('/\D/', '', $kvk);
        if (strlen($kvk) !== 8) {
            return ['ok' => false, 'detail' => 'Geen geldig KvK-nummer opgegeven'];
        }
        if (! $website) {
            return ['ok' => false, 'detail' => 'Zaak heeft bij ons geen website om te controleren'];
        }
        $pattern = '/(?<!\d)' . implode('[\s.\-]?', str_split($kvk)) . '(?!\d)/';
        $seen = [];
        try {
            $pages = [$website];
            $home = self::fetch($website);
            if ($home !== null) {
                if (preg_match($pattern, strip_tags($home))) {
                    return ['ok' => true, 'detail' => 'Gevonden op ' . self::base(parse_url($website, PHP_URL_HOST) ?: '')];
                }
                $seen = array_merge($seen, self::kvkNumbersIn($home));
                $pages = self::subpages($home, $website);
            }
            foreach (array_slice($pages, 0, 3) as $url) {
                $html = self::fetch($url);
                if ($html === null) {
                    continue;
                }
                if (preg_match($pattern, strip_tags($html))) {
                    return ['ok' => true, 'detail' => 'Gevonden op ' . preg_replace('#^https?://#', '', $url)];
                }
                $seen = array_merge($seen, self::kvkNumbersIn($html));
            }
        } catch (Throwable) {
            return ['ok' => false, 'detail' => 'Website niet bereikbaar'];
        }
        $seen = array_values(array_unique(array_diff($seen, [$kvk])));

        return ['ok' => false, 'detail' => $seen
            ? 'Op de website staat een ander KvK-nummer: ' . implode(', ', array_slice($seen, 0, 2))
            : ($home === null ? 'Website niet bereikbaar' : 'Niet gevonden op de website')];
    }

    public static function rdw(array $shop): array
    {
        if (! preg_match('/^(\d{4})\s*([A-Z]{2})$/i', trim($shop['postcode'] ?? ''), $pc) || ! preg_match('/(\d+)/', $shop['street'] ?? '', $nr)) {
            return ['ok' => false, 'detail' => 'Geen volledig adres om te controleren'];
        }
        try {
            $rows = Http::timeout(6)->acceptJson()->get('https://opendata.rdw.nl/resource/5k74-3jha.json', [
                'postcode_numeriek' => $pc[1],
                'postcode_alfanumeriek' => strtoupper($pc[2]),
                'huisnummer' => $nr[1],
            ])->json();
        } catch (Throwable) {
            return ['ok' => false, 'detail' => 'RDW niet bereikbaar'];
        }
        if (! is_array($rows) || $rows === []) {
            return ['ok' => false, 'detail' => 'Geen RDW-erkend bedrijf op dit adres'];
        }

        return ['ok' => true, 'detail' => 'RDW-erkend: ' . implode(', ', array_slice(array_unique(array_column($rows, 'naam_bedrijf')), 0, 2))];
    }

    /** zaak.nl uit www.zaak.nl of shop.zaak.nl. Genoeg voor .nl/.com/.be, de gangbare domeinen hier. */
    private static function base(string $host): string
    {
        $parts = explode('.', mb_strtolower(preg_replace('/^www\./', '', $host)));

        return implode('.', array_slice($parts, -2));
    }

    private static function fetch(string $url): ?string
    {
        try {
            $res = Http::timeout(6)->withUserAgent('RevRace-verificatie/1.0 (+https://www.rev-race.nl)')->get($url);
        } catch (Throwable) {
            return null;
        }

        return $res->successful() ? mb_substr($res->body(), 0, 800000) : null;
    }

    /** Links naar contact, over ons, voorwaarden of privacy op hetzelfde domein. */
    private static function subpages(string $html, string $website): array
    {
        $host = parse_url($website, PHP_URL_HOST);
        preg_match_all('/href=["\']([^"\'#]+)["\']/i', $html, $m);
        $out = [];
        foreach ($m[1] as $href) {
            if (! preg_match('/contact|over-?ons|about|voorwaarden|privacy|disclaimer|impressum|colofon/i', $href)) {
                continue;
            }
            $url = str_starts_with($href, 'http') ? $href : rtrim($website, '/') . '/' . ltrim($href, '/');
            if (parse_url($url, PHP_URL_HOST) === $host) {
                $out[] = $url;
            }
        }

        return array_values(array_unique($out));
    }

    private static function kvkNumbersIn(string $html): array
    {
        preg_match_all('/k\.?v\.?k\.?[^0-9]{0,25}((?:\d[\s.]?){8})(?!\d)/i', strip_tags($html), $m);

        return array_map(fn ($n) => preg_replace('/\D/', '', $n), $m[1]);
    }
}
