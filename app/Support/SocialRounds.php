<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Logboek van de zoekrondes van de social-agent (17-12-2026): hoeveel video's gevonden, beoordeeld en
 * voorgesteld, wat Claude afkeurde en waarom, en storingen.
 * storage/app/beheer/social-rondes.json: {rounds: [...], rejected: [...], mailed_at}.
 */
class SocialRounds
{
    public static function path(): string
    {
        return storage_path('app/beheer/social-rondes.json');
    }

    /** Geeft true terug als er voor deze storing een mail uit moet (hooguit één per 24 uur). */
    public static function add(array $round): bool
    {
        $mail = false;
        JsonFile::update(self::path(), function (array $d) use ($round, &$mail) {
            $at = now()->toIso8601String();
            $rejected = array_map(fn ($r) => $r + ['at' => $at], $round['rejected'] ?? []);
            unset($round['rejected']);
            $d['rounds'] = array_slice([['at' => $at] + $round, ...($d['rounds'] ?? [])], 0, 1500);
            $known = array_column($rejected, 'video_id');
            $d['rejected'] = array_slice([...$rejected, ...array_filter($d['rejected'] ?? [], fn ($r) => ! in_array($r['video_id'], $known, true))], 0, 300);
            if (! empty($round['error']) && (empty($d['mailed_at']) || Carbon::parse($d['mailed_at'])->lt(now()->subDay()))) {
                $mail = true;
                $d['mailed_at'] = $at;
            }

            return $d;
        });

        return $mail;
    }

    public static function rounds(int $days): Collection
    {
        return collect(JsonFile::read(self::path())['rounds'] ?? [])->filter(fn ($r) => Carbon::parse($r['at'])->gte(now()->subDays($days)))->values();
    }

    public static function rejected(): Collection
    {
        return collect(JsonFile::read(self::path())['rejected'] ?? []);
    }

    /** De laatste storing, alleen zolang er daarna geen ronde is gelukt. */
    public static function currentError(): ?array
    {
        $last = JsonFile::read(self::path())['rounds'][0] ?? null;

        return $last && ! empty($last['error']) ? $last : null;
    }
}
