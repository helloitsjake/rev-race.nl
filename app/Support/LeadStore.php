<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** Rijschoolaanvragen als JSON-regels in storage/app/leads, zie config/leads.php. */
class LeadStore
{
    public static function path(): string
    {
        return storage_path('app/leads/rijschool.jsonl');
    }

    public static function add(array $lead): void
    {
        $dir = dirname(self::path());
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        file_put_contents(
            self::path(),
            json_encode($lead + ['created_at' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }

    /** @return Collection<int, array<string, mixed>> nieuwste eerst */
    public static function recent(int $limit = 50): Collection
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

    public static function count(): int
    {
        return is_file(self::path()) ? count(file(self::path(), FILE_SKIP_EMPTY_LINES)) : 0;
    }
}
