<?php

namespace App\Console\Commands;

use App\Http\Controllers\GarageStartController;
use App\Mail\GarageReminder;
use App\Models\GarageMotor;
use App\Models\User;
use App\Support\RdwLookup;
use App\Support\ServiceAdvice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dagelijks (29-12-2026): kijkt wekelijks per motor bij de RDW naar terugroepacties, en mailt bij gepland
 * onderhoud, een verouderde kilometerstand of een nieuwe terugroepactie. Eén mail per persoon per keer,
 * alleen naar een bevestigd adres. Pas na het versturen zetten we iets op herinnerd.
 */
class GarageRemindersCommand extends Command
{
    protected $signature = 'garage:herinner {--dry-run : Toon wat er verstuurd zou worden, zonder te mailen of op te slaan}';

    protected $description = 'Verstuur herinneringen voor Mijn garage';

    private const RDW_PER_RUN = 300;

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        if (! $dry) {
            $this->forgetOldPlates();
            $this->refreshRdw();
        }
        $sent = 0;
        User::query()->where('garage_mail', true)->whereNotNull('email_verified_at')->whereHas('garageMotors')
            ->with(['garageMotors.motor', 'garageMotors.readings', 'garageMotors.entries'])
            ->chunkById(100, function ($users) use ($dry, &$sent): void {
                foreach ($users as $user) {
                    try {
                        $sent += $this->remind($user, $dry) ? 1 : 0;
                    } catch (Throwable $e) {
                        report($e); // één kapot account mag de rest niet tegenhouden
                    }
                }
            });
        $this->info($sent . ($dry ? ' herinneringen klaar (niet verstuurd).' : ' herinneringen verstuurd.'));

        return self::SUCCESS;
    }

    private function remind(User $user, bool $dry): bool
    {
        $bikes = [];
        $after = [];
        foreach ($user->garageMotors as $bike) {
            $lines = [];
            if ($bike->hasRecall() && empty($bike->rdw['recall_mailed'])) {
                $lines[] = 'De RDW meldt een openstaande terugroepactie. Neem contact op met een dealer van je merk, herstel is gratis.';
                $after[] = fn () => $bike->update(['rdw' => ['recall_mailed' => true] + $bike->rdw]);
            }
            foreach ($bike->planned() as $entry) {
                if (! $entry->reminded_at && $entry->state(estimate: true) !== 'ok') {
                    $lines[] = $entry->label() . ': ' . $entry->dueText() . '.';
                    $after[] = fn () => $entry->newQuery()->whereKey($entry->id)->update(['reminded_at' => now()]);
                }
            }
            // Pitcrew-advies (Plus): alleen als er een schema is en er nog geen beurt gepland staat.
            $advice = $user->isPremium() ? ServiceAdvice::for($bike) : null;
            $due = array_filter([
                'een beurt' => $advice && ! $advice['planned'] ? $advice['next'] : null,
                'nieuwe olie' => $advice && ! $advice['oil_planned'] ? $advice['oil'] : null,
            ], fn ($e) => $e && $e->state(estimate: true) !== 'ok');
            $new = array_filter($due, fn ($e) => ! in_array(ServiceAdvice::key($e), explode(';', (string) $bike->advice_mailed), true));
            foreach ($new as $what => $e) {
                $lines[] = "Volgens het onderhoudsschema is je motor toe aan {$what}: " . $e->dueText() . '.';
            }
            if ($new) {
                $keys = implode(';', array_map(ServiceAdvice::key(...), $due));
                $after[] = fn () => $bike->update(['advice_mailed' => $keys]);
            }
            $months = $bike->km_reminder_months;
            $last = $bike->lastReading()?->read_on ?? $bike->created_at;
            if ($months && $last->lte(now()->subMonthsNoOverflow($months)) && (! $bike->km_reminded_at || $bike->km_reminded_at->lte(now()->subMonthsNoOverflow($months)))) {
                $lines[] = $bike->currentKm() !== null
                    ? 'Wat is je kilometerstand nu? De laatste was ' . number_format($bike->currentKm(), 0, ',', '.') . ' km.'
                    : 'Vul je kilometerstand in, dan kunnen we met je meetellen.';
                $after[] = fn () => $bike->update(['km_reminded_at' => now()]);
            }
            if ($lines) {
                $bikes[] = ['name' => $bike->name(), 'url' => route('garage.show', $bike), 'lines' => $lines];
            }
        }
        if (! $bikes) {
            return false;
        }
        if ($dry) {
            foreach ($bikes as $b) {
                $this->line("account {$user->id}: " . count($b['lines']) . ' melding(en)');
            }

            return true;
        }
        try {
            Mail::to($user->email)->send(new GarageReminder($user, $bikes));
        } catch (Throwable $e) {
            report($e); // één kapot adres mag de rest niet tegenhouden; morgen opnieuw

            return false;
        }
        foreach ($after as $done) {
            $done();
        }

        return true;
    }

    /** Verlopen RDW-antwoorden blijven anders in de cachetabel staan; tot 30-12-2026 met het kenteken leesbaar. */
    private function forgetOldPlates(): void
    {
        if (config('cache.default') !== 'database') {
            return;
        }
        try {
            DB::table(config('cache.stores.database.table'))->where('key', 'like', '%rdw:%')->where('expiration', '<', now()->getTimestamp())->delete();
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function refreshRdw(): void
    {
        GarageMotor::query()->whereNotNull('plate')
            ->where(fn ($q) => $q->whereNull('rdw_checked_at')->orWhere('rdw_checked_at', '<=', now()->subDays(7)))
            ->orderBy('rdw_checked_at')->limit(self::RDW_PER_RUN)->get()
            ->each(function (GarageMotor $bike): void {
                try {
                    $v = RdwLookup::vehicle((string) $bike->plate);
                } catch (Throwable $e) {
                    report($e);
                    $v = null;
                }
                if (! $v || ! empty($v['error'])) {
                    if (! $v) { // onvindbaar: achteraan aansluiten, anders blokkeert hij de rij
                        GarageMotor::query()->whereKey($bike->id)->update(['rdw_checked_at' => now()]);
                    }

                    return;
                }
                $new = GarageStartController::snapshot($v);
                if ($new['recall'] && ! empty($bike->rdw['recall_mailed'])) {
                    $new['recall_mailed'] = true; // al gemeld, niet elke week opnieuw
                }
                $bike->update(['rdw' => $new, 'rdw_checked_at' => now()]);
            });
    }
}
