<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Claims van motorzaken ("Is dit jouw zaak?", 7-12-2026) als JSON-regels in
 * storage/app/leads/zaakclaims.jsonl. Staat los van de mail, zodat er niets verloren gaat als
 * de mail niet aankomt. Dit is de warme lijst voor het partnermodel.
 */
class ClaimStore
{
    public static function path(): string
    {
        return storage_path('app/leads/zaakclaims.jsonl');
    }

    public static function add(array $claim): void
    {
        $dir = dirname(self::path());
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        file_put_contents(
            self::path(),
            json_encode($claim + ['created_at' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }

    /** @return Collection<int, array<string, mixed>> nieuwste eerst */
    public static function recent(int $limit = 100): Collection
    {
        if (! is_file(self::path())) {
            return collect();
        }

        return collect(file(self::path(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn (string $line) => json_decode($line, true))
            ->filter()
            ->reverse()
            ->take($limit)
            ->values();
    }
}
