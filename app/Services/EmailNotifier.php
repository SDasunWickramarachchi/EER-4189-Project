<?php

namespace App\Services;

/**
 * Decides WHICH email to send and to WHOM. The wording is in MailTemplates and
 * the sending is done by BrevoMailer.
 *
 * It is called by AshanIntegrationServiceProvider when a teammate's code saves a
 * booking or an inquiry. A failed email is logged and never stops anything else.
 *
 *   inquiry saved   -> acknowledgement to the customer (FR-44) + alert to the admin (FR-33)
 *   booking saved   -> acknowledgement to the customer (FR-31) + alert to the admin (FR-33)
 *   booking changed -> status email to the customer (FR-32): confirmed, approved (retainer
 *                      needed), rejected, cancelled, rescheduled
 */
final class EmailNotifier
{
    /** Booking statuses that send a status email, and the email kind used. */
    public const STATUS_EMAILS = [
        'confirmed'         => 'confirmed',
        'awaiting_retainer' => 'awaiting_retainer',
        'rejected'          => 'rejected',
        'cancelled'         => 'cancelled',
        'rescheduled'       => 'rescheduled',
    ];

    /** Fields that, when changed on an already-approved booking, mean "rescheduled". */
    private const SCHEDULE_FIELDS = ['session_date', 'start_time', 'end_time'];

    /** @var callable */
    private $logger;

    /**
     * @param array{studio_name?:string, admin_alert_email?:string, base_url?:string} $settings
     * @param callable|null $logger function (string $message, array $context): void
     */
    public function __construct(private BrevoMailer $mailer, private array $settings = [], ?callable $logger = null)
    {
        $this->logger = $logger ?? static function (string $message, array $context = []): void {
        };
    }

    // ------------------------------------------------------------------ events

    /** A customer sent an inquiry. @return array[] one entry per email tried */
    public function inquirySubmitted(array $inquiry): array
    {
        $studio  = $this->studio();
        $results = [];

        $customer = $this->customerEmail($inquiry);
        if ($customer !== null) {
            $mail = MailTemplates::inquiryAcknowledgement($inquiry, $studio);
            $results[] = $this->deliver('inquiry_ack', $customer, (string) ($inquiry['client_name'] ?? ''), $mail);
        } else {
            $this->log('Inquiry has no valid customer email: acknowledgement skipped.');
        }

        $mail = MailTemplates::adminInquiryAlert($inquiry, $studio, $this->adminLink('/admin/inquiries'));
        $results[] = $this->alertAdmin('inquiry_alert', $mail, $inquiry);

        return $results;
    }

    /** A customer sent a booking request. @return array[] */
    public function bookingSubmitted(array $booking): array
    {
        $studio  = $this->studio();
        $results = [];

        $customer = $this->customerEmail($booking);
        if ($customer !== null) {
            $mail = MailTemplates::bookingAcknowledgement($booking, $studio);
            $results[] = $this->deliver('booking_ack', $customer, (string) ($booking['client_name'] ?? ''), $mail);
        } else {
            $this->log('Booking has no valid customer email: acknowledgement skipped.');
        }

        $mail = MailTemplates::adminBookingAlert($booking, $studio, $this->adminLink('/admin/booking'));
        $results[] = $this->alertAdmin('booking_alert', $mail, $booking);

        return $results;
    }

    /**
     * A saved booking was updated.
     *
     * @param array $booking  the booking as it is now
     * @param array $original the booking before the update
     * @param array $changes  only the fields that changed (new values)
     * @return array[]
     */
    public function bookingChanged(array $booking, array $original, array $changes): array
    {
        $kind = $this->statusEmailKind($booking, $original, $changes);
        if ($kind === null) {
            return [];
        }

        $customer = $this->customerEmail($booking);
        if ($customer === null) {
            $this->log('Booking has no valid customer email: status email skipped.');

            return [];
        }

        $mail = MailTemplates::bookingStatus($kind, $booking, $this->studio());

        return [$this->deliver('booking_' . $kind, $customer, (string) ($booking['client_name'] ?? ''), $mail)];
    }

    /** Which status email (if any) this update calls for. Null = send nothing. */
    public function statusEmailKind(array $booking, array $original, array $changes): ?string
    {
        $now = strtolower(trim((string) ($booking['status'] ?? '')));

        if (array_key_exists('status', $changes)) {
            $before = strtolower(trim((string) ($original['status'] ?? '')));

            return $before === $now ? null : (self::STATUS_EMAILS[$now] ?? null);
        }

        // Status unchanged, but the date or time of an approved booking was changed.
        if (in_array($now, ['confirmed', 'awaiting_retainer', 'rescheduled'], true)) {
            foreach (self::SCHEDULE_FIELDS as $field) {
                if (array_key_exists($field, $changes)
                    && trim((string) $changes[$field]) !== trim((string) ($original[$field] ?? ''))) {
                    return 'rescheduled';
                }
            }
        }

        return null;
    }

    // ----------------------------------------------------------------- helpers

    private function studio(): string
    {
        $name = trim((string) ($this->settings['studio_name'] ?? ''));

        return $name !== '' ? $name : 'Ashan Rumaiz Photography';
    }

    private function adminLink(string $path): string
    {
        $base = rtrim((string) ($this->settings['base_url'] ?? ''), '/');

        return $base === '' ? '' : $base . $path;
    }

    private function customerEmail(array $record): ?string
    {
        $email = trim((string) ($record['client_email'] ?? ''));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function alertAdmin(string $kind, array $mail, array $record): array
    {
        $admin = trim((string) ($this->settings['admin_alert_email'] ?? ''));

        if (! filter_var($admin, FILTER_VALIDATE_EMAIL)) {
            $this->log('No ADMIN_ALERT_EMAIL (or Brevo sender) is set: admin alert skipped.');

            return ['kind' => $kind, 'to' => $admin, 'ok' => false, 'error' => 'no admin email'];
        }

        return $this->deliver($kind, $admin, $this->studio(), $mail, $this->customerEmail($record), (string) ($record['client_name'] ?? ''));
    }

    /** Send one email. Never throws. */
    private function deliver(string $kind, string $to, string $toName, array $mail, ?string $replyTo = null, ?string $replyToName = null): array
    {
        try {
            $messageId = $this->mailer->send($to, $toName, $mail['subject'], $mail['html'], $replyTo, $replyToName);

            return ['kind' => $kind, 'to' => $to, 'ok' => true, 'message_id' => $messageId];
        } catch (\Throwable $e) {
            $this->log("Email '$kind' to $to failed: " . $e->getMessage());

            return ['kind' => $kind, 'to' => $to, 'ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function log(string $message): void
    {
        ($this->logger)($message, []);
    }
}
