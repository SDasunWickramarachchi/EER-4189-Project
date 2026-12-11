<?php

/**
 * Settings for the MongoDB + Integrations part of the project (Hemal's code).
 * Everything here is read from .env, so this file never contains secrets.
 *
 * This is a NEW file on purpose: it avoids editing config/services.php and
 * config/database.php, which are shared with the rest of the team.
 */
return [

    // Temporary admin protection (until the real admin login + Firebase two-step is ready).
    'admin' => [
        'api_key' => env('ADMIN_API_KEY'),
    ],

    // Brevo email service (used by App\Services\BrevoMailer).
    'brevo' => [
        'api_key'      => env('BREVO_API_KEY'),
        'sender_email' => env('BREVO_SENDER_EMAIL'),
        'sender_name'  => env('BREVO_SENDER_NAME', 'Ashan Rumaiz Photography'),
    ],

    // Automatic emails (inquiry / booking acknowledgements, admin alerts, status updates).
    'mail' => [
        // Set ASHAN_EMAILS_ENABLED=false in .env to switch every automatic email off.
        'enabled' => filter_var(env('ASHAN_EMAILS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

        // Where the "new inquiry / new booking" alert goes (the photographer).
        // If empty, the Brevo sender address is used.
        'admin_alert_email' => env('ADMIN_ALERT_EMAIL'),

        'studio_name' => env('BREVO_SENDER_NAME', 'Ashan Rumaiz Photography'),
    ],

    // Google reviews import (Places API "New"). Both values come from .env.
    'google' => [
        'api_key'  => env('GOOGLE_PLACES_API_KEY'),
        'place_id' => env('GOOGLE_PLACE_ID'),
    ],

    // MongoDB Atlas connection used by this code (named "ashan_mongo").
    // Accepts the Atlas address from DB_URI (our earlier .env) or DB_DSN (the team's config).
    'mongo' => [
        'dsn'      => env('DB_URI') ?: env('DB_DSN'),
        'database' => env('MONGODB_DATABASE') ?: 'ashan_photography',
    ],
];
