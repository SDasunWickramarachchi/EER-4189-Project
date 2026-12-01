<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Plain helper functions for the admin dashboard (no database, no Laravel).
 * The controller reads the records and these functions decide what to show.
 *
 * Status names come from the project requirements (FR-42):
 *   enquiries : new, replied, archived
 *   bookings  : pending, confirmed, rejected, rescheduled, cancelled, completed
 */
final class DashboardData
{
    /** "Today" means today in Sri Lanka, whatever timezone the server uses. */
    public const TIMEZONE = 'Asia/Colombo';

    public const BOOKING_STATUSES = ['pending', 'confirmed', 'rejected', 'rescheduled', 'cancelled', 'completed'];
    public const ENQUIRY_STATUSES = ['new', 'replied', 'archived'];

    /** A booking / enquiry counts as "resolved" once the admin has dealt with it. */
    public const BOOKING_RESOLVED = ['confirmed', 'rejected', 'rescheduled', 'cancelled', 'completed'];
    public const ENQUIRY_RESOLVED = ['replied', 'archived'];

    /** Today's date (Y-m-d) in Sri Lanka. */
    /** Mongo models give the id as "id" after toArray(), raw documents as "_id". */
    public static function idOf(array $doc): ?string
    {
        $id = $doc['id'] ?? $doc['_id'] ?? null;
        if (is_array($id)) {
            $id = $id['$oid'] ?? null;
        }
        return $id === null ? null : (string) $id;
    }

    public static function today(?DateTimeInterface $now = null): string
    {
        $now = $now ? DateTimeImmutable::createFromInterface($now) : new DateTimeImmutable('now');

        return $now->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d');
    }

    /**
     * MongoDB compares text exactly, so "Pending" and "pending" are different.
     * Teammates may save either, so a query uses every spelling.
     *
     * @param string|string[] $statuses
     * @return string[]
     */
    public static function variants(string|array $statuses): array
    {
        $out = [];
        foreach ((array) $statuses as $status) {
            $status = strtolower($status);
            array_push($out, $status, ucfirst($status), strtoupper($status));
        }

        return array_values(array_unique($out));
    }

    /** Turn "2026-12-05", "2026-12-05 10:00" or an ISO date-time into "2026-12-05". Null if unreadable. */
    public static function dateOnly(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)
                ->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d');
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)) ? $value : null;
        }

        try {
            // Text with no timezone is read as Sri Lanka time. Text with Z or +hh:mm is converted.
            return (new DateTimeImmutable($value, new DateTimeZone(self::TIMEZONE)))
                ->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d');
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * Confirmed bookings that are today or later, earliest first.
     *
     * @param array[] $confirmedBookings
     * @return array{total:int, items:array[]}
     */
    public static function upcomingSessions(array $confirmedBookings, string $today, int $limit): array
    {
        $upcoming = [];

        foreach ($confirmedBookings as $booking) {
            $date = self::dateOnly($booking['booking_date'] ?? null);

            if ($date !== null && $date >= $today) {
                $upcoming[] = ['date' => $date, 'time' => (string) ($booking['booking_time'] ?? ''), 'booking' => $booking];
            }
        }

        usort($upcoming, fn ($a, $b) => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);

        return [
            'total' => count($upcoming),
            'items' => array_map(
                fn ($row) => self::sessionItem($row['booking'], $row['date']),
                array_slice($upcoming, 0, $limit)
            ),
        ];
    }

    public static function sessionItem(array $b, ?string $date = null): array
    {
        return [
            'id'             => self::idOf($b),
            'customer_name'  => $b['customer_name'] ?? null,
            'service_name'   => $b['service_name'] ?? null,
            'package_name'   => $b['package_name'] ?? null,
            'booking_date'   => $date ?? self::dateOnly($b['booking_date'] ?? null),
            'booking_time'   => $b['booking_time'] ?? null,
            'location'       => $b['location'] ?? null,
            'status'         => strtolower((string) ($b['status'] ?? '')),
        ];
    }

    public static function newEnquiryItem(array $e): array
    {
        return [
            'id'              => self::idOf($e),
            'name'            => $e['name'] ?? null,
            'email'           => $e['email'] ?? null,
            'subject'         => $e['subject'] ?? null,
            'message_preview' => mb_strimwidth((string) ($e['message'] ?? ''), 0, 140, '...'),
            'status'          => strtolower((string) ($e['status'] ?? '')),
            'received_at'     => $e['created_at'] ?? null,
        ];
    }

    public static function pendingRequestItem(array $b): array
    {
        return [
            'id'            => self::idOf($b),
            'customer_name' => $b['customer_name'] ?? null,
            'service_name'  => $b['service_name'] ?? null,
            'package_name'  => $b['package_name'] ?? null,
            'booking_date'  => self::dateOnly($b['booking_date'] ?? null) ?? ($b['booking_date'] ?? null),
            'booking_time'  => $b['booking_time'] ?? null,
            'status'        => strtolower((string) ($b['status'] ?? '')),
            'requested_at'  => $b['created_at'] ?? null,
        ];
    }

    /**
     * Recently handled bookings and enquiries in one list, newest first.
     *
     * @return array[]
     */
    public static function resolvedItems(array $bookings, array $enquiries, int $limit): array
    {
        $items = [];

        foreach ($bookings as $b) {
            $items[] = [
                'type'        => 'booking',
                'id'          => self::idOf($b),
                'title'       => trim(($b['customer_name'] ?? 'Customer') . ' - ' . ($b['service_name'] ?? 'Booking')),
                'status'      => strtolower((string) ($b['status'] ?? '')),
                'resolved_at' => $b['updated_at'] ?? $b['created_at'] ?? null,
            ];
        }

        foreach ($enquiries as $e) {
            $items[] = [
                'type'        => 'enquiry',
                'id'          => self::idOf($e),
                'title'       => trim(($e['name'] ?? 'Customer') . ' - ' . ($e['subject'] ?? 'Enquiry')),
                'status'      => strtolower((string) ($e['status'] ?? '')),
                'resolved_at' => $e['updated_at'] ?? $e['created_at'] ?? null,
            ];
        }

        // ISO date-times sort correctly as text, newest first
        usort($items, fn ($a, $b) => strcmp((string) $b['resolved_at'], (string) $a['resolved_at']));

        return array_slice($items, 0, $limit);
    }

    /**
     * Portfolio numbers the admin portfolio screen also needs (category counts).
     *
     * @return array{total:int, published:int, draft:int, by_category:array<string,int>}
     */
    public static function portfolioSummary(array $items): array
    {
        $byCategory = [];
        $published  = 0;
        $draft      = 0;

        foreach ($items as $item) {
            $category = trim((string) ($item['category'] ?? '')) ?: 'Uncategorized';
            $byCategory[$category] = ($byCategory[$category] ?? 0) + 1;

            strtolower((string) ($item['status'] ?? '')) === 'published' ? $published++ : $draft++;
        }

        ksort($byCategory);

        return ['total' => count($items), 'published' => $published, 'draft' => $draft, 'by_category' => $byCategory];
    }
}
