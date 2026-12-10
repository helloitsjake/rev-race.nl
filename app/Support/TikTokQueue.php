<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * TikTok-reacties van de agent (10-12-2026). storage/app/beheer/tiktok.json, sleutel = id.
 * Status: draft (agent stelt voor), approved (Jake keurde goed, wacht op plaatsen), skipped,
 * posted, failed. Pauze (na captcha of uitloggen) staat in tiktok-meta.json.
 */
class TikTokQueue
{
    public const STATUSES = ['draft' => 'Voorstel', 'approved' => 'Klaar om te plaatsen', 'skipped' => 'Overgeslagen', 'posted' => 'Geplaatst', 'failed' => 'Mislukt'];

    public static function path(): string
    {
        return storage_path('app/beheer/tiktok.json');
    }

    public static function metaPath(): string
    {
        return storage_path('app/beheer/tiktok-meta.json');
    }

    /** Voegt voorstellen toe; een video die al bekend is wordt overgeslagen. Geeft het aantal nieuwe terug. */
    public static function addDrafts(array $items): int
    {
        $added = 0;
        JsonFile::update(self::path(), function (array $all) use ($items, &$added) {
            $known = array_column($all, 'video_id');
            foreach ($items as $it) {
                if (in_array($it['video_id'], $known, true)) {
                    continue;
                }
                $id = bin2hex(random_bytes(6));
                $all[$id] = $it + ['id' => $id, 'status' => 'draft', 'created_at' => now()->toIso8601String()];
                $known[] = $it['video_id'];
                $added++;
            }

            return $all;
        });

        return $added;
    }

    public static function find(string $id): ?array
    {
        return JsonFile::read(self::path())[$id] ?? null;
    }

    public static function update(string $id, callable $fn): ?array
    {
        $out = null;
        JsonFile::update(self::path(), function (array $all) use ($id, $fn, &$out) {
            if (isset($all[$id])) {
                $all[$id] = $out = $fn($all[$id]);
            }

            return $all;
        });

        return $out;
    }

    /** @return Collection<int, array> nieuwste eerst */
    public static function all(): Collection
    {
        return collect(JsonFile::read(self::path()))->sortByDesc('created_at')->values();
    }

    public static function today(string $field): int
    {
        $start = now('Europe/Amsterdam')->startOfDay();

        return self::all()->filter(fn ($i) => ! empty($i[$field]) && Carbon::parse($i[$field])->gte($start))->count();
    }

    public static function pausedUntil(): ?Carbon
    {
        $until = JsonFile::read(self::metaPath())['paused_until'] ?? null;

        return $until && Carbon::parse($until)->isFuture() ? Carbon::parse($until) : null;
    }

    public static function pause(string $reason): Carbon
    {
        $until = now('Europe/Amsterdam')->endOfDay();
        JsonFile::update(self::metaPath(), fn ($m) => ['paused_until' => $until->toIso8601String(), 'reason' => $reason] + $m);

        return $until;
    }

    public static function resume(): void
    {
        JsonFile::update(self::metaPath(), fn ($m) => array_diff_key($m, ['paused_until' => 1]));
    }

    public static function meta(): array
    {
        return JsonFile::read(self::metaPath());
    }

    /** Agent meldt wat hij doet (elke minuut). status: searching, writing, resting, sleeping, paused, error. */
    public static function heartbeat(string $status, ?string $message = null, ?string $nextAt = null, bool $clearRun = false): void
    {
        JsonFile::update(self::metaPath(), function ($m) use ($status, $message, $nextAt, $clearRun) {
            $m['agent'] = ['status' => $status, 'message' => $message, 'next_at' => $nextAt, 'seen_at' => now()->toIso8601String()];
            if ($clearRun) {
                unset($m['run_requested_at']);
            }

            return $m;
        });
    }

    public static function requestRun(): void
    {
        JsonFile::update(self::metaPath(), fn ($m) => ['run_requested_at' => now()->toIso8601String()] + $m);
    }

    public static function runRequested(): bool
    {
        return ! empty(self::meta()['run_requested_at']);
    }

    /** Status voor de app: wat de agent doet, in gewone woorden. Offline als hij 5 minuten niets meldde. */
    public static function agentStatus(): array
    {
        $meta = self::meta();
        $a = $meta['agent'] ?? null;
        $requested = ! empty($meta['run_requested_at']);
        if (! $a || Carbon::parse($a['seen_at'])->lt(now()->subMinutes(5))) {
            return ['key' => 'offline', 'label' => 'Offline', 'detail' => $a ? 'Laatst gezien ' . Carbon::parse($a['seen_at'])->timezone('Europe/Amsterdam')->format('j-n H:i') . '. Staat de iMac aan?' : 'Nog niet gezien. Staat de iMac aan?', 'busy' => false, 'requested' => $requested];
        }
        $next = ! empty($a['next_at']) ? Carbon::parse($a['next_at'])->timezone('Europe/Amsterdam')->format('H:i') : null;
        [$label, $detail] = match ($a['status']) {
            'searching' => ["Zoekt video's", $a['message'] ?? 'Bezig met zoeken'],
            'writing' => ['Schrijft reacties', $a['message'] ?? 'Claude schrijft voorstellen'],
            'sleeping' => ['Slaapt', $next ? "Tot $next" : 'Buiten 9:00 tot 21:00'],
            'paused' => ['Gepauzeerd', $a['message'] ?? 'Hervatten kan in beheer'],
            'error' => ['Fout', $a['message'] ?? 'Zie het log op de iMac'],
            default => ['Rust', $next ? "Volgende ronde om $next" : 'Wacht op de volgende ronde'],
        };
        if ($requested && ! in_array($a['status'], ['searching', 'writing'], true)) {
            [$label, $detail] = ['Run aangevraagd', 'De agent begint binnen een minuut'];
        }

        return ['key' => $a['status'], 'label' => $label, 'detail' => $detail, 'busy' => in_array($a['status'], ['searching', 'writing'], true), 'requested' => $requested];
    }
}
