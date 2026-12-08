<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Claims van motorzaken ("Is dit jouw zaak?"), sinds 8-12-2026 met verificatie. Eén JSON-bestand
 * per site (storage/app/beheer/claims.json), sleutel = claim-id, zodat de status te wijzigen is.
 *
 * Status:
 *  - email:    ingediend, wacht op bevestiging van het e-mailadres
 *  - review:   e-mail bevestigd, checks gedraaid, wacht op Jake in /beheer
 *  - approved: goedgekeurd, zaak heeft het vinkje
 *  - rejected: afgewezen
 */
class ClaimStore
{
    public const STATUSES = ['email', 'review', 'approved', 'rejected'];

    public static function path(): string
    {
        return storage_path('app/beheer/claims.json');
    }

    public static function create(array $claim): array
    {
        $claim = $claim + [
            'id' => bin2hex(random_bytes(8)),
            'status' => 'email',
            'email_verified_at' => null,
            'checks' => [],
            'verdict' => 'incomplete',
            'log' => [],
            'created_at' => now()->toIso8601String(),
        ];
        JsonFile::update(self::path(), function (array $all) use ($claim) {
            $all[$claim['id']] = $claim;

            return $all;
        });

        return $claim;
    }

    public static function find(string $id): ?array
    {
        return JsonFile::read(self::path())[$id] ?? null;
    }

    /** Wijzig één claim; $fn krijgt de claim en geeft hem gewijzigd terug. */
    public static function update(string $id, callable $fn): ?array
    {
        $out = null;
        JsonFile::update(self::path(), function (array $all) use ($id, $fn, &$out) {
            if (isset($all[$id])) {
                $all[$id] = $out = array_merge($fn($all[$id]), ['updated_at' => now()->toIso8601String()]);
            }

            return $all;
        });

        return $out;
    }

    /** Voeg een regel toe aan het logboek van een claim (mail verstuurd, goedgekeurd, ...). */
    public static function log(string $id, string $what): void
    {
        self::update($id, function (array $c) use ($what) {
            $c['log'][] = ['at' => now()->toIso8601String(), 'what' => $what];

            return $c;
        });
    }

    /** @return Collection<int, array<string, mixed>> nieuwste eerst */
    public static function all(): Collection
    {
        return collect(JsonFile::read(self::path()))->sortByDesc('created_at')->values();
    }

    /** Aantal claims dat op Jake wacht. */
    public static function waiting(): int
    {
        return self::all()->where('status', 'review')->count();
    }

    /** Voor oude aanroepen (dashboard): de laatste claims. */
    public static function recent(int $limit = 100): Collection
    {
        return self::all()->take($limit);
    }
}
