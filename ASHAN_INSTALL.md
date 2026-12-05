# Hemal's part: install notes (works on your own laptop copy)

All files in this zip are NEW or belong to Hemal. No teammate file is overwritten.

## 1. Copy the files
Unzip into the project root (the folder that contains `artisan`). Choose "Replace" if asked.

## 2. Switch it on (the ONE line in a shared file)
Open `bootstrap/providers.php` and add the second line inside the list:

    return [
        App\Providers\AppServiceProvider::class,
        App\Providers\AshanIntegrationServiceProvider::class,
    ];

## 3. Add these lines to `.env`
    ADMIN_API_KEY=<long secret, used to open the admin pages while testing>
    BREVO_API_KEY=<your Brevo key>
    BREVO_SENDER_EMAIL=<sender verified in Brevo>
    BREVO_SENDER_NAME="Ashan Rumaiz Photography"
    ADMIN_ALERT_EMAIL=<where "new inquiry / new booking" alerts go>
    DB_URI="<Atlas address>"            # DB_DSN with the same value also works
    MONGODB_DATABASE=<database name>

When the teammates' Booking and Inquiry code is added later, also set:

    DB_CONNECTION=mongodb
    SESSION_DRIVER=file
    CACHE_STORE=file
    QUEUE_CONNECTION=sync

Then run:  php artisan config:clear

## 4. Check everything
    php artisan ashan:check

## 5. Try it
    php artisan db:seed --class=DashboardDemoSeeder     (demo bookings + inquiries)
    php artisan serve
    open http://127.0.0.1:8000/admin/portfolio          (paste ADMIN_API_KEY in the box)
    open http://127.0.0.1:8000/admin/reviews
    GET  http://127.0.0.1:8000/api/admin/dashboard-summary      (Thunder Client, header X-Admin-Key)
    php artisan ashan:test-emails your@email.com        (sends a sample of all 9 emails)

## 6. Newer parts (chatbot, Google reviews, audit)
Optional `.env` lines for the Google reviews import (Reviews screen > "Import from Google"):

    GOOGLE_PLACES_API_KEY=<key with "Places API (New)" enabled>
    GOOGLE_PLACE_ID=<your Business Profile place id, starts with ChIJ>

Commands:

    php artisan chatbot:seed             starter FAQ answers + one guided flow (only fills empty collections)
    php artisan reviews:import-google    same as the button; imported reviews arrive as PENDING
    php artisan ashan:audit              image sizes, API size/speed, suggested indexes (changes nothing)
    php artisan ashan:audit --indexes    also creates the MongoDB indexes

Chatbot routes (Walisignhe's widget and Chatbot Settings page use these):

    GET  /api/chatbot/config                    public: bot name, greeting, ACTIVE answers + flows only
    GET  /api/chatbot/availability?date=...     public: free sessions for a date (reads the bookings collection)
    POST /api/chatbot/log                       public: saves one chat turn (throttled)
    /api/admin/chatbot/{settings,stats,conversations,answers,flows}   admin (login or X-Admin-Key)

Google reviews: Google returns at most 5 reviews per place, so the import tops up the list; it is not a full
history. Check Google's Places API terms before keeping imported reviews long term.

## How the admin pages pick their layout
If the project has `resources/views/layouts/admin.blade.php` (Walisignhe) the pages use it
and her login. If not, a small built-in layout with an admin-key box is used.

## Not used any more
`routes/api.php` from the earlier version: the routes now live in `routes/ashan-api.php`.
Leave the old file where it is.
