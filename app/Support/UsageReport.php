<?php

namespace App\Support;

use App\Models\GarageMotor;
use App\Models\SimulationResult;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Wat mensen op RevRace doen volgens onze eigen database (17-12-2026): races en accounts.
 * Alleen aantallen, geen namen of adressen. Dagen lopen tot en met vandaag.
 */
class UsageReport
{
    public static function make(int $days): array
    {
        $today = now('Europe/Amsterdam')->startOfDay();
        $from = $today->copy()->subDays($days - 1);
        $prevFrom = $from->copy()->subDays($days);
        $utc = fn (Carbon $d) => $d->copy()->utc();

        $races = SimulationResult::query()->where('created_at', '>=', $utc($from))->with(['motorA', 'motorB'])
            ->get(['id', 'motor_a_id', 'motor_b_id', 'winner', 'created_at']);
        $first = SimulationResult::query()->min('created_at');
        $daily = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $daily[$d->toDateString()] = 0;
        }
        foreach ($races as $r) {
            $daily[$r->created_at->timezone('Europe/Amsterdam')->toDateString()]++;
        }

        $motors = [];
        $pairs = [];
        foreach ($races as $r) {
            foreach (['A' => $r->motorA, 'B' => $r->motorB] as $side => $m) {
                if ($m) {
                    $motors[$m->id] ??= [$m->label(), 0, 0];
                    $motors[$m->id][1]++;
                    $motors[$m->id][2] += $r->winner === $side ? 1 : 0;
                }
            }
            if ($r->motorA && $r->motorB) {
                $two = collect([$r->motorA, $r->motorB])->sortBy('id')->values();
                $key = $two->pluck('id')->implode('-');
                $pairs[$key] ??= [$two[0]->label() . ' tegen ' . $two[1]->label(), 0];
                $pairs[$key][1]++;
            }
        }

        return [
            'races' => $races->count(),
            'racesPrev' => $first && Carbon::parse($first)->lte($utc($prevFrom)->addDay())
                ? SimulationResult::query()->where('created_at', '>=', $utc($prevFrom))->where('created_at', '<', $utc($from))->count() : null,
            'daily' => array_map(null, array_keys($daily), array_values($daily)),
            'motors' => collect($motors)->sortByDesc(1)->take(25)->map(fn ($r) => [$r[0], $r[1], $r[2] . ' keer gewonnen'])->values()->all(),
            'pairs' => collect($pairs)->sortByDesc(1)->take(15)->map(fn ($r) => [$r[0], $r[1], null])->values()->all(),
            'users' => User::query()->count(),
            'usersNew' => User::query()->where('created_at', '>=', $utc($from))->count(),
            'garage' => GarageMotor::query()->count(),
            'garageUsers' => GarageMotor::query()->distinct()->count('user_id'),
            'garagePlates' => GarageMotor::query()->whereNotNull('plate')->count(),
            'garageNew' => GarageMotor::query()->where('created_at', '>=', $utc($from))->count(),
            'garageEntries' => \App\Models\MaintenanceEntry::query()->count(),
            'garageActive' => \App\Models\MileageReading::query()->join('garage_motors', 'garage_motors.id', '=', 'mileage_readings.garage_motor_id')
                ->whereRaw("julianday(mileage_readings.read_on) - julianday(garage_motors.created_at) >= 30")->distinct()->count('garage_motors.user_id'),
            'plusInterest' => User::query()->whereNotNull('plus_interest_at')->count(),
            'sources' => User::query()->whereNotNull('referral_source')->pluck('referral_source')->countBy()->sortDesc()
                ->map(fn ($n, $k) => [User::REFERRAL_SOURCES[$k] ?? $k, $n, null])->values()->all(),
        ];
    }
}
