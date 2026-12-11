<?php

namespace Database\Seeders;

use App\Models\Ashan\BookingRecord;
use App\Models\Ashan\InquiryRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample bookings and inquiries so the admin dashboard has something to show.
 * They are saved in the SAME shape as the teammates' booking and inquiry code
 * (client_name, session_date, start_time, session_type, status ...).
 *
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
        // Remove demo rows from the FIRST version of this seeder (old field names), if any.
        BookingRecord::where('customer_email', 'like', '%@demo.example')->delete();
        DB::connection('ashan_mongo')->table('enquiries')->where('email', 'like', '%@demo.example')->delete();

        $day = fn (int $offset) => now('Asia/Colombo')->addDays($offset)->toDateString();

        // [name, session type, days from today, start, end, status, location]
        $bookings = [
            ['Nimali Perera',        'Wedding Photography',   3, '09:00', '17:00', 'confirmed',         'Colombo'],
            ['Kasun Fernando',       'Newborn Photography',   8, '10:30', '12:30', 'confirmed',         'Home studio'],
            ['Dilani Silva',         'Maternity Photography', 15, '16:00', '18:00', 'confirmed',        'Galle Face'],
            ['Ruwan Jayasinghe',     'Event Coverage',        21, '18:00', '22:00', 'pending',          'Kandy'],
            ['Sanduni Rathnayake',   'Family Portraits',      28, '11:00', '13:00', 'pending',          'Negombo'],
            ['Tharindu Weerasinghe', 'Wedding Photography',   -10, '08:00', '18:00', 'completed',       'Colombo'],
            ['Ishara Gunawardena',   'Engagement Shoot',      12, '15:00', '17:00', 'cancelled',        'Mount Lavinia'],
            ['Mahesh Kumar',         'Birthday Event',        5, '19:00', '22:00', 'rejected',          'Colombo'],
            ['Thilini Ranasinghe',   'Wedding Photography',   45, '09:00', '17:00', 'awaiting_retainer', 'Galle'],
            // Confirmed but already in the past: must NOT appear under upcoming sessions
            ['Past Client Example',  'Wedding Photography',   -2, '09:00', '17:00', 'confirmed',        'Colombo'],
        ];

        foreach ($bookings as $i => [$name, $type, $offset, $start, $end, $status, $location]) {
            BookingRecord::updateOrCreate(
                ['client_email' => 'booking' . ($i + 1) . '@demo.example'],
                [
                    'client_name'  => $name,
                    'client_phone' => '+94 77 000 00' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'session_date' => $day($offset),
                    'start_time'   => $start,
                    'end_time'     => $end,
                    'session_type' => $type,
                    'location'     => $location,
                    'status'       => $status,
                    'notes'        => 'Demo booking for the dashboard.',
                ]
            );
        }

        // [name, type, message, status, priority]
        $inquiries = [
            ['Amaya Wickramasinghe', 'Wedding Photography', 'Hi, we are planning a wedding in March. Are you available, and what would the full-day package cost?', 'new',       'normal'],
            ['Pradeep Senanayake',   'Newborn Photography',  'Could you tell me what is included in the newborn session and how long it takes?',                       'new',       'normal'],
            ['Hiruni Abeysekara',    'Event Coverage',       'We need a photographer for a company event this Saturday evening. Please send your rates today.',        'new',       'urgent'],
            ['Nuwan Bandara',        'Wedding Photography',  'We liked your sample album. Can we meet next week to discuss the details?',                              'in_review', 'normal'],
            ['Lakmal Gamage',        'Album options',        'Do you offer printed albums with the wedding package?',                                                  'replied',   'normal'],
            ['Sachini Mendis',       'Maternity Photography', 'Which weekends in January are free for a maternity shoot?',                                             'converted', 'normal'],
            ['Old Inquiry Example',  'General question',     'Thanks, no longer needed.',                                                                              'archived',  'normal'],
        ];

        foreach ($inquiries as $i => [$name, $type, $message, $status, $priority]) {
            InquiryRecord::updateOrCreate(
                ['client_email' => 'inquiry' . ($i + 1) . '@demo.example'],
                [
                    'client_name'  => $name,
                    'client_phone' => '+94 71 000 00' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'inquiry_type' => $type,
                    'message'      => $message,
                    'status'       => $status,
                    'priority'     => $priority,
                    'history'      => [],
                ]
            );
        }
    }
}
