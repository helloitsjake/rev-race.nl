<?php

namespace App\Services;

use App\Models\Motor;

class SimulationService
{
    /** Gemiddelde rijder als er niets is ingevuld (9-12-2026: leeg veld rekende met 0 kg). */
    public const DEFAULT_RIDER_KG = 75;

    /** Maximale remvertraging op droog asfalt, voor elke modus gelijk (ongeveer 1 g, goede rijder). */
    private const BRAKE_DECEL = 9.8;

    /**
     * Kalibratie van de bochtstralen in config/circuits.php (9-12-2026): met factor 2,6 rijdt een moderne
     * superbike rond de 1:36 op Assen, in de buurt van snelle clubtijden. Alle motoren delen dezelfde factor,
     * dus de onderlinge verschillen blijven eerlijk.
     */
    private const LAP_RADIUS_FACTOR = 2.6;

    /** Van krukas naar achterwiel gaat ongeveer 10% verloren (ketting, versnellingsbak). */
    private const DRIVETRAIN_EFFICIENCY = 0.9;

    public static function riderKg(mixed $kg): int
    {
        $kg = (int) $kg;

        return $kg > 0 ? min($kg, 200) : self::DEFAULT_RIDER_KG;
    }

    /**
     * @return array<string, mixed>
     */
    public function race(Motor $motorA, Motor $motorB, array $options): array
    {
        $condition = $this->condition($options['road_condition'] ?? 'dry');
        $distance = (int) ($options['distance_m'] ?? 500);
        $roadType = $options['road_type'] ?? 'straight';
        $riderA = self::riderKg($options['rider_a_kg'] ?? 0);
        $riderB = self::riderKg($options['rider_b_kg'] ?? $riderA);

        $a = $this->simulate($motorA, $distance, $condition, $riderA, $roadType);
        $b = $this->simulate($motorB, $distance, $condition, $riderB, $roadType);

        return [
            'time_a_s' => round($a['time'], 3),
            'time_b_s' => round($b['time'], 3),
            'winner' => $a['time'] <= $b['time'] ? 'A' : 'B',
            'delta_s' => round(abs($a['time'] - $b['time']), 3),
            'samples' => [
                'a' => $a['samples'],
                'b' => $b['samples'],
            ],
        ];
    }

    /**
     * Remafstand vanaf een gekozen snelheid. Remvertraging is vooral wegconditie
     * afhankelijk, met een lichte correctie voor gewicht (meer massa, iets meer
     * remweg bij gelijke bandengrip).
     *
     * @return array{distance_m: float, decel_ms2: float}
     */
    public function brakingDistance(Motor $motor, float $speedKmh, string $roadCondition): array
    {
        $condition = $this->condition($roadCondition);
        $speedMs = $speedKmh / 3.6;
        $weightFactor = (200 / max($motor->weight_kg, 1)) ** 0.15;
        $decel = self::BRAKE_DECEL * $condition['mu_b'] * $weightFactor;
        $distance = ($speedMs ** 2) / (2 * $decel);

        return [
            'distance_m' => round($distance, 1),
            'decel_ms2' => round($decel, 2),
        ];
    }

    /**
     * @return array<string, float>
     */
    private function condition(string $condition): array
    {
        return match ($condition) {
            'wet' => ['mu_t' => 0.70, 'mu_b' => 0.72, 'mu_c' => 0.65],
            'rain' => ['mu_t' => 0.45, 'mu_b' => 0.50, 'mu_c' => 0.40],
            default => ['mu_t' => 1.00, 'mu_b' => 1.00, 'mu_c' => 1.00],
        };
    }

    /**
     * @param  array<string, float>  $condition
     * @return array{time: float, samples: array<int, array{x: float, v: int}>}
     */
    private function simulate(Motor $motor, int $distance, array $condition, int $extraMass, string $roadType): array
    {
        if ($roadType === 'twisty') {
            return $this->twisty($motor, $distance, $condition, $extraMass);
        }

        return $this->straight($motor, $distance, $condition, $extraMass);
    }

    /**
     * @param  array<string, float>  $condition
     * @return array{time: float, samples: array<int, array{x: float, v: int}>}
     */
    private function straight(Motor $motor, int $distance, array $condition, int $extraMass): array
    {
        $dt = 0.005;
        $rho = 1.2;
        $rollingResistance = 0.015;
        $gravity = 9.81;
        $shiftSpeed = [0, 0, 18, 30, 44, 58, 75];
        $gearRatio = [0, 12.5, 8.8, 6.8, 5.5, 4.6, 4.0];
        $totalMass = $motor->weight_kg + $extraMass;
        $maxForce = $condition['mu_t'] * $totalMass * $gravity;

        $velocity = 0.0;
        $position = 0.0;
        $time = 0.0;
        $gear = 1;
        $samples = [];
        $lastSample = -1.0;

        while ($position < $distance && $time < 180) {
            if ($gear < 6 && $velocity > $shiftSpeed[$gear + 1]) {
                $gear++;
            }

            $driveForce = min(
                ($motor->torque_nm * $this->torqueFactor($motor, $velocity) * $gearRatio[$gear]) / 0.305,
                ($motor->power_hp * 745.7 * self::DRIVETRAIN_EFFICIENCY) / max($velocity, 1),
                $maxForce,
            );

            $drag = 0.5 * $rho * $motor->drag_coefficient * $motor->frontal_area_m2 * $velocity * $velocity;
            $rolling = $rollingResistance * $totalMass * $gravity;
            $acceleration = ($driveForce - $drag - $rolling) / $totalMass;

            $velocity = max(0, $velocity + ($acceleration * $dt));
            $position += $velocity * $dt;
            $time += $dt;

            if ($lastSample < 0 || $position - $lastSample > $distance / 80) {
                $lastSample = $position;
                $samples[] = ['x' => round(min($position, $distance), 2), 'v' => (int) round($velocity * 3.6)];
            }
        }

        return ['time' => $time, 'samples' => $samples];
    }

    /**
     * @param  array<string, float>  $condition
     * @return array{time: float, samples: array<int, array{x: float, v: int}>}
     */
    private function twisty(Motor $motor, int $distance, array $condition, int $extraMass, ?array $customPattern = null, float $startVelocity = 0.5): array
    {
        $dt = 0.005;
        $rho = 1.2;
        $rollingResistance = 0.015;
        $gravity = 9.81;
        $shiftSpeed = [0, 0, 18, 30, 44, 58, 75];
        $gearRatio = [0, 12.5, 8.8, 6.8, 5.5, 4.6, 4.0];
        $totalMass = $motor->weight_kg + $extraMass;
        $brakingDecel = self::BRAKE_DECEL * $condition['mu_b'];
        $maxForce = $condition['mu_t'] * $totalMass * $gravity;
        // Bochtsnelheid: de bandengrip bepaalt de basis, een lichtere motor stuurt sneller in en houdt
        // meer reserve. Lichter is dus iets sneller door de bocht, zwaarder iets langzamer.
        $cornerSkillFactor = max(0.95, min(1.06, 1 + (215 - $motor->weight_kg) / 600));
        // Hellingshoek per type (9-12-2026): grondspeling en banden bepalen hoe ver je kunt hellen. Een
        // cruiser of tourer schraapt eerder dan een sportmotor, dus neemt dezelfde bocht langzamer.
        $cornerSkillFactor *= match ($motor->category) {
            'sport' => 1.05, 'naked' => 1.02, 'retro', 'adventure' => 0.98, 'tourer' => 0.95, 'cruiser' => 0.88, default => 1.0,
        };

        $pattern = [
            ['type' => 'straight', 'distance' => 120],
            ['type' => 'corner', 'distance' => 70, 'radius' => 60],
            ['type' => 'straight', 'distance' => 90],
            ['type' => 'corner', 'distance' => 80, 'radius' => 45],
            ['type' => 'straight', 'distance' => 150],
            ['type' => 'corner', 'distance' => 60, 'radius' => 55],
            ['type' => 'straight', 'distance' => 100],
            ['type' => 'corner', 'distance' => 75, 'radius' => 70],
            ['type' => 'straight', 'distance' => 80],
            ['type' => 'corner', 'distance' => 65, 'radius' => 40],
        ];

        if ($customPattern !== null) {
            $pattern = $customPattern;
        }

        $segments = [];
        $covered = 0;
        $index = 0;
        while ($covered < $distance) {
            $segment = $pattern[$index % count($pattern)];
            $segment['distance'] = min($segment['distance'], $distance - $covered);
            $segments[] = $segment;
            $covered += $segment['distance'];
            $index++;
        }

        $steps = max(1, (int) ceil($distance / 2));
        $dx = $distance / $steps;
        $velocityLimit = array_fill(0, $steps, 300.0);
        $position = 0.0;

        foreach ($segments as $segment) {
            if ($segment['type'] === 'corner') {
                $limit = sqrt($condition['mu_c'] * $gravity * $segment['radius']) * $cornerSkillFactor;
                $start = (int) floor($position / $dx);
                $end = min($steps - 1, (int) floor(($position + $segment['distance']) / $dx));

                for ($i = $start; $i <= $end; $i++) {
                    $velocityLimit[$i] = min($velocityLimit[$i], $limit);
                }
            }

            $position += $segment['distance'];
        }

        for ($i = $steps - 2; $i >= 0; $i--) {
            $nextLimit = sqrt($velocityLimit[$i + 1] * $velocityLimit[$i + 1] + 2 * $brakingDecel * $dx);
            $velocityLimit[$i] = min($velocityLimit[$i], $nextLimit);
        }

        $velocity = min($startVelocity, $velocityLimit[0]);
        $position = 0.0;
        $time = 0.0;
        $gear = 1;
        while ($gear < 6 && $velocity > $shiftSpeed[$gear + 1]) {
            $gear++;
        }
        $samples = [];
        $lastSample = -1.0;

        for ($i = 0; $i < $steps && $position < $distance; $i++) {
            $target = $velocityLimit[$i];
            $innerSteps = max(5, (int) round($dx / max($velocity, 0.5) / $dt));
            $stepDt = $dx / max($velocity, 0.5) / $innerSteps;

            for ($j = 0; $j < $innerSteps && $position < $distance; $j++) {
                if ($gear < 6 && $velocity > $shiftSpeed[$gear + 1]) {
                    $gear++;
                }

                $driveForce = $velocity < $target ? min(
                    ($motor->torque_nm * $this->torqueFactor($motor, $velocity) * $gearRatio[$gear]) / 0.305,
                    ($motor->power_hp * 745.7 * self::DRIVETRAIN_EFFICIENCY) / max($velocity, 1),
                    $maxForce,
                ) : 0;

                $brakingForce = $velocity > $target ? $totalMass * $brakingDecel : 0;
                $drag = 0.5 * $rho * $motor->drag_coefficient * $motor->frontal_area_m2 * $velocity * $velocity;
                $rolling = $rollingResistance * $totalMass * $gravity;
                $acceleration = ($driveForce - $brakingForce - $drag - $rolling) / $totalMass;

                $velocity = max(0.5, $velocity + ($acceleration * $stepDt));
                $position += $velocity * $stepDt;
                $time += $stepDt;
            }

            if ($lastSample < 0 || $position - $lastSample > $distance / 80) {
                $lastSample = $position;
                $samples[] = ['x' => round(min($position, $distance), 2), 'v' => (int) round($velocity * 3.6)];
            }
        }

        return ['time' => $time, 'samples' => $samples];
    }

    /**
     * Rondetijd op een vereenvoudigde circuitlayout (config/circuits.php, 9-12-2026). Vliegende ronde: we
     * rijden twee rondes achter elkaar en nemen de tweede, zodat de snelheid over de finish meetelt.
     *
     * @return array{time: float, vmax: int}|null
     */
    public function lap(Motor $motor, string $circuit, string $roadCondition = 'dry', int $riderKg = self::DEFAULT_RIDER_KG): ?array
    {
        $c = config('circuits.' . $circuit);
        if (! $c) {
            return null;
        }
        $scale = $c['length'] / array_sum(array_map(fn ($s) => $s[1], $c['segments']));
        $pattern = array_map(fn ($s) => $s[0] === 'corner'
            ? ['type' => 'corner', 'distance' => (int) round($s[1] * $scale), 'radius' => $s[2] * self::LAP_RADIUS_FACTOR]
            : ['type' => 'straight', 'distance' => (int) round($s[1] * $scale)], $c['segments']);
        $length = array_sum(array_column($pattern, 'distance'));
        $condition = $this->condition($roadCondition);

        $first = $this->twisty($motor, $length, $condition, self::riderKg($riderKg), $pattern);
        $finishSpeed = (end($first['samples'])['v'] ?? 100) / 3.6;
        $lap = $this->twisty($motor, $length, $condition, self::riderKg($riderKg), $pattern, $finishSpeed);

        return ['time' => round($lap['time'], 2), 'vmax' => max(array_column($lap['samples'], 'v'))];
    }

    /**
     * Hoeveel van het koppel er bij lage snelheid al is. Twins, boxers en eencilinders trekken vroeg,
     * driecilinders en V4's zitten ertussen, viercilinders in lijn komen later op toeren, elektrisch
     * heeft alles vanaf stilstand. (9-12-2026: eerder telde elke 'v' in de omschrijving als twin, en
     * eencilinders en elektrisch kregen de slappe viercilindercurve.)
     */
    private function torqueFactor(Motor $motor, float $velocity): float
    {
        [$start, $full] = match (self::engineClass($motor->engine_type)) {
            'electric' => [1.0, 1.0],
            'twin' => [0.85, 8.0],
            'triple' => [0.76, 11.0],
            default => [0.68, 15.0],
        };

        return $velocity < $full ? $start + ($velocity / $full * (1 - $start)) : 1.0;
    }

    public static function engineClass(?string $engineType): string
    {
        $e = strtolower((string) $engineType);

        return match (true) {
            str_contains($e, 'elektr') || str_contains($e, 'electric') => 'electric',
            str_contains($e, 'inline-3') || str_contains($e, 'triple') || str_contains($e, 'driecilinder') || str_starts_with($e, 'v4') => 'triple',
            str_contains($e, 'twin') || str_contains($e, 'boxer') || str_contains($e, 'single') || str_contains($e, 'eencilinder') || str_contains($e, 'tweecilinder') => 'twin',
            default => 'four',
        };
    }
}
