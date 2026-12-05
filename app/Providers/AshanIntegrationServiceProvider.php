<?php

namespace App\Providers;

use App\Services\EmailNotifier;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Wires Hemal's part of the project into Laravel WITHOUT editing teammates' files.
 *
 *  1. Creates the "ashan_mongo" database connection (MongoDB Atlas).
 *  2. Loads Hemal's routes (content APIs, dashboard API, admin pages).
 *  3. Sends the automatic emails when a teammate's code saves an inquiry or booking.
 *
 * It is switched on by ONE line in bootstrap/providers.php:
 *     App\Providers\AshanIntegrationServiceProvider::class,
 */
class AshanIntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 1. MongoDB connection used by every model written by Hemal.
        config([
            'database.connections.ashan_mongo' => [
                'driver'   => 'mongodb',
                'dsn'      => config('ashan.mongo.dsn'),
                'database' => config('ashan.mongo.database'),
            ],
        ]);

        $this->app->singleton(EmailNotifier::class, function () {
            return new EmailNotifier(
                $this->app->make(\App\Services\BrevoMailer::class),
                [
                    'studio_name'       => (string) config('ashan.mail.studio_name'),
                    'admin_alert_email' => (string) (config('ashan.mail.admin_alert_email') ?: config('ashan.brevo.sender_email')),
                    'base_url'          => rtrim((string) config('app.url'), '/'),
                ],
                function (string $message, array $context = []) {
                    \Illuminate\Support\Facades\Log::warning($message, $context);
                }
            );
        });
    }

    public function boot(): void
    {
        // 2. Routes. "api" gives no sessions / CSRF, which suits JSON APIs;
        //    "web" is used for the pages.
        Route::middleware('api')->prefix('api')->group(base_path('routes/ashan-api.php'));
        Route::middleware('web')->group(base_path('routes/ashan-web.php'));

        // 3. Automatic emails.
        $this->registerEmailHooks();
    }

    /**
     * Listens to the teammates' Booking and Inquiry models. Their controllers
     * do not need to change: when they save a record, Laravel tells us.
     */
    private function registerEmailHooks(): void
    {
        // Only real website requests send email. Seeders, tinker and tests do not.
        if ($this->app->runningInConsole() || ! config('ashan.mail.enabled')) {
            return;
        }

        $send = function (callable $job) {
            // terminating() = after the response is already sent, so the customer
            // never waits for Brevo and a Brevo problem never breaks a booking.
            $this->app->terminating(function () use ($job) {
                try {
                    $job($this->app->make(EmailNotifier::class));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Ashan email hook failed: ' . $e->getMessage());
                }
            });
        };

        if (class_exists(\App\Models\Booking::class)) {
            \App\Models\Booking::created(function ($booking) use ($send) {
                // A booking typed in by the admin is not a customer request: no acknowledgement.
                if (request()->is('api/admin/*')) {
                    return;
                }
                $data = $booking->toArray();
                $send(fn (EmailNotifier $n) => $n->bookingSubmitted($data));
            });

            \App\Models\Booking::updated(function ($booking) use ($send) {
                $changes  = $booking->getChanges();
                $original = $booking->getOriginal();
                $data     = $booking->toArray();
                $send(fn (EmailNotifier $n) => $n->bookingChanged($data, $original, $changes));
            });
        }

        if (class_exists(\App\Models\Inquiry::class)) {
            \App\Models\Inquiry::created(function ($inquiry) use ($send) {
                $data = $inquiry->toArray();
                $send(fn (EmailNotifier $n) => $n->inquirySubmitted($data));
            });
        }
    }
}
