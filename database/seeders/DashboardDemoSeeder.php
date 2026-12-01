<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Enquiry;
use Illuminate\Database\Seeder;

/**
 * Sample bookings and enquiries so the admin dashboard has something to show.
 * Dates are calculated from today, so run it again any time to refresh them.
 * Safe to run many times (it updates the same demo records).
 *
 * Run:      php artisan db:seed --class=DashboardDemoSeeder
 * Remove:   every demo record uses an email ending in @demo.example
 */
class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        $day = fn (int $offset) => now('Asia/Colombo')->addDays($offset)->toDateString();

        // [name, service, package, days from today, time, status, location]
        $bookings = [
            ['Nimali Perera',        'Wedding Photography',     'Basic Wedding Package',   3, '09:00', 'confirmed',   'Colombo'],
            ['Kasun Fernando',       'Newborn Photography',     'Newborn Session',         8, '10:30', 'confirmed',   'Home studio'],
            ['Dilani Silva',         'Maternity Photography',   'Maternity Session',      15, '16:00', 'confirmed',   'Galle Face'],
            ['Ruwan Jayasinghe',     'Event Coverage',          'Event Package',          21, '18:00', 'pending',     'Kandy'],
            ['Sanduni Rathnayake',   'Family Portraits',        'Family Portrait Session', 28, '11:00', 'pending',     'Negombo'],
            ['Tharindu Weerasinghe', 'Wedding Photography',     'Premium Wedding Package', -10, '08:00', 'completed',  'Colombo'],
            ['Ishara Gunawardena',   'Engagement Shoot',        'Engagement Session',     12, '15:00', 'cancelled',   'Mount Lavinia'],
            ['Mahesh Kumar',         'Birthday Event',          'Event Package',           5, '19:00', 'rejected',    'Colombo'],
            ['Chamari Dias',         'Maternity Photography',   'Maternity Session',      40, '10:00', 'rescheduled', 'Colombo'],
            // Confirmed but already in the past: must NOT appear under upcoming sessions
            ['Past Client Example',  'Wedding Photography',     'Basic Wedding Package',  -2, '09:00', 'confirmed',   'Colombo'],
        ];

        foreach ($bookings as $i => [$name, $service, $package, $offset, $time, $status, $location]) {
            Booking::updateOrCreate(
                ['customer_email' => 'booking' . ($i + 1) . '@demo.example'],
                [
                    'customer_name'    => $name,
                    'customer_phone'   => '+94 77 000 00' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'service_name'     => $service,
                    'package_name'     => $package,
                    'booking_date'     => $day($offset),
                    'booking_time'     => $time,
                    'location'         => $location,
                    'special_requests' => 'Demo booking for the dashboard.',
                    'status'           => $status,
                ]
            );
        }

        // [name, subject, message, status]
        $enquiries = [
            ['Amaya Wickramasinghe', 'Wedding Photography Enquiry', 'Hi, we are planning a wedding in March. Are you available, and what would the full-day package cost?', 'new'],
            ['Pradeep Senanayake',   'Newborn session pricing',     'Could you tell me what is included in the newborn session and how long it takes?',                       'new'],
            ['Hiruni Abeysekara',    'Corporate event coverage',    'We need a photographer for a company event on a Saturday evening. Please send your rates.',               'new'],
            ['Lakmal Gamage',        'Album options',               'Do you offer printed albums with the wedding package?',                                                  'replied'],
            ['Sachini Mendis',       'Maternity shoot dates',       'Which weekends in January are free for a maternity shoot?',                                              'replied'],
            ['Old Enquiry Example',  'General question',            'Thanks, no longer needed.',                                                                              'archived'],
        ];

        foreach ($enquiries as $i => [$name, $subject, $message, $status]) {
            Enquiry::updateOrCreate(
                ['email' => 'enquiry' . ($i + 1) . '@demo.example'],
                [
                    'name'    => $name,
                    'phone'   => '+94 71 000 00' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'subject' => $subject,
                    'message' => $message,
                    'status'  => $status,
                ]
            );
        }
    }
}
