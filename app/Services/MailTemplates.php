<?php

namespace App\Services;

use DateTimeImmutable;

/**
 * The wording and layout of every automatic email. Plain PHP, no database.
 * Every method returns ['subject' => string, 'html' => string].
 *
 * All text that comes from a visitor (names, messages ...) is escaped with e(),
 * so a visitor can never put HTML or scripts into an email.
 *
 * The record arrays use the teammates' field names:
 *   booking : client_name, client_email, client_phone, session_date, start_time, end_time,
 *             session_type, location, status, notes, reference_number
 *   inquiry : client_name, client_email, client_phone, inquiry_type, message, location,
 *             session_date, priority, reference_number
 */
final class MailTemplates
{
    private const NAVY = '#04202e';
    private const PLUM = '#652c3c';
    private const LINE = '#dfe5ec';

    /** HTML-escape text. */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** One line, no control characters (safe for a subject line). */
    private static function oneLine(string $text): string
    {
        return trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '');
    }

    /** "2026-12-04" -> "Friday, 4 December 2026". Anything else is shown as saved. */
    public static function prettyDate(mixed $value): string
    {
        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            try {
                return (new DateTimeImmutable(substr($value, 0, 10)))->format('l, j F Y');
            } catch (\Exception) {
                // fall through
            }
        }

        return $value;
    }

    /** "09:00" -> "9:00 AM". Anything else is shown as saved. */
    public static function prettyTime(mixed $value): string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', $value, $m) && (int) $m[1] < 24) {
            return (new DateTimeImmutable(sprintf('%02d:%02d', $m[1], $m[2])))->format('g:i A');
        }

        return $value;
    }

    private static function timeRange(array $b): string
    {
        $start = self::prettyTime($b['start_time'] ?? '');
        $end   = self::prettyTime($b['end_time'] ?? '');

        return $start !== '' && $end !== '' ? "$start - $end" : $start;
    }

    // ------------------------------------------------------------------ layout

    /** @param array<string,string> $rows label => value (values are escaped here) */
    private static function detailsTable(array $rows): string
    {
        $html = '';
        foreach ($rows as $label => $value) {
            if (trim((string) $value) === '') {
                continue;
            }
            $html .= '<tr><td style="padding:6px 12px 6px 0;color:#6b7a88;font-size:14px;vertical-align:top;white-space:nowrap">'
                . self::e($label) . '</td><td style="padding:6px 0;font-size:14px;color:#1b2a35">'
                . nl2br(self::e($value)) . '</td></tr>';
        }

        return $html === '' ? '' : '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:16px 0;border-top:1px solid '
            . self::LINE . ';border-bottom:1px solid ' . self::LINE . ';width:100%">' . $html . '</table>';
    }

    private static function layout(string $studio, string $heading, string $bodyHtml): string
    {
        return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#f5f7fa">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f7fa;padding:24px 12px"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid ' . self::LINE . ';border-radius:10px;overflow:hidden">'
            . '<tr><td style="background:' . self::NAVY . ';padding:18px 24px;color:#ffffff;font-family:Georgia,serif;font-size:18px">' . self::e($studio) . '</td></tr>'
            . '<tr><td style="padding:24px;font-family:Arial,Helvetica,sans-serif;color:#1b2a35;line-height:1.55">'
            . '<h1 style="margin:0 0 12px;font-family:Georgia,serif;font-size:22px;font-weight:normal;color:' . self::PLUM . '">' . self::e($heading) . '</h1>'
            . $bodyHtml
            . '</td></tr>'
            . '<tr><td style="padding:14px 24px;background:#fafbfc;border-top:1px solid ' . self::LINE . ';font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6b7a88">'
            . 'This message was sent automatically by ' . self::e($studio) . '. Please reply to this email if you have any questions.'
            . '</td></tr></table></td></tr></table></body></html>';
    }

    private static function p(string $text): string
    {
        return '<p style="margin:0 0 12px;font-size:15px">' . $text . '</p>';
    }

    private static function firstName(array $r): string
    {
        $name = trim((string) ($r['client_name'] ?? ''));

        return $name === '' ? 'there' : explode(' ', $name)[0];
    }

    private static function bookingRows(array $b): array
    {
        return [
            'Reference' => (string) ($b['reference_number'] ?? ''),
            'Session'   => (string) ($b['session_type'] ?? ''),
            'Date'      => self::prettyDate($b['session_date'] ?? ''),
            'Time'      => self::timeRange($b),
            'Location'  => (string) ($b['location'] ?? ''),
        ];
    }

    private static function subjectRef(array $r, string $prefix): string
    {
        $ref = self::oneLine((string) ($r['reference_number'] ?? ''));

        return $ref !== '' ? "$prefix ($ref)" : $prefix;
    }

    // ------------------------------------------------- emails to the customer

    public static function inquiryAcknowledgement(array $inq, string $studio): array
    {
        $body = self::p('Hi ' . self::e(self::firstName($inq)) . ',')
            . self::p('Thank you for contacting ' . self::e($studio) . '. We have received your inquiry and will get back to you as soon as possible.')
            . self::detailsTable([
                'Reference' => (string) ($inq['reference_number'] ?? ''),
                'Topic'     => (string) ($inq['inquiry_type'] ?? ''),
                'Location'  => (string) ($inq['location'] ?? ''),
                'Date'      => self::prettyDate($inq['session_date'] ?? ''),
                'Your message' => (string) ($inq['message'] ?? ''),
            ])
            . self::p('If anything is urgent, simply reply to this email.');

        return [
            'subject' => self::subjectRef($inq, 'We received your inquiry'),
            'html'    => self::layout($studio, 'We received your inquiry', $body),
        ];
    }

    public static function bookingAcknowledgement(array $b, string $studio): array
    {
        $body = self::p('Hi ' . self::e(self::firstName($b)) . ',')
            . self::p('Thank you for your booking request with ' . self::e($studio) . '. '
                . '<strong>This is not a confirmation yet.</strong> Your request is now <strong>pending</strong> while we check availability. '
                . 'We will email you as soon as it is confirmed.')
            . self::detailsTable(self::bookingRows($b))
            . self::p('Need to change something? Just reply to this email.');

        return [
            'subject' => self::subjectRef($b, 'We received your booking request'),
            'html'    => self::layout($studio, 'We received your booking request', $body),
        ];
    }

    /**
     * @param string $kind confirmed | awaiting_retainer | rejected | cancelled | rescheduled
     */
    public static function bookingStatus(string $kind, array $b, string $studio): array
    {
        $hi = self::p('Hi ' . self::e(self::firstName($b)) . ',');
        $details = self::detailsTable(self::bookingRows($b));
        $closing = self::p('If you have any questions, simply reply to this email.');

        switch ($kind) {
            case 'confirmed':
                $heading = 'Your booking is confirmed';
                $text = self::p('Good news! Your session with ' . self::e($studio) . ' is <strong>confirmed</strong>. We look forward to seeing you.');
                break;
            case 'awaiting_retainer':
                $heading = 'Your booking request is approved';
                $text = self::p('Good news! We can take your session. To secure the date, a <strong>retainer (deposit)</strong> is required. '
                    . 'We will contact you with the details.');
                break;
            case 'rejected':
                $heading = 'About your booking request';
                $text = self::p('Thank you for your interest in ' . self::e($studio) . '. Unfortunately we are unable to take this booking. '
                    . 'You are welcome to reply with another date and we will do our best to help.');
                break;
            case 'cancelled':
                $heading = 'Your booking has been cancelled';
                $text = self::p('Your booking with ' . self::e($studio) . ' has been <strong>cancelled</strong>. '
                    . 'If this is a surprise, or you would like to book another date, please reply to this email.');
                break;
            case 'rescheduled':
                $heading = 'Your booking has been rescheduled';
                $text = self::p('Your session with ' . self::e($studio) . ' has been <strong>rescheduled</strong>. The new details are below.');
                break;
            default:
                throw new \InvalidArgumentException("Unknown booking email kind: $kind");
        }

        return [
            'subject' => self::subjectRef($b, $heading),
            'html'    => self::layout($studio, $heading, $hi . $text . $details . $closing),
        ];
    }

    // ----------------------------------------------------- emails to the admin

    public static function adminInquiryAlert(array $inq, string $studio, string $adminUrl): array
    {
        $urgent = strtolower((string) ($inq['priority'] ?? '')) === 'urgent';

        $body = self::p('A new inquiry arrived on the website.')
            . self::detailsTable([
                'Reference' => (string) ($inq['reference_number'] ?? ''),
                'Name'      => (string) ($inq['client_name'] ?? ''),
                'Email'     => (string) ($inq['client_email'] ?? ''),
                'Phone'     => (string) ($inq['client_phone'] ?? ''),
                'Topic'     => (string) ($inq['inquiry_type'] ?? ''),
                'Location'  => (string) ($inq['location'] ?? ''),
                'Date'      => self::prettyDate($inq['session_date'] ?? ''),
                'Priority'  => $urgent ? 'URGENT' : '',
                'Message'   => (string) ($inq['message'] ?? ''),
            ])
            . self::p('Press <em>Reply</em> to answer the customer directly.')
            . self::button($adminUrl, 'Open inquiries');

        return [
            'subject' => ($urgent ? 'URGENT: ' : '') . self::subjectRef($inq, 'New website inquiry'),
            'html'    => self::layout($studio, 'New website inquiry', $body),
        ];
    }

    public static function adminBookingAlert(array $b, string $studio, string $adminUrl): array
    {
        $rows = self::bookingRows($b) + [
            'Name'  => (string) ($b['client_name'] ?? ''),
            'Email' => (string) ($b['client_email'] ?? ''),
            'Phone' => (string) ($b['client_phone'] ?? ''),
            'Notes' => (string) ($b['notes'] ?? ''),
        ];

        $body = self::p('A new booking request is waiting for your decision (status: pending).')
            . self::detailsTable($rows)
            . self::p('Press <em>Reply</em> to write to the customer directly.')
            . self::button($adminUrl, 'Open bookings');

        return [
            'subject' => self::subjectRef($b, 'New booking request'),
            'html'    => self::layout($studio, 'New booking request', $body),
        ];
    }

    private static function button(string $url, string $label): string
    {
        // Only http(s) links are allowed in the button.
        if (! preg_match('#^https?://#i', $url)) {
            return '';
        }

        return '<p style="margin:16px 0 0"><a href="' . self::e($url) . '" style="display:inline-block;background:' . self::NAVY
            . ';color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;font-size:14px">' . self::e($label) . '</a></p>';
    }
}
