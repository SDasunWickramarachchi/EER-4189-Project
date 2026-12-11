<?php

namespace App\Console\Commands;

use App\Services\BrevoMailer;
use Illuminate\Console\Command;
use RuntimeException;

class BrevoTest extends Command
{
    protected $signature = 'brevo:test {email : The address that will receive the test email}';

    protected $description = 'Send a test email through Brevo to check that the API key and sender work';

    public function handle(BrevoMailer $brevo): int
    {
        $to = (string) $this->argument('email');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error("\"{$to}\" is not a valid email address.");
            return self::FAILURE;
        }

        $this->info("Sending a test email to {$to} ...");

        try {
            $messageId = $brevo->send(
                $to,
                'Test Recipient',
                'Brevo test email - Ashan Rumaiz Photography',
                '<html><body style="font-family: Arial, sans-serif;">'
                . '<h2>It works!</h2>'
                . '<p>This is a test email from the Ashan Rumaiz Photography website, sent through Brevo.</p>'
                . '<p style="color:#777;font-size:12px;">Sent: ' . now()->toDayDateTimeString() . '</p>'
                . '</body></html>'
            );
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Success! Brevo accepted the email. Message ID: {$messageId}");
        $this->line("Now check the inbox (and the Spam folder) of {$to}.");

        return self::SUCCESS;
    }
}
