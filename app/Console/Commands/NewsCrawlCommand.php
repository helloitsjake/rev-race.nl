<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NewsCrawlCommand extends Command
{
    protected $signature = 'news:crawl {--dry-run : Only log findings, do not save or publish}';
    protected $description = 'Crawl motornieuws, laat het herschrijven door AI en en publiceer het. Herschrijft ook nog Engelstalige nieuwsartikelen naar het Nederlands.';

    public function handle(\App\Services\NewsCrawlService $service)
    {
        // Mijn garage lift mee op deze taak (29-12-2026): dit is de enige dagelijkse taak in Plesk. Eerst de
        // herinneringen, los van het nieuws, zodat een fout in het een het ander niet tegenhoudt.
        if (! $this->option('dry-run')) {
            try {
                $this->call('garage:herinner');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->info('Starting automated news crawl...');

        $service->crawl($this->option('dry-run'));

        $this->info('News crawl completed.');
    }
}
