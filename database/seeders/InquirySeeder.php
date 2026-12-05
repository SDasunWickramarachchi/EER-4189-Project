<?php

namespace Database\Seeders;

use App\Models\Inquiry;
use Illuminate\Database\Seeder;

class InquirySeeder extends Seeder
{
    public function run(): void
    {
        // Do not add duplicates if you run this twice.
        if (Inquiry::count() > 0) {
            $this->command?->warn('Inquiries already exist - nothing added.');
            return;
        }

        // name, email, type, location, status, priority, hours ago, session in N days
        $rows = [
            ['Nimali Perera',   'nimali@example.com',   'Wedding',   'Colombo',  'new',       'urgent', 80,  45],
            ['Kasun Silva',     'kasun@example.com',    'Maternity', 'Kandy',    'new',       'normal', 30,  20],
            ['Amaya Fernando',  'amaya@example.com',    'Newborn',   'Galle',    'new',       'normal', 5,   30],
            ['Ruwan Jayasuriya','ruwan@example.com',    'Event',     'Negombo',  'new',       'normal', 2,   60],
            ['Dilini Weerasinghe','dilini@example.com', 'Wedding',   'Kalutara', 'in_review', 'urgent', 50,  90],
            ['Tharindu Bandara','tharindu@example.com', 'Event',     'Colombo',  'in_review', 'normal', 28,  15],
            ['Sachini Gunawardena','sachini@example.com','Maternity','Matara',   'replied',   'normal', 120, 25],
            ['Isuru Madushan',  'isuru@example.com',    'Newborn',   'Kandy',    'replied',   'normal', 200, 40],
            ['Chamari Rathnayake','chamari@example.com','Wedding',   'Colombo',  'converted', 'normal', 400, 75],
            ['Pasan Wickramasinghe','pasan@example.com','Event',     'Galle',    'converted', 'urgent', 300, 35],
            ['Hiruni Senanayake','hiruni@example.com',  'Maternity', 'Negombo',  'archived',  'normal', 600, 10],
            ['Lakmal Herath',   'lakmal@example.com',   'Wedding',   'Kandy',    'archived',  'normal', 700, 5],
            ['Piumi Dissanayake','piumi@example.com',   'Newborn',   'Colombo',  'new',       'normal', 100, 50],
        ];

        foreach ($rows as [$name, $email, $type, $location, $status, $priority, $hoursAgo, $sessionIn]) {
            $inq = new Inquiry([
                'client_name'  => $name,
                'client_email' => $email,
                'client_phone' => '+94 77 ' . random_int(100, 999) . ' ' . random_int(1000, 9999),
                'inquiry_type' => $type,
                'message'      => "Hi, I would like to know about your {$type} packages and availability. Could you please send me the details?",
                'location'     => $location,
                'session_date' => now()->addDays($sessionIn)->toDateString(),
                'priority'     => $priority,
                'status'       => 'new',
            ]);

            $inq->addHistory('status', 'Inquiry received.');

            if ($status !== 'new') {
                $inq->status = $status;
                $inq->addHistory('status', "Status changed from new to {$status}.");
            }
            if (in_array($status, ['replied', 'converted'], true)) {
                $inq->replied_at = now()->subHours(max($hoursAgo - 6, 1));
            }
            if ($priority === 'urgent') {
                $inq->addHistory('note', 'Client needs a quick reply.');
            }

            $inq->created_at = now()->subHours($hoursAgo);
            $inq->updated_at = now()->subHours($hoursAgo);
            $inq->save();
        }
    }
}