<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Kliks naar partners en aanbieders, zelf geteld (6-12-2026). Zonder cookies en zonder
 * persoonsgegevens: alleen datum, bestemming (domein) en campagne, opgeteld per dag. Zo zie je
 * alle kliks, ook van bezoekers die geen toestemming voor Google Analytics geven (ongeveer 5 op 6),
 * en heb je harde cijfers richting partners. Opslag in storage/app/clicks/JJJJ-MM.json, met
 * bestandsvergrendeling, zoals LeadStore (productie heeft geen php-cli voor migraties).
 */
class ClickStore
{
    public static function add(string $partner, string $campaign): void
    {
        $partner = strtolower(preg_replace('/^www\./', '', substr($partner, 0, 80)));
        $campaign = preg_replace('/[^a-z0-9\-]/', '', strtolower(substr($campaign, 0, 40))) ?: 'onbekend';
        if (! preg_match('/^[a-z0-9.\-]+\.[a-z]{2,}$/', $partner)) {
            return;
        }
        $file = self::file(now()->format('Y-m'));
        if (! is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }
        $fh = fopen($file, 'c+');
        if (! $fh) {
            return;
        }
        flock($fh, LOCK_EX);
        $data = json_decode(stream_get_contents($fh) ?: '{}', true) ?: [];
        $day = now()->toDateString();
        $data[$day][$partner][$campaign] = ($data[$day][$partner][$campaign] ?? 0) + 1;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
    }

    /** Totaal per partner over de laatste $days dagen: [partner => ['total' => n, 'campaigns' => [...]]]. */
    public static function summary(int $days = 30): Collection
    {
        $from = now()->subDays($days - 1)->toDateString();
        $rows = [];
        foreach (self::months($days) as $month) {
            $file = self::file($month);
            if (! is_file($file)) {
                continue;
            }
            foreach (json_decode(file_get_contents($file), true) ?: [] as $day => $partners) {
                if ($day < $from) {
                    continue;
                }
                foreach ($partners as $partner => $campaigns) {
                    foreach ($campaigns as $c => $n) {
                        $rows[$partner]['total'] = ($rows[$partner]['total'] ?? 0) + $n;
                        $rows[$partner]['campaigns'][$c] = ($rows[$partner]['campaigns'][$c] ?? 0) + $n;
                    }
                }
            }
        }

        return collect($rows)->sortByDesc('total');
    }

    /** Totaal per dag over de laatste $days dagen: [JJJJ-MM-DD => n]. */
    public static function perDay(int $days): array
    {
        $out = [];
        foreach (self::months($days) as $month) {
            foreach (is_file(self::file($month)) ? (json_decode(file_get_contents(self::file($month)), true) ?: []) : [] as $day => $partners) {
                $out[$day] = array_sum(array_map('array_sum', $partners));
            }
        }

        return $out;
    }

    /** Alle maanden (JJJJ-MM) die de laatste $days dagen raken. */
    private static function months(int $days): array
    {
        $out = [];
        for ($m = now()->subDays($days - 1)->startOfMonth(); $m->lte(now()); $m->addMonth()) {
            $out[] = $m->format('Y-m');
        }

        return $out;
    }

    private static function file(string $month): string
    {
        return storage_path('app/clicks/' . $month . '.json');
    }
}
