<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Throwable;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();

        $inquiries = Inquiry::all();
        $bookingsAvailable = true;

        // Load booking details
        try {
            $bookings = Booking::all();
        } catch (Throwable $e) {
            report($e);

            $bookings = collect();
            $bookingsAvailable = false;
        }

        // Get open and new inquiries
        $openInquiries = $inquiries->whereIn('status', [
            'new',
            'in_review'
        ]);

        $newInquiries = $inquiries->where('status', 'new');

        $last24Hours = $now->copy()->subHours(24);
        $last72Hours = $now->copy()->subHours(72);

        $newLast24h = $inquiries->filter(function ($inquiry) use ($last24Hours) {
            $createdDate = $this->date($inquiry->created_at);

            return $createdDate && $createdDate->gte($last24Hours);
        })->count();

        // Check inquiries that need follow-ups
        $followUpsDue = $openInquiries->filter(function ($inquiry) use ($last24Hours) {
            $createdDate = $this->date($inquiry->created_at);

            return $createdDate && $createdDate->lte($last24Hours);
        });

        $followUpsOverdue = $openInquiries->filter(function ($inquiry) use ($last72Hours) {
            $createdDate = $this->date($inquiry->created_at);

            return $createdDate && $createdDate->lte($last72Hours);
        });

        // Get confirmed and pending bookings
        $confirmed = $bookings->where('status', 'confirmed');

        $pending = $bookings->whereIn('status', [
            'pending',
            'awaiting_retainer'
        ]);

        // Find the next confirmed session
        $nextShoot = $confirmed->map(function ($booking) {
            return [
                'booking' => $booking,
                'at' => $this->sessionStart($booking)
            ];
        })->filter(function ($session) use ($now) {
            return $session['at'] && $session['at']->gte($now);
        })->sortBy(function ($session) {
            return $session['at']->timestamp;
        })->first();

        // Get upcoming sessions
        $weekEnd = $today->copy()->addDays(7)->endOfDay();

        $upcoming = $confirmed->map(function ($booking) {
            return [
                'booking' => $booking,
                'at' => $this->sessionStart($booking)
            ];
        })->filter(function ($session) use ($today, $weekEnd) {
            return $session['at']
                && $session['at']->gte($today)
                && $session['at']->lte($weekEnd);

        })->sortBy(function ($session) {
            return $session['at']->timestamp;

        })->map(function ($session) {
            $booking = $session['booking'];

            return [
                'id' => $this->id($booking),
                'title' => $booking->session_type ?: 'Session',
                'client' => $booking->client_name,
                'date' => $session['at']->toDateString(),
                'time' => $this->timeRange($booking),
                'location' => $booking->location,
                'status' => $booking->status
            ];
        })->values();

        // Get the latest open inquiries
        $stream = $openInquiries->sortByDesc(function ($inquiry) {
            $createdDate = $this->date($inquiry->created_at);

            return $createdDate ? $createdDate->timestamp : 0;

        })->take(4)->map(function ($inquiry) use ($last24Hours) {
            $createdDate = $this->date($inquiry->created_at);

            $detail = $inquiry->inquiry_type ?: 'Inquiry';

            if ($inquiry->location) {
                $detail .= ', ' . $inquiry->location;
            }

            $followUp = false;

            if ($createdDate) {
                $followUp = $createdDate->lte($last24Hours);
            }

            return [
                'id' => $this->id($inquiry),
                'client' => $inquiry->client_name,
                'detail' => trim($detail),
                'priority' => $inquiry->priority,
                'follow_up' => $followUp,
                'created_at' => $createdDate
                    ? $createdDate->toIso8601String()
                    : null
            ];
        })->values();

        // Get recently resolved inquiries and bookings
        $since = $now->copy()->subDays(30);

        $resolvedInquiries = $inquiries->whereIn('status', [
            'converted',
            'archived'
        ])->map(function ($inquiry) {
            $label = 'Closed';

            if ($inquiry->status === 'converted') {
                $label = 'Converted';
            }

            return [
                'kind' => 'inquiry',
                'label' => $label,
                'name' => $inquiry->client_name,
                'detail' => $inquiry->inquiry_type ?: 'Inquiry',
                'at' => $this->date($inquiry->updated_at)
                    ?? $this->date($inquiry->created_at)
            ];
        });

        $resolvedBookings = $bookings->whereIn('status', [
            'cancelled',
            'rejected',
            'completed'
        ])->map(function ($booking) {
            return [
                'kind' => 'booking',
                'label' => ucfirst($booking->status),
                'name' => $booking->client_name,
                'detail' => $booking->session_type ?: 'Booking',
                'at' => $this->date($booking->updated_at)
                    ?? $this->date($booking->created_at)
            ];
        });

        $resolved = $resolvedInquiries
            ->concat($resolvedBookings)
            ->filter(function ($item) use ($since) {
                return $item['at'] && $item['at']->gte($since);

            })->sortByDesc(function ($item) {
                return $item['at']->timestamp;

            })->take(4)->map(function ($item) {
                $item['at'] = $item['at']->toIso8601String();

                return $item;

            })->values();

        // Get pending booking requests
        $ledger = $pending->sortBy(function ($booking) {
            $sessionStart = $this->sessionStart($booking);

            return $sessionStart
                ? $sessionStart->timestamp
                : PHP_INT_MAX;

        })->map(function ($booking) use ($confirmed) {
            $sessionDate = $this->date($booking->session_date);

            $date = $sessionDate
                ? $sessionDate->toDateString()
                : null;

            $hasClash = false;

            if ($date) {
                $hasClash = $this->hasClash($booking, $confirmed);
            }

            return [
                'id' => $this->id($booking),
                'client' => $booking->client_name,
                'type' => $booking->session_type,
                'date' => $date,
                'time' => $this->timeRange($booking),
                'status' => $booking->status,
                'clash' => $hasClash
            ];
        })->values();

        // Group bookings by session type
        $active = $bookings->whereNotIn('status', [
            'cancelled',
            'rejected'
        ]);

        $byCategory = $active->groupBy(function ($booking) {
            return $booking->session_type ?: 'Other';

        })->map(function ($group, $name) {
            return [
                'name' => $name,
                'count' => $group->count()
            ];

        })->sortByDesc('count')->values();

        // Get data for the dashboard chart
        $trend = [
            'monthly' => $this->series(
                $inquiries,
                $bookings,
                'month',
                6
            ),

            'weekly' => $this->series(
                $inquiries,
                $bookings,
                'week',
                6
            )
        ];

        $nextShootDate = null;

        if ($nextShoot) {
            $nextShootDate = $nextShoot['at']->toIso8601String();
        }

        // Return dashboard data
        return response()->json([
            'status' => 'success',

            'data' => [
                'bookings_available' => $bookingsAvailable,

                'cards' => [
                    'new_inquiries' => $newInquiries->count(),
                    'new_last_24h' => $newLast24h,
                    'confirmed_bookings' => $confirmed->count(),
                    'next_shoot_at' => $nextShootDate,
                    'pending_bookings' => $pending->count(),
                    'follow_ups_due' => $followUpsDue->count(),
                    'follow_ups_overdue' => $followUpsOverdue->count()
                ],

                'priority' => [
                    'urgent_open' => $openInquiries
                        ->where('priority', 'urgent')
                        ->count(),

                    'overdue' => $followUpsOverdue->count(),

                    'pending_clashes' => $ledger
                        ->where('clash', true)
                        ->count()
                ],

                'upcoming' => $upcoming,
                'stream' => $stream,
                'stream_total' => $openInquiries->count(),
                'resolved' => $resolved,
                'ledger' => $ledger,
                'categories' => $byCategory,
                'categories_total' => $active->count(),
                'trend' => $trend
            ]
        ]);
    }

    // Get the record ID
    private function id($model): string
    {
        return (string) ($model->_id ?? $model->id);
    }

    // Convert a value into a Carbon date
    private function date($value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            if ($value instanceof Carbon) {
                return $value->copy();
            }

            if (is_object($value) && method_exists($value, 'toDateTime')) {
                return Carbon::instance($value->toDateTime());
            }

            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance($value);
            }

            return Carbon::parse((string) $value);

        } catch (Throwable $e) {
            return null;
        }
    }

    // Get the session start date and time
    private function sessionStart($booking): ?Carbon
    {
        $date = $this->date($booking->session_date);

        if (!$date) {
            return null;
        }

        $date->startOfDay();

        if ($booking->start_time) {
            try {
                $startTime = Carbon::parse($booking->start_time);

                $date->setTime(
                    $startTime->hour,
                    $startTime->minute
                );

            } catch (Throwable $e) {
                // Keep the default time if the value is invalid
            }
        }

        return $date;
    }

    // Convert a time into minutes
    private function minutes($time): ?int
    {
        if (!$time) {
            return null;
        }

        try {
            $parsedTime = Carbon::parse($time);

            $hours = $parsedTime->hour;
            $minutes = $parsedTime->minute;

            return ($hours * 60) + $minutes;

        } catch (Throwable $e) {
            return null;
        }
    }

    // Format the booking time
    private function formatTime($time): string
    {
        try {
            return Carbon::parse($time)->format('H:i');

        } catch (Throwable $e) {
            return (string) $time;
        }
    }

    // Get the session time range
    private function timeRange($booking): string
    {
        if ($booking->start_time && $booking->end_time) {
            $startTime = $this->formatTime($booking->start_time);
            $endTime = $this->formatTime($booking->end_time);

            return $startTime . ' to ' . $endTime;
        }

        if ($booking->start_time) {
            return $this->formatTime($booking->start_time);
        }

        return '';
    }

    // Check for overlapping bookings
    private function hasClash($booking, $confirmed): bool
    {
        $sessionDate = $this->date($booking->session_date);

        $date = $sessionDate
            ? $sessionDate->toDateString()
            : null;

        $startTime = $this->minutes($booking->start_time) ?? 0;

        $endTime = $this->minutes($booking->end_time) ?? 1440;

        foreach ($confirmed as $confirmedBooking) {
            $confirmedDate = $this->date(
                $confirmedBooking->session_date
            );

            $confirmedDay = $confirmedDate
                ? $confirmedDate->toDateString()
                : null;

            if ($confirmedDay !== $date) {
                continue;
            }

            $confirmedStart = $this->minutes(
                $confirmedBooking->start_time
            ) ?? 0;

            $confirmedEnd = $this->minutes(
                $confirmedBooking->end_time
            ) ?? 1440;

            if (
                $startTime < $confirmedEnd
                && $confirmedStart < $endTime
            ) {
                return true;
            }
        }

        return false;
    }

    // Get weekly and monthly chart data
    private function series(
        $inquiries,
        $bookings,
        string $unit,
        int $count
    ): array {
        $labels = [];
        $inquiryCounts = [];
        $bookingCounts = [];

        if ($unit === 'month') {
            $start = Carbon::now()->startOfMonth();
        } else {
            $start = Carbon::now()->startOfWeek();
        }

        $activeBookings = $bookings->whereIn('status', [
            'confirmed',
            'completed',
            'awaiting_retainer'
        ]);

        for ($i = $count - 1; $i >= 0; $i--) {

            if ($unit === 'month') {
                $from = $start->copy()->subMonths($i);
                $to = $from->copy()->endOfMonth();

                $labels[] = strtoupper($from->format('M'));

            } else {
                $from = $start->copy()->subWeeks($i);
                $to = $from->copy()->endOfWeek();

                $labels[] = strtoupper($from->format('M j'));
            }

            $inquiryCount = $inquiries->filter(
                function ($inquiry) use ($from, $to) {
                    $createdDate = $this->date(
                        $inquiry->created_at
                    );

                    return $createdDate
                        && $createdDate->between($from, $to);
                }
            )->count();

            $bookingCount = $activeBookings->filter(
                function ($booking) use ($from, $to) {
                    $createdDate = $this->date(
                        $booking->created_at
                    );

                    return $createdDate
                        && $createdDate->between($from, $to);
                }
            )->count();

            $inquiryCounts[] = $inquiryCount;
            $bookingCounts[] = $bookingCount;
        }

        return [
            'labels' => $labels,
            'inquiries' => $inquiryCounts,
            'bookings' => $bookingCounts
        ];
    }
}