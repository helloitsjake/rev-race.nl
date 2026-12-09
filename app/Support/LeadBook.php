<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Rijschoolleads met status (9-12-2026, leadmachine). storage/app/beheer/leads.json, sleutel = id.
 * Status: new (binnen), sent (exclusief naar een rijschool), sold (gefactureerd of gratis lead
 * gebruikt), nomatch (geen rijschool in de buurt), withdrawn (aanvrager trok in).
 */
class LeadBook
{
    public const STATUSES = ['new' => 'Nieuw', 'sent' => 'Doorgestuurd', 'nomatch' => 'Geen match', 'withdrawn' => 'Ingetrokken'];

    public static function path(): string
    {
        return storage_path('app/beheer/leads.json');
    }

    public static function create(array $lead): array
    {
        $lead = $lead + ['id' => bin2hex(random_bytes(6)), 'status' => 'new', 'assignments' => [], 'log' => [], 'created_at' => now()->toIso8601String()];
        JsonFile::update(self::path(), function (array $all) use ($lead) {
            $all[$lead['id']] = $lead;

            return $all;
        });

        return $lead;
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
}
