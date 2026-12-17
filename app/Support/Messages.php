<?php

namespace App\Support;

use App\Models\MotorReport;
use App\Models\PartnerApplication;
use Illuminate\Support\Collection;

/**
 * Alle berichten als één lijst (17-12-2026): contact uit het logboek van Inbox, partneraanmeldingen
 * en meldingen over motoren uit de database. Het logboek bewaart van die laatste twee alleen het
 * nummer en of de mail lukte. Zaakclaims staan op hun eigen scherm. Afgehandeld staat in
 * storage/app/beheer/afgehandeld.json: {sleutel: {at, by}}.
 */
class Messages
{
    /** Berichten van voor het logboek (8-12-2026) tellen niet als open: die staan in hello@. */
    public const OPEN_FROM = '2026-12-08';

    public static function path(): string
    {
        return storage_path('app/beheer/afgehandeld.json');
    }

    /** @return Collection<int, array<string, mixed>> nieuwste eerst */
    public static function all(): Collection
    {
        $log = Inbox::recent(500);
        $failed = $log->where('mailed', false)->filter(fn ($m) => isset($m['id']))->map(fn ($m) => $m['type'] . '-' . $m['id'])->flip();
        $done = JsonFile::read(self::path());

        $contact = $log->where('type', 'contact')->map(fn ($m) => [
            'key' => 'contact-' . substr(sha1(($m['created_at'] ?? '') . ($m['email'] ?? '') . ($m['message'] ?? '')), 0, 16),
            'kind' => 'Contact', 'title' => $m['name'] ?? '', 'text' => $m['message'] ?? '', 'email' => $m['email'] ?? null,
            'at' => \Illuminate\Support\Carbon::parse($m['created_at']), 'mailed' => $m['mailed'] ?? true,
        ]);
        $partners = PartnerApplication::query()->latest()->limit(100)->get()->map(fn ($p) => [
            'key' => 'partner-' . $p->id, 'kind' => 'Partneraanmelding, ' . $p->category, 'title' => $p->company_name, 'text' => (string) $p->message,
            'email' => $p->email, 'phone' => $p->phone, 'contact' => $p->contact_name, 'url' => $p->website_url,
            'at' => $p->created_at, 'mailed' => ! $failed->has('partner-' . $p->id),
        ]);
        $reports = MotorReport::query()->with('motor')->latest()->limit(100)->get()->map(fn ($r) => [
            'key' => 'melding-' . $r->id, 'kind' => 'Melding over een motor', 'title' => $r->motor?->label() ?? 'Verwijderde motor', 'text' => $r->message,
            'email' => $r->reporter_email, 'at' => $r->created_at, 'mailed' => ! $failed->has('melding-' . $r->id),
        ]);

        return collect()->concat($contact)->concat($partners)->concat($reports)
            ->map(fn ($m) => $m + ['done' => isset($done[$m['key']]) || $m['at']->lt(self::OPEN_FROM)])
            ->sortByDesc(fn ($m) => $m['at']->getTimestamp())->values();
    }

    public static function setDone(string $key, bool $done, string $by): void
    {
        JsonFile::update(self::path(), function (array $all) use ($key, $done, $by) {
            unset($all[$key]);

            return $done ? $all + [$key => ['at' => now()->toIso8601String(), 'by' => $by]] : $all;
        });
    }
}
