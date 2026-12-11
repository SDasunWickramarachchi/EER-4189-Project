<?php

namespace App\Console\Commands;

use App\Services\BrevoMailer;
use App\Services\MailTemplates as T;
use Illuminate\Console\Command;

/**
 * php artisan ashan:test-emails you@example.com
 *
 * Sends ONE sample of every automatic email to the address you give, using the real
 * wording and the real Brevo connection. Nothing is saved and no customer is emailed.
 * Use it to check the emails look right before the booking and inquiry forms are connected.
 */
class AshanTestEmails extends Command
{
    protected $signature = 'ashan:test-emails {email : the address that receives all the sample emails}';

    protected $description = 'Send a sample of every automatic email to one address (for checking)';

    public function handle(BrevoMailer $mailer): int
    {
        $to = trim((string) $this->argument('email'));
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please give a valid email address, for example: php artisan ashan:test-emails you@gmail.com');

            return self::FAILURE;
        }

        $studio = (string) config('ashan.mail.studio_name');
        $base   = rtrim((string) config('app.url'), '/');

        $booking = [
            'client_name' => 'Nimali Perera', 'client_email' => $to, 'client_phone' => '+94 77 123 4567',
            'session_date' => now('Asia/Colombo')->addDays(14)->toDateString(), 'start_time' => '09:00', 'end_time' => '17:00',
            'session_type' => 'Wedding Photography', 'location' => 'Colombo', 'notes' => 'Outdoor shots please.',
            'reference_number' => 'ARP-SAMPLE-0001', 'status' => 'pending',
        ];
        $inquiry = [
            'client_name' => 'Amaya Wickramasinghe', 'client_email' => $to, 'client_phone' => '+94 71 765 4321',
            'inquiry_type' => 'Wedding Photography', 'location' => 'Galle', 'priority' => 'urgent',
            'session_date' => now('Asia/Colombo')->addDays(60)->toDateString(),
            'message' => "Hi, we are planning a wedding in a couple of months.\nAre you available, and what would the full-day package cost?",
            'reference_number' => 'INQ-SAMPLE-0001',
        ];

        $emails = [
            'To the customer: inquiry received (FR-44)'       => T::inquiryAcknowledgement($inquiry, $studio),
            'To the admin: new inquiry (FR-33)'               => T::adminInquiryAlert($inquiry, $studio, $base . '/admin/inquiries'),
            'To the customer: booking request received (FR-31)' => T::bookingAcknowledgement($booking, $studio),
            'To the admin: new booking request (FR-33)'       => T::adminBookingAlert($booking, $studio, $base . '/admin/booking'),
            'To the customer: booking confirmed (FR-32)'      => T::bookingStatus('confirmed', $booking, $studio),
            'To the customer: approved, retainer needed (FR-32)' => T::bookingStatus('awaiting_retainer', $booking, $studio),
            'To the customer: booking rejected (FR-32)'       => T::bookingStatus('rejected', $booking, $studio),
            'To the customer: booking cancelled (FR-32)'      => T::bookingStatus('cancelled', $booking, $studio),
            'To the customer: booking rescheduled (FR-32)'    => T::bookingStatus('rescheduled', $booking, $studio),
        ];

        $this->info("Sending " . count($emails) . " sample emails to $to ...");
        $failed = 0;

        foreach ($emails as $label => $mail) {
            try {
                $mailer->send($to, 'Test', '[TEST] ' . $mail['subject'], $mail['html']);
                $this->line("  <info>sent</info>    $label");
            } catch (\Throwable $e) {
                $failed++;
                $this->line("  <error> failed </error> $label");
                $this->line('           ' . $e->getMessage());
                if ($failed >= 2) {
                    $this->error('Stopping after 2 failures. Fix the problem above first (run: php artisan brevo:test ' . $to . ').');

                    return self::FAILURE;
                }
            }
        }

        $failed === 0
            ? $this->info('Done. Check the inbox (and the spam folder) of ' . $to . '.')
            : $this->warn("$failed email(s) failed. See above.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
