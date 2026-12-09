<?php

namespace App\Support;

use App\Models\Motor;
use App\Services\SimulationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Berekende rondetijden op Assen en Zandvoort (9-12-2026). Vooraf doorgerekend in
 * resources/data/rondetijden.json (sleutel merk/model-slug); een motor die daar niet in staat (later
 * toegevoegd) wordt op aanvraag berekend en gecachet. Altijd met de standaardrijder van 75 kg op droog asfalt.
 */
class LapTimes
{
    private static ?array $data = null;

    public static function has(string $circuit): bool
    {
        return (bool) config('circuits.' . $circuit);
    }

    public static function key(Motor $m): string
    {
        return Str::slug($m->brand) . '/' . $m->slug();
    }

    /** [tijd in s, topsnelheid] of null. */
    public static function for(Motor $m, string $circuit): ?array
    {
        $pre = self::data()['circuits'][$circuit][self::key($m)] ?? null;
        if ($pre) {
            return $pre;
        }
        if (! $m->power_hp || ! $m->weight_kg) {
            return null;
        }

        return Cache::rememberForever('lap:v1:' . $circuit . ':' . $m->id, function () use ($m, $circuit) {
            $r = app(SimulationService::class)->lap($m, $circuit);

            return $r ? [$r['time'], $r['vmax']] : null;
        });
    }

    /**
     * Ranglijst: per model het snelste bouwjaar, snelste eerst.
     *
     * @return Collection<int, array{motor: Motor, time: float, vmax: int}>
     */
    public static function board(string $circuit, ?callable $filter = null): Collection
    {
        $rows = self::data()['circuits'][$circuit] ?? [];

        return Motor::query()->get()
            ->filter(fn (Motor $m) => isset($rows[self::key($m)]) && (! $filter || $filter($m)))
            ->map(fn (Motor $m) => ['motor' => $m, 'time' => $rows[self::key($m)][0], 'vmax' => $rows[self::key($m)][1]])
            ->sortBy('time')
            ->unique(fn ($r) => Str::lower($r['motor']->brand . '|' . $r['motor']->model))
            ->values();
    }

    public static function format(float $s): string
    {
        return intdiv((int) $s, 60) . ':' . str_pad(number_format(fmod($s, 60), 2, ',', ''), 5, '0', STR_PAD_LEFT);
    }

    private static function data(): array
    {
        return self::$data ??= json_decode(@file_get_contents(resource_path('data/rondetijden.json')) ?: '{}', true) ?: [];
    }
}
