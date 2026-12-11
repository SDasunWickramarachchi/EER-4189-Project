<?php

namespace App\Console\Commands;

use App\Models\Ashan\BookingRecord;
use App\Models\Ashan\InquiryRecord;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Providers\AshanIntegrationServiceProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * php artisan ashan:check
 * Checks that Hemal's part is wired in correctly and explains every problem in plain words.
 */
class AshanCheck extends Command
{
    protected $signature = 'ashan:check';

    protected $description = 'Check the MongoDB, admin-key, email and teammate-model settings';

    private int $problems = 0;

    public function handle(): int
    {
        $this->newLine();

        // 1. Is the provider switched on?
        $this->section('1. Wiring');
        if (app()->getProviders(AshanIntegrationServiceProvider::class)) {
            $this->good('AshanIntegrationServiceProvider is registered.');
        } else {
            $this->bad('The provider is NOT registered. Open bootstrap/providers.php and add this line inside the list:',
                'App\\Providers\\AshanIntegrationServiceProvider::class,');
            // Nothing else can work without it.
            return $this->finish();
        }

        $uris = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => $r->uri())->all();
        foreach (['api/admin/dashboard-summary', 'api/admin/portfolios', 'api/admin/testimonials', 'api/admin/chatbot/settings', 'api/chatbot/config', 'admin/portfolio', 'admin/reviews'] as $uri) {
            in_array($uri, $uris, true) ? $this->good("Route /$uri exists.") : $this->bad("Route /$uri is missing.");
        }

        view()->exists('layouts.admin')
            ? $this->good("The team's admin layout (layouts.admin) was found: the admin pages use it.")
            : $this->warn("   The team's admin layout is not in this project: the admin pages use the temporary built-in layout (works fine for testing).");

        // 2. Settings in .env
        $this->section('2. Settings in .env');
        $hasFirebase = class_exists(\App\Services\FirebaseTokenVerifier::class) && class_exists(\App\Models\Admin::class);
        $hasFirebase
            ? $this->good('Firebase admin login code found: admins who sign in can use the admin screens.')
            : $this->warn('   Firebase admin login code (Dilshari) not found in this project: only ADMIN_API_KEY opens the admin screens.');

        if (config('ashan.admin.api_key')) {
            $this->good('ADMIN_API_KEY is set (testing key for Thunder Client; remove it from .env before the final submission).');
        } elseif ($hasFirebase) {
            $this->good('ADMIN_API_KEY is empty: only real admin logins are accepted.');
        } else {
            $this->bad('ADMIN_API_KEY is empty and there is no Firebase login yet, so nothing can open the admin APIs. Add ADMIN_API_KEY=<a long secret> to .env, then run: php artisan config:clear');
        }
        if ($hasFirebase) {
            config('services.firebase.project_id')
                ? $this->good('FIREBASE_PROJECT_ID is set (' . config('services.firebase.project_id') . ').')
                : $this->bad('FIREBASE_PROJECT_ID is empty: every Firebase login will be refused. Copy it from the Firebase console > Project settings.');
            config('services.firebase.admin_email')
                ? $this->good('ADMIN_EMAIL is set (' . config('services.firebase.admin_email') . ').')
                : $this->warn('   ADMIN_EMAIL is empty: php artisan db:seed --class=AdminSeeder cannot create the admin.');
        }
        config('ashan.google.api_key') && config('ashan.google.place_id')
            ? $this->good('Google reviews import is configured.')
            : $this->warn('   Google reviews import is not configured (optional): add GOOGLE_PLACES_API_KEY and GOOGLE_PLACE_ID to .env.');
        config('ashan.brevo.api_key')
            ? $this->good('BREVO_API_KEY is set.')
            : $this->bad('BREVO_API_KEY is empty, so no email can be sent.');
        config('ashan.brevo.sender_email')
            ? $this->good('BREVO_SENDER_EMAIL is set (' . config('ashan.brevo.sender_email') . ').')
            : $this->bad('BREVO_SENDER_EMAIL is empty. Use the sender address you verified in Brevo.');
        config('ashan.mail.admin_alert_email')
            ? $this->good('ADMIN_ALERT_EMAIL is set (' . config('ashan.mail.admin_alert_email') . ').')
            : $this->warn('   ADMIN_ALERT_EMAIL is empty: admin alerts will go to the Brevo sender address. Add ADMIN_ALERT_EMAIL=<photographer email> to change it.');
        config('ashan.mail.enabled')
            ? $this->good('Automatic emails are ON.')
            : $this->warn('   Automatic emails are switched OFF (ASHAN_EMAILS_ENABLED=false).');

        // 3. MongoDB Atlas
        $this->section('3. MongoDB Atlas');
        $db = config('ashan.mongo.database');
        if (! config('ashan.mongo.dsn')) {
            $this->bad('No Atlas address found. Add DB_URI=<your mongodb+srv address> to .env (DB_DSN also works).');
        } else {
            try {
                DB::connection('ashan_mongo')->getMongoDB()->command(['ping' => 1])->toArray();
                $this->good("Connected to Atlas, database \"$db\".");
                $this->line('   bookings: ' . BookingRecord::count()
                    . ' | inquiries: ' . InquiryRecord::count()
                    . ' | portfolios: ' . PortfolioItem::count()
                    . ' | testimonials: ' . Testimonial::count()
                    . ' | chatbot answers: ' . \App\Models\ChatbotAnswer::count());
                if (\App\Models\ChatbotAnswer::count() === 0) {
                    $this->warn('   No chatbot answers yet. Run: php artisan chatbot:seed');
                }
            } catch (\Throwable $e) {
                $this->bad('Could not connect to Atlas. In Atlas > Network Access make sure your current IP address is allowed. Detail: '
                    . mb_substr($e->getMessage(), 0, 200));
            }
        }

        // 4. Do the teammates' models save to Atlas?
        $this->section("4. Teammates' booking and inquiry code");
        foreach (['Booking' => \App\Models\Booking::class, 'Inquiry' => \App\Models\Inquiry::class] as $label => $class) {
            if (! class_exists($class)) {
                $this->warn("   $label model not found in this project (the teammates' code is not merged yet).");
                continue;
            }

            // The model must be a MongoDB model. A plain Eloquent model cannot run on the "mongodb"
            // connection (error: "Call to a member function prepare() on null").
            if (! is_subclass_of($class, \MongoDB\Laravel\Eloquent\Model::class)) {
                $this->bad("$label is a plain SQL model, so it can NOT save to MongoDB (inserting gives \"Call to a member function prepare() on null\"). "
                    . 'Ask its owner to change the line "use Illuminate\\Database\\Eloquent\\Model as BaseModel;" in app/Models/' . $label . '.php to:',
                    'use MongoDB\\Laravel\\Eloquent\\Model as BaseModel;');

                continue;
            }

            $connection = (new $class)->getConnectionName();
            if ($connection === 'mongodb') {
                $this->good("$label saves to MongoDB.");
            } else {
                $this->bad("$label saves to \"$connection\", NOT to Atlas. The dashboard and emails will see nothing. "
                    . 'Fix in .env: DB_CONNECTION=mongodb  (and SESSION_DRIVER=file, CACHE_STORE=file, QUEUE_CONNECTION=sync), then php artisan config:clear');
            }
        }

        $theirs = config('database.connections.mongodb');
        if (is_array($theirs)) {
            if (empty($theirs['dsn']) && empty($theirs['host'])) {
                $this->warn('   The teammates\' "mongodb" connection has no address. Add DB_DSN=<same value as DB_URI> to .env.');
            } elseif (($theirs['database'] ?? $db) !== $db) {
                $this->warn("   Different database names: Hemal's code uses \"$db\" but the teammates' connection uses \""
                    . ($theirs['database'] ?? '') . '". Make MONGODB_DATABASE and DB_DATABASE the same.');
            }
        }

        return $this->finish();
    }

    private function finish(): int
    {
        $this->newLine();
        if ($this->problems === 0) {
            $this->info('All checks passed.');

            return self::SUCCESS;
        }

        $this->error($this->problems . ' problem(s) found. Fix them in the order shown above.');

        return self::FAILURE;
    }

    private function section(string $title): void
    {
        $this->newLine();
        $this->line("<options=bold>$title</>");
    }

    private function good(string $message): void
    {
        $this->line("  <info>OK</info>  $message");
    }

    private function bad(string $message, ?string $code = null): void
    {
        $this->problems++;
        $this->line("  <error> PROBLEM </error> $message");
        if ($code) {
            $this->line("          $code");
        }
    }
}
