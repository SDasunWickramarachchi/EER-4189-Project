<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * GET /api/admin/dashboard
 * Everything the admin dashboard needs, in one response.
 */
class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();

        $bookings = Booking::all();
        $inquiries = Inquiry::all();

        // ---------- summary cards ----------
        $open = ['new', 'in_review'];
        $openInquiries = $inquiries->whereIn('status', $open);

        $newInquiries = $inquiries->where('status', 'new');
        $newLast24h = $inquiries->filter(fn ($i) => ($c = $this->date($i->created_at)) && $c->gte($now->copy()->subDay()))->count();

        $followUpsDue = $openInquiries->filter(fn ($i) => ($c = $this->date($i->created_at)) && $c->lte($now->copy()->subHours(24)));
        $followUpsOverdue = $openInquiries->filter(fn ($i) => ($c = $this->date($i->created_at)) && $c->lte($now->copy()->subHours(72)));

        $confirmed = $bookings->where('status', 'confirmed');
        $pending = $bookings->whereIn('status', ['pending', 'awaiting_retainer']);

        $nextShoot = $confirmed
            ->map(fn ($b) => ['booking' => $b, 'at' => $this->sessionStart($b)])
            ->filter(fn ($x) => $x['at'] && $x['at']->gte($now))
            ->sortBy(fn ($x) => $x['at']->timestamp)
            ->first();

        // ---------- upcoming confirmed sessions (next 7 days) ----------
        $weekEnd = $today->copy()->addDays(7)->endOfDay();
        $upcoming = $confirmed
            ->map(fn ($b) => ['b' => $b, 'at' => $this->sessionStart($b)])
            ->filter(fn ($x) => $x['at'] && $x['at']->gte($today) && $x['at']->lte($weekEnd))
            ->sortBy(fn ($x) => $x['at']->timestamp)
            ->map(fn ($x) => [
                'id' => $this->id($x['b']),
                'title' => $x['b']->session_type ?: 'Session',
                'client' => $x['b']->client_name,
                'date' => $x['at']->toDateString(),
                'time' => $this->timeRange($x['b']),
                'location' => $x['b']->location,
                'status' => $x['b']->status,
            ])->values();

        // ---------- new inquiries stream ----------
        $stream = $openInquiries
            ->sortByDesc(fn ($i) => optional($this->date($i->created_at))->timestamp ?? 0)
            ->take(4)
            ->map(fn ($i) => [
                'id' => $this->id($i),
                'client' => $i->client_name,
                'detail' => trim(($i->inquiry_type ?: 'Inquiry').($i->location ? ', '.$i->location : '')),
                'priority' => $i->priority,
                'follow_up' => ($c = $this->date($i->created_at)) ? $c->lte($now->copy()->subHours(24)) : false,
                'created_at' => optional($this->date($i->created_at))->toIso8601String(),
            ])->values();

        // ---------- recently resolved (last 30 days) ----------
        $since = $now->copy()->subDays(30);
        $resolvedInquiries = $inquiries->whereIn('status', ['converted', 'archived'])
            ->map(fn ($i) => [
                'kind' => 'inquiry',
                'label' => $i->status === 'converted' ? 'Converted' : 'Closed',
                'name' => $i->client_name,
                'detail' => $i->inquiry_type ?: 'Inquiry',
                'at' => $this->date($i->updated_at) ?? $this->date($i->created_at),
            ]);
        $resolvedBookings = $bookings->whereIn('status', ['cancelled', 'rejected', 'completed'])
            ->map(fn ($b) => [
                'kind' => 'booking',
                'label' => ucfirst($b->status),
                'name' => $b->client_name,
                'detail' => $b->session_type ?: 'Booking',
                'at' => $this->date($b->updated_at) ?? $this->date($b->created_at),
            ]);
        $resolved = $resolvedInquiries->concat($resolvedBookings)
            ->filter(fn ($r) => $r['at'] && $r['at']->gte($since))
            ->sortByDesc(fn ($r) => $r['at']->timestamp)
            ->take(4)
            ->map(fn ($r) => array_merge($r, ['at' => $r['at']->toIso8601String()]))
            ->values();

        // ---------- pending booking requests ledger ----------
        $ledger = $pending
            ->sortBy(fn ($b) => optional($this->sessionStart($b))->timestamp ?? PHP_INT_MAX)
            ->map(function ($b) use ($confirmed) {
                $date = optional($this->date($b->session_date))->toDateString();

                return [
                    'id' => $this->id($b),
                    'client' => $b->client_name,
                    'type' => $b->session_type,
                    'date' => $date,
                    'time' => $this->timeRange($b),
                    'status' => $b->status,
                    'clash' => $date ? $this->hasClash($b, $confirmed) : false,
                ];
            })->values();

        // ---------- bookings by category (donut) ----------
        $active = $bookings->whereNotIn('status', ['cancelled', 'rejected']);
        $byCategory = $active->groupBy(fn ($b) => $b->session_type ?: 'Other')
            ->map(fn ($group, $name) => ['name' => $name, 'count' => $group->count()])
            ->sortByDesc('count')->values();

        // ---------- trajectory: inquiries vs bookings ----------
        $trend = [
            'monthly' => $this->series($inquiries, $bookings, 'month', 6),
            'weekly' => $this->series($inquiries, $bookings, 'week', 6),
        ];

        return response()->json([
            'status' => 'success',
            'data' => [
                'cards' => [
                    'new_inquiries' => $newInquiries->count(),
                    'new_last_24h' => $newLast24h,
                    'confirmed_bookings' => $confirmed->count(),
                    'next_shoot_at' => $nextShoot ? $nextShoot['at']->toIso8601String() : null,
                    'pending_bookings' => $pending->count(),
                    'follow_ups_due' => $followUpsDue->count(),
                    'follow_ups_overdue' => $followUpsOverdue->count(),
                ],
                'priority' => [
                    'urgent_open' => $openInquiries->where('priority', 'urgent')->count(),
                    'overdue' => $followUpsOverdue->count(),
                    'pending_clashes' => $ledger->where('clash', true)->count(),
                ],
                'upcoming' => $upcoming,
                'stream' => $stream,
                'stream_total' => $openInquiries->count(),
                'resolved' => $resolved,
                'ledger' => $ledger,
                'categories' => $byCategory,
                'categories_total' => $active->count(),
                'trend' => $trend,
            ],
        ]);
    }

    // ===== helpers =====

    private function id($model): string
    {
        return (string) ($model->_id ?? $model->id);
    }

    /** Turns a string / Carbon / Mongo date into Carbon (or null). */
    private function date($value): ?Carbon
    {
        if (! $value) {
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

    private function sessionStart($booking): ?Carbon
    {
        $day = $this->date($booking->session_date);
        if (! $day) {
            return null;
        }
        $day = $day->startOfDay();
        if ($booking->start_time) {
            try {
                $t = Carbon::parse($booking->start_time);
                $day->setTime($t->hour, $t->minute);
            } catch (Throwable $e) {
            }
        }

        return $day;
    }

    private function minutes($time): ?int
    {
        if (! $time) {
            return null;
        }
        try {
            $t = Carbon::parse($time);

            return $t->hour * 60 + $t->minute;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function timeRange($booking): string
    {
        $fmt = function ($t) {
            try {
                return Carbon::parse($t)->format('H:i');
            } catch (Throwable $e) {
                return (string) $t;
            }
        };
        if ($booking->start_time && $booking->end_time) {
            return $fmt($booking->start_time).' to '.$fmt($booking->end_time);
        }

        return $booking->start_time ? $fmt($booking->start_time) : '';
    }

    /** A pending booking clashes if a confirmed booking is on the same day with overlapping times. */
    private function hasClash($booking, $confirmed): bool
    {
        $day = optional($this->date($booking->session_date))->toDateString();
        $s1 = $this->minutes($booking->start_time) ?? 0;
        $e1 = $this->minutes($booking->end_time) ?? 1440;

        return $confirmed->contains(function ($c) use ($day, $s1, $e1) {
            if (optional($this->date($c->session_date))->toDateString() !== $day) {
                return false;
            }
            $s2 = $this->minutes($c->start_time) ?? 0;
            $e2 = $this->minutes($c->end_time) ?? 1440;

            return $s1 < $e2 && $s2 < $e1;
        });
    }

    /** Counts inquiries and bookings created per month/week for the last N periods. */
    private function series($inquiries, $bookings, string $unit, int $count): array
    {
        $labels = [];
        $inq = [];
        $book = [];
        $start = $unit === 'month' ? Carbon::now()->startOfMonth() : Carbon::now()->startOfWeek();

        for ($i = $count - 1; $i >= 0; $i--) {
            $from = $unit === 'month' ? $start->copy()->subMonths($i) : $start->copy()->subWeeks($i);
            $to = $unit === 'month' ? $from->copy()->endOfMonth() : $from->copy()->endOfWeek();

            $in = fn ($m) => ($c = $this->date($m->created_at)) && $c->between($from, $to);

            $labels[] = $unit === 'month' ? strtoupper($from->format('M')) : strtoupper($from->format('M j'));
            $inq[] = $inquiries->filter($in)->count();
            $book[] = $bookings->whereIn('status', ['confirmed', 'completed', 'awaiting_retainer'])->filter($in)->count();
        }

        return ['labels' => $labels, 'inquiries' => $inq, 'bookings' => $book];
    }
}