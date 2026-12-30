<?php

use App\Console\Commands\NewsCrawlCommand;
use App\Models\SimulationLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('news:crawl {--dry-run : Only log findings, do not save or publish}', function () {
    $this->call(NewsCrawlCommand::class, [
        '--dry-run' => $this->option('dry-run'),
    ]);
})->purpose('Crawl motor news');

Schedule::call(function (): void {
    SimulationLog::query()
        ->where('created_at', '<', now()->subHours(25))
        ->delete();
})->hourly();

// IP-adressen bij AI-zoekopdrachten na 30 dagen weg (privacyverklaring, 7-12-2026).
Schedule::call(fn () => \App\Models\AiUsageLog::pruneIps())->daily();

// Mijn garage: garage:herinner loopt mee met news:crawl, zie NewsCrawlCommand (29-12-2026).
