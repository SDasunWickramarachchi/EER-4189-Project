<?php

namespace App\Console\Commands;

use App\Models\ChatbotAnswer;
use App\Models\Package;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Services\ImageAudit as A;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan ashan:audit            report only (changes nothing)
 * php artisan ashan:audit --indexes  also create the database indexes (safe to repeat)
 */
class AshanAudit extends Command
{
    protected $signature = 'ashan:audit {--indexes : Create the recommended MongoDB indexes}';

    protected $description = 'Performance check: image sizes, API answer sizes/speed, database indexes';

    private int $warnings = 0;

    public function handle(): int
    {
        $this->images();
        $this->api();
        $this->indexes();

        $this->newLine();
        $this->warnings === 0
            ? $this->info('Audit finished: nothing to fix.')
            : $this->warn("Audit finished: {$this->warnings} thing(s) worth fixing (see above).");

        return self::SUCCESS;
    }

    private function images(): void
    {
        $this->line('<options=bold>1. Image sizes</>');
        $roots = [public_path('images'), storage_path('app/public')];
        $files = [];
        foreach ($roots as $root) {
            if (! is_dir($root)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && in_array(strtolower($f->getExtension()), A::EXT, true)) {
                    $files[] = $f->getPathname();
                }
            }
        }

        if (! $files) {
            $this->line('   No images found yet.');

            return;
        }

        $total = 0;
        $bad   = [];
        foreach ($files as $path) {
            $bytes = (int) filesize($path);
            $total += $bytes;
            $info  = @getimagesize($path);
            $p     = A::problems($path, $bytes, $info[0] ?? null, $info[1] ?? null);
            if ($p) {
                $bad[] = [$path, $bytes, $p];
            }
        }
        usort($bad, fn ($a, $b) => $b[1] <=> $a[1]);

        $this->line('   ' . count($files) . ' image(s), ' . A::size($total) . ' in total.');
        foreach (array_slice($bad, 0, 15) as [$path, $bytes, $p]) {
            $this->warnings++;
            $this->line('  <comment> HEAVY </comment> ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path));
            foreach ($p as $sentence) {
                $this->line("          - $sentence");
            }
        }
        if (count($bad) > 15) {
            $this->line('   ... and ' . (count($bad) - 15) . ' more.');
        }
        $bad ? $this->line('   Fix: re-save the heavy ones as WebP/JPEG (quality ~82) at the suggested size, e.g. squoosh.app.'
            . ' Photos uploaded through the admin Portfolio screen are already resized and converted automatically.')
            : $this->line('  <info>OK</info>  All images are a sensible size.');
        $this->newLine();
    }

    private function api(): void
    {
        $this->line('<options=bold>2. Answer size and speed of the public APIs</>');
        $jobs = [
            'GET /api/portfolios'  => fn () => PortfolioItem::where('status', 'published')->get()->toArray(),
            'GET /api/packages'    => fn () => Package::where('status', 'active')->get()->toArray(),
            'GET /api/testimonials' => fn () => Testimonial::where('status', 'approved')->get()->toArray(),
            'GET /api/chatbot/config' => fn () => ChatbotAnswer::where('is_active', true)->get()->toArray(),
        ];
        foreach ($jobs as $label => $job) {
            try {
                $t     = microtime(true);
                $data  = $job();
                $ms    = (microtime(true) - $t) * 1000;
                $bytes = strlen((string) json_encode($data));
                $p     = A::apiProblems($bytes, $ms);
                if ($p) {
                    $this->warnings++;
                    $this->line("  <comment> SLOW </comment> $label: " . implode('; ', $p));
                } else {
                    $this->line("  <info>OK</info>  $label: " . count($data) . ' item(s), ' . A::size($bytes) . ', ' . round($ms) . ' ms');
                }
            } catch (\Throwable $e) {
                $this->warnings++;
                $this->line("  <error> FAILED </error> $label: " . mb_substr($e->getMessage(), 0, 150));
            }
        }
        $this->line('   (Speed is measured from this computer to Atlas, so the first call is the slowest.)');
        $this->newLine();
    }

    /** Indexes for Hemal's collections only. Teammates' collections are only suggested. */
    private function indexes(): void
    {
        $this->line('<options=bold>3. Database indexes</>');
        $wanted = [
            'portfolios'            => [['status' => 1]],
            'packages'              => [['status' => 1]],
            'testimonials'          => [['status' => 1], ['external_id' => 1]],
            'chatbot_answers'       => [['is_active' => 1, 'sort' => 1]],
            'chatbot_flows'         => [['is_active' => 1]],
            'chatbot_conversations' => [['session_id' => 1], ['created_at' => -1], ['updated_at' => -1]],
        ];

        if (! $this->option('indexes')) {
            foreach ($wanted as $col => $list) {
                $this->line("   $col: " . implode(', ', array_map(fn ($i) => implode('+', array_keys($i)), $list)));
            }
            $this->line('   Run  php artisan ashan:audit --indexes  to create them (makes lists and filters faster as data grows).');
            $this->line('   For the team: bookings (session_date, status) and inquiries (status, created_at) would also benefit.');

            return;
        }

        try {
            $db = DB::connection('ashan_mongo')->getMongoDB();
            foreach ($wanted as $col => $list) {
                foreach ($list as $keys) {
                    $db->selectCollection($col)->createIndex($keys);
                }
            }
            $this->line('  <info>OK</info>  Indexes created (existing ones were left as they are).');
        } catch (\Throwable $e) {
            $this->warnings++;
            $this->line('  <error> FAILED </error> ' . mb_substr($e->getMessage(), 0, 200));
        }
    }
}
