<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower((string) config('services.firebase.admin_email'));

        if ($email === '') {
            $this->command?->warn('ADMIN_EMAIL is not set in .env');
            return;
        }

        Admin::updateOrCreate(['email' => $email], ['name' => 'Admin']);
        $this->command?->info("Admin created: {$email}");
    }
}