<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Bezoek en kliks per motorzaak, zelf geteld (7-12-2026). Het bewijs richting zaken: "zoveel
 * mensen bekeken je pagina, zoveel klikten op route". Zonder cookies en zonder persoonsgegevens:
 * alleen datum, zaak en soort actie, opgeteld per dag. Telt ook bezoekers die Google Analytics
 * weigeren. Opslag in storage/app/shopstats/JJJJ-MM.json met bestandsvergrendeling, net als
 * ClickStore (productie heeft geen php-cli voor migraties).
 *
 * Acties: view (paginaweergave, via JavaScript zodat bots en gecachete herladers grotendeels
 * buiten blijven), website, route, phone, map (zaak aangeklikt op de motorkaart), claim.
 */
class ShopStats
{
    public const ACTIONS = ['view', 'website', 'route', 'phone', 'map', 'claim', 'proefles', 'proefrit'];

    /** Rijschoolpagina's tellen sinds 26-12-2026 mee (voor het partneroverzicht), met dit voorvoegsel. */
    public const SCHOOL_PREFIX = 'motorrijschool/';

    public static function add(string $shop, string $action): bool
    {
        if (! in_array($action, self::ACTIONS, true) || ! preg_match('#^[a-z0-9\-]+/[a-z0-9\-]+/[a-z0-9\-]+$#', $shop)) {
            return false;
        }
        [$p, $c, $z] = explode('/', $shop);
        if ($p . '/' === self::SCHOOL_PREFIX ? ! DrivingSchools::findBySlugs($c, $z) : ! PlatformData::findShop($p, $c, $z)) {
            return false;
        }
        $file = self::file(now()->format('Y-m'));
        if (! is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }
        $fh = fopen($file, 'c+');
        if (! $fh) {
            return false;
        }
        flock($fh, LOCK_EX);
        $data = json_decode(stream_get_contents($fh) ?: '{}', true) ?: [];
        $day = now()->toDateString();
        $data[$day][$shop][$action] = ($data[$day][$shop][$action] ?? 0) + 1;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);

        return true;
    }

    /**
     * Totaal per zaak over de laatste $days dagen, meest bekeken eerst:
     * [shop => ['view' => n, 'website' => n, ..., 'clicks' => n]].
     */
    public static function summary(int $days = 30): Collection
    {
        $from = now()->subDays($days - 1)->toDateString();
        $rows = [];
        $months = collect(range(0, (int) ceil($days / 28)))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)->format('Y-m'))->unique();
        foreach ($months as $month) {
            $file = self::file($month);
            if (! is_file($file)) {
                continue;
            }
            foreach (json_decode(file_get_contents($file), true) ?: [] as $day => $shops) {
                if ($day < $from) {
                    continue;
                }
                foreach ($shops as $shop => $actions) {
                    if (str_starts_with($shop, self::SCHOOL_PREFIX)) {
                        continue; // rijscholen niet in de ranglijst van zaken
                    }
                    foreach ($actions as $a => $n) {
                        $rows[$shop][$a] = ($rows[$shop][$a] ?? 0) + $n;
                    }
                }
            }
        }

        return collect($rows)->map(function (array $r) {
            $r += array_fill_keys(self::ACTIONS, 0);
            $r['clicks'] = $r['website'] + $r['route'] + $r['phone'];

            return $r;
        })->sortByDesc(fn ($r) => [$r['view'] + $r['map'], $r['clicks']]);
    }

    /** Kliks (website, route, bellen) van alle zaken samen per dag: [JJJJ-MM-DD => n]. */
    public static function clicksPerDay(int $days): array
    {
        $out = [];
        for ($m = now()->subDays($days - 1)->startOfMonth(); $m->lte(now()); $m->addMonth()) {
            $file = self::file($m->format('Y-m'));
            foreach (is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [] as $day => $shops) {
                $out[$day] = array_sum(array_map(fn ($a) => ($a['website'] ?? 0) + ($a['route'] ?? 0) + ($a['phone'] ?? 0), $shops));
            }
        }

        return $out;
    }

    /**
     * Totalen per actie voor één zaak in één kalendermaand (JJJJ-MM), voor het maandrapport (9-12-2026).
     *
     * @return array<string, int>
     */
    public static function month(string $month, string $shop): array
    {
        $out = array_fill_keys(self::ACTIONS, 0);
        $file = self::file($month);
        // (ook voor rijscholen: sleutel motorrijschool/{plaats}/{school})
        if (is_file($file)) {
            foreach (json_decode(file_get_contents($file), true) ?: [] as $day => $shops) {
                foreach ($shops[$shop] ?? [] as $a => $n) {
                    $out[$a] = ($out[$a] ?? 0) + $n;
                }
            }
        }
        $out['clicks'] = $out['website'] + $out['route'] + $out['phone'];

        return $out;
    }

    /** Sleutel van een zaak zoals de teller hem gebruikt: provincie/plaats/zaak. */
    public static function key(array $shop): string
    {
        return $shop['province_slug'] . '/' . $shop['city_slug'] . '/' . $shop['slug'];
    }

    private static function file(string $month): string
    {
        return storage_path('app/shopstats/' . $month . '.json');
    }
}
