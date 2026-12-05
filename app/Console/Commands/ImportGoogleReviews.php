<?php

namespace App\Console\Commands;

use App\Services\GoogleImporter;
use Illuminate\Console\Command;

/** php artisan reviews:import-google */
class ImportGoogleReviews extends Command
{
    protected $signature = 'reviews:import-google';

    protected $description = 'Import the latest Google reviews as pending testimonials';

    public function handle(): int
    {
        try {
            $r = GoogleImporter::run();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Google returned {$r['found']} review(s): {$r['added']} new, {$r['skipped']} already imported.");
        $this->line('Open /admin/reviews and approve the ones you want on the website.');

        return self::SUCCESS;
    }
}
