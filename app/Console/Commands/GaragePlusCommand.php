<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Garage Plus met de hand aan- of uitzetten, zolang er nog geen betaling is (29-12-2026). */
class GaragePlusCommand extends Command
{
    protected $signature = 'garage:plus {email} {--uit}';

    protected $description = 'Zet Garage Plus aan of uit voor een account';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Geen account met dit e-mailadres.');

            return self::FAILURE;
        }
        $user->update(['is_premium' => ! $this->option('uit'), 'premium_until' => null]);
        $this->info('Garage Plus staat ' . ($this->option('uit') ? 'uit' : 'aan') . '.');

        return self::SUCCESS;
    }
}
