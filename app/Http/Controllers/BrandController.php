<?php

namespace App\Http\Controllers;

use App\Models\Motor;
use App\Support\Alternatives;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $motors = Motor::query()->get(['brand', 'category']);

        // Per merk ook de verdeling over segmenten, voor het segmentfilter op het overzicht.
        $brands = $motors->groupBy('brand')
            ->map(fn ($group, $brand) => [
                'brand' => $brand,
                'slug' => Str::slug($brand),
                'count' => $group->count(),
                'segments' => $group->whereNotNull('category')->countBy('category')->sortDesc()->all(),
            ])
            ->sortKeys()
            ->values();

        $segments = collect(Motor::CATEGORIES)
            ->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'count' => $motors->where('category', $key)->count()])
            ->filter(fn ($segment) => $segment['count'] > 0)
            ->values();

        return view('brands', ['brands' => $brands, 'segments' => $segments]);
    }

    public function show(string $merk): View
    {
        $motors = Motor::query()->get();
        $brandMotors = $motors->filter(fn (Motor $motor) => Str::slug($motor->brand) === $merk)->values();

        abort_if($brandMotors->isEmpty(), 404);

        $brandName = $brandMotors->first()->brand;

        $comparisons = $this->brandComparisons($motors, $brandMotors);

        return view('brand-show', [
            'brand' => $brandName,
            'slug' => $merk,
            'motors' => $brandMotors->sortBy('model')->values(),
            'comparisons' => $comparisons,
        ]);
    }

    public function showModel(string $merk, string $model): View|RedirectResponse
    {
        if (isset(Motor::RENAMED_SLUGS[$model])) {
            return redirect()->route('brands.model', [$merk, Motor::RENAMED_SLUGS[$model]], 301);
        }

        $motors = Motor::query()->get();
        $motor = $motors->first(fn (Motor $candidate) => Str::slug($candidate->brand) === $merk && $candidate->slug() === $model);

        abort_if(! $motor, 404);

        return view('brand-model-show', [
            'brandSlug' => $merk,
            'motor' => $motor,
            'hasAlternatives' => Alternatives::isListed($motor),
            'comparisons' => $this->modelComparisons($motors, $motor),
        ]);
    }

    /**
     * Alternatieven voor één model (24-11-2026). Alleen voor de modellen in
     * config/alternatieven.php, zie App\Support\Alternatives voor de keuze en het waarom.
     */
    public function alternatives(string $merk, string $model): View|RedirectResponse
    {
        if (isset(Motor::RENAMED_SLUGS[$model])) {
            return redirect()->route('brands.alternatives', [$merk, Motor::RENAMED_SLUGS[$model]], 301);
        }

        $motors = Motor::query()->get();
        $motor = $motors->first(fn (Motor $candidate) => Str::slug($candidate->brand) === $merk && $candidate->slug() === $model);

        abort_if(! $motor || ! Alternatives::isListed($motor), 404);

        $alternatives = Alternatives::for($motor, $motors);

        abort_if($alternatives->count() < Alternatives::MIN, 404);

        return view('alternatives', [
            'brandSlug' => $merk,
            'motor' => $motor,
            'alternatives' => $alternatives,
        ]);
    }

    /**
     * Vergelijkingen voor één specifiek model: alle andere motoren in dezelfde categorie, merk
     * van $motor eerst. Bewust ONGELIMITEERD (geen take()): dit is de enige plek die alle
     * ~9.900 vergelijkingspagina's van interne links voorziet. Elk vergelijkingspaar zit in
     * ComparisonController::pairs() (dezelfde categorie-restrictie), dus met dit model-paar
     * ongelimiteerd krijgt iedere vergelijking minstens 2 inkomende links (vanaf de paginas van
     * beide betrokken modellen) in plaats van orphan te blijven zoals bij de vorige take(6).
     *
     * @param  Collection<int, Motor>  $motors
     * @return Collection<int, array{motor: Motor, slug: string}>
     */
    private function modelComparisons(Collection $motors, Motor $motor): Collection
    {
        return $motors
            ->filter(fn (Motor $other) => $other->category !== null
                && $other->category === $motor->category
                && $other->isNot($motor))
            ->sort(fn (Motor $a, Motor $b) => [$a->brand === $motor->brand ? 0 : 1, $a->brand, $a->model]
                <=> [$b->brand === $motor->brand ? 0 : 1, $b->brand, $b->model])
            ->map(fn (Motor $other) => [
                'motor' => $other,
                'slug' => ComparisonController::canonicalSlug($motor, $other),
            ])
            ->values();
    }

    /**
     * Vergelijkingen binnen dezelfde categorie waar minstens één van de twee motoren dit merk is,
     * zelfde beperking als ComparisonController::pairs() (alleen binnen categorie, geen kruis
     * tussen bijv. cruiser en supersport).
     *
     * @param  Collection<int, Motor>  $allMotors
     * @param  Collection<int, Motor>  $brandMotors
     * @return Collection<int, array{motorA: Motor, motorB: Motor, slug: string}>
     */
    private function brandComparisons(Collection $allMotors, Collection $brandMotors): Collection
    {
        $comparisons = collect();

        foreach ($brandMotors as $motorA) {
            if ($motorA->category === null) {
                continue;
            }

            $others = $allMotors->filter(fn (Motor $motor) => $motor->category === $motorA->category
                && $motor->isNot($motorA));

            foreach ($others as $motorB) {
                $comparisons->push([
                    'motorA' => $motorA,
                    'motorB' => $motorB,
                    'slug' => ComparisonController::canonicalSlug($motorA, $motorB),
                ]);
            }
        }

        return $comparisons
            ->unique(fn ($row) => collect([$row['motorA']->id, $row['motorB']->id])->sort()->implode('-'))
            ->take(12)
            ->values();
    }
}
