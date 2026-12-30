<?php

namespace App\Support;

use App\Models\GarageMotor;

/** Kostenoverzicht van een motor in de garage (Garage Plus). Alleen met cijfers van de eigenaar zelf. */
class GarageCosts
{
    /** @return array{rows: array<string, float>, month: float, per_km: ?float, km_year: ?int, fuel_label: ?string} bedragen in euro's per maand */
    public static function make(GarageMotor $bike): array
    {
        $service = $bike->entries->where('status', 'done')
            ->filter(fn ($e) => $e->happened_on->gte(today()->subYear()))->sum('cost_cents') / 100;
        $kmYear = $bike->kmPerDay() !== null ? (int) round($bike->kmPerDay() * 365) : null;
        $rows = ['Onderhoud' => $service / 12];
        if ($bike->insurance_month_cents) {
            $rows['Verzekering'] = $bike->insurance_month_cents / 100;
        }
        if ($bike->tax_quarter_cents) {
            $rows['Wegenbelasting'] = $bike->tax_quarter_cents / 300;
        }
        $fuel = null;
        if ($bike->fuel_per_100 && $kmYear) {
            $fuel = PlatformData::mrb()['fuel'] ?? null;
            if (! empty($fuel['price'])) {
                $rows['Brandstof'] = $kmYear / 12 / 100 * $bike->fuel_per_100 * $fuel['price'];
            }
        }
        $month = array_sum($rows);

        return [
            'rows' => $rows,
            'month' => $month,
            'per_km' => $kmYear ? $month * 12 / $kmYear : null,
            'km_year' => $kmYear,
            'fuel_label' => $fuel['date_label'] ?? null,
        ];
    }
}
