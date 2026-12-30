<?php

namespace App\Support;

use App\Models\Motor;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Koppelt een RDW-voertuig aan een model in onze database. Gebruikt door de kentekencheck en Mijn garage. */
class RdwMatch
{
    /**
     * Modellen die passen: zelfde merk, cilinderinhoud binnen 5% en vermogen in de buurt. Een zekere match
     * alleen als ook de naam overeenkomt; de RDW gebruikt vaak fabriekscodes (MTT890 is een Tracer 9), dus
     * anders geven we kandidaten terug als "mogelijk".
     *
     * @return array{0: ?Motor, 1: Collection<int, Motor>}
     */
    public static function find(array $v): array
    {
        if (empty($v['brand']) || empty($v['cc'])) {
            return [null, collect()];
        }
        $alnum = fn ($s) => preg_replace('/[^a-z0-9]/', '', Str::lower((string) $s));
        $rdwName = $alnum($v['model']);
        $pool = Motor::query()->whereRaw('lower(brand) = ?', [mb_strtolower($v['brand'])])->get()
            ->filter(fn (Motor $m) => $m->displacement_cc && abs($m->displacement_cc - $v['cc']) <= $v['cc'] * 0.05)
            ->filter(fn (Motor $m) => ! $v['hp'] || abs($m->power_hp - $v['hp']) <= max(8, $v['hp'] * 0.15))
            ->sortBy(fn (Motor $m) => abs(($m->year ?? 0) - ($v['year'] ?? 0)));
        $sure = strlen($rdwName) >= 3 ? $pool->first(function (Motor $m) use ($alnum, $rdwName) {
            $name = $alnum($m->model);

            return $name !== '' && (str_contains($rdwName, $name) || str_contains($name, $rdwName));
        }) : null;

        return [$sure, $sure ? collect() : $pool->unique(fn (Motor $m) => Str::lower($m->model))->take(3)->values()];
    }
}
