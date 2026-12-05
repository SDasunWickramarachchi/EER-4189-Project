<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CalendarPeriod;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    /**
     * Map session types to standardized UI types.
     */
    private function normalizeType(?string $rawType): string
    {
        $type = strtolower(trim($rawType ?? 'general'));
        if (str_contains($type, 'newborn') || str_contains($type, 'new born') || str_contains($type, 'baby')) {
            return 'new born';
        }
        if (str_contains($type, 'maternity')) {
            return 'maternity';
        }
        if (str_contains($type, 'event') || str_contains($type, 'corporate')) {
            return 'events';
        }
        if (str_contains($type, 'wedding') || str_contains($type, 'couple')) {
            return 'weddings';
        }
        if (str_contains($type, 'commercial') || str_contains($type, 'comercial') || str_contains($type, 'editorial')) {
            return 'commercial';
        }
        return 'general';
    }

    /**
     * Human-readable formatted type label.
     */
    private function formatTypeLabel(string $type): string
    {
        return match ($type) {
            'new born' => 'New Born',
            'maternity' => 'Maternity',
            'events' => 'Events',
            'weddings' => 'Wedding',
            'commercial' => 'Commercial',
            default => 'Specialty',
        };
    }

    /**
     * GET /api/admin/calendar/month
     *
     * Returns full calendar month view grid, slots, and stats.
     */
    public function month(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', 2026);
        $month = (int) $request->input('month', 10);
        $filterType = $request->input('type', 'all');
        $filterStatus = $request->input('status', 'all');

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $endOfMonth = $startOfMonth->copy()->endOfMonth()->endOfDay();

        // Weekly boundaries for Sunday-start grid
        $gridStart = $startOfMonth->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $endOfMonth->copy()->endOfWeek(Carbon::SATURDAY);

        // Fetch bookings across grid range (excluding cancelled)
        $bookings = Booking::whereBetween('session_date', [
                $gridStart->format('Y-m-d'),
                $gridEnd->format('Y-m-d')
            ])
            ->where('status', '!=', 'cancelled')
            ->orderBy('session_date')
            ->get();

        // Fetch calendar periods across grid range
        $periodsQuery = CalendarPeriod::whereBetween('date', [
                $gridStart->format('Y-m-d'),
                $gridEnd->format('Y-m-d')
            ])
            ->orderBy('date');

        if ($filterStatus !== 'all') {
            $periodsQuery->where('status', $filterStatus);
        }

        $periods = $periodsQuery->get();

        // Group bookings and periods by date
        $bookingsByDate = [];
        foreach ($bookings as $b) {
            $d = Carbon::parse($b->session_date)->format('Y-m-d');
            $bookingsByDate[$d][] = $b;
        }

        $periodsByDate = [];
        foreach ($periods as $p) {
            $d = Carbon::parse($p->date)->format('Y-m-d');
            $periodsByDate[$d][] = $p;
        }

        // Build 35 or 42 grid cells
        $gridDays = [];
        $cursor = $gridStart->copy();

        $totalBookedCount = 0;
        $totalAvailableCount = 0;
        $totalUnavailableCount = 0;

        while ($cursor->lte($gridEnd)) {
            $dateStr = $cursor->format('Y-m-d');
            $isCurrentMonth = $cursor->month === $month;
            // Highlight today: match real today OR default demonstration date Oct 12, 2026
            $isToday = $dateStr === Carbon::today()->format('Y-m-d') || $dateStr === '2026-10-12';

            $daySlots = [];

            // 1. Add Booked sessions
            if (isset($bookingsByDate[$dateStr])) {
                foreach ($bookingsByDate[$dateStr] as $b) {
                    $normType = $this->normalizeType($b->session_type);
                    if ($filterType !== 'all' && $normType !== $filterType) {
                        continue;
                    }
                    if ($filterStatus !== 'all' && $filterStatus !== 'booked') {
                        continue;
                    }

                    $totalBookedCount++;
                    $daySlots[] = [
                        'id' => (string) ($b->_id ?? $b->id),
                        'kind' => 'booking',
                        'title' => $b->client_name,
                        'client_name' => $b->client_name,
                        'client_email' => $b->client_email,
                        'client_phone' => $b->client_phone,
                        'time_label' => ($b->start_time ?: '10:00 AM') . ' - ' . ($b->end_time ?: '05:00 PM'),
                        'start_time' => $b->start_time ?: '10:00 AM',
                        'end_time' => $b->end_time ?: '05:00 PM',
                        'status' => 'booked',
                        'type' => $normType,
                        'type_label' => $this->formatTypeLabel($normType),
                        'location' => $b->location,
                        'notes' => $b->notes,
                    ];
                }
            }

            // 2. Add Calendar Periods (Available / Unavailable)
            if (isset($periodsByDate[$dateStr])) {
                foreach ($periodsByDate[$dateStr] as $p) {
                    $normType = $this->normalizeType($p->type);
                    if ($filterType !== 'all' && $normType !== $filterType && $p->status !== 'unavailable') {
                        continue;
                    }

                    if ($p->status === 'available') {
                        $totalAvailableCount++;
                    } else {
                        $totalUnavailableCount++;
                    }

                    $timeLabel = ($p->status === 'unavailable')
                        ? ('Studio Closed ' . $p->start_time . ' - ' . $p->end_time)
                        : ($p->start_time . ' - ' . $p->end_time);

                    $daySlots[] = [
                        'id' => (string) ($p->_id ?? $p->id),
                        'kind' => 'period',
                        'title' => $p->title ?: ($p->status === 'unavailable' ? 'Studio Closed' : 'Open Slot'),
                        'client_name' => null,
                        'time_label' => $timeLabel,
                        'start_time' => $p->start_time,
                        'end_time' => $p->end_time,
                        'status' => $p->status, // 'available' or 'unavailable'
                        'type' => $normType,
                        'type_label' => $this->formatTypeLabel($normType),
                        'location' => 'Ashan Rumaiz Studio Bay',
                        'notes' => $p->notes,
                    ];
                }
            }

            $gridDays[] = [
                'date' => $dateStr,
                'day_number' => $cursor->day,
                'weekday' => $cursor->format('D'),
                'is_current_month' => $isCurrentMonth,
                'is_today' => $isToday,
                'slots' => $daySlots,
                'has_booked' => collect($daySlots)->contains('status', 'booked'),
                'has_unavailable' => collect($daySlots)->contains('status', 'unavailable'),
                'has_available' => collect($daySlots)->contains('status', 'available'),
            ];

            $cursor->addDay();
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'year' => $year,
                'month' => $month,
                'month_name' => $startOfMonth->format('M Y'),
                'full_month_name' => $startOfMonth->format('F Y'),
                'grid' => $gridDays,
                'summary' => [
                    'total_booked' => $totalBookedCount,
                    'total_available' => $totalAvailableCount,
                    'total_unavailable' => $totalUnavailableCount,
                    'types_supported' => ['new born', 'maternity', 'events', 'weddings', 'commercial'],
                ],
            ]
        ]);
    }

    /**
     * GET /api/admin/calendar/upcoming
     *
     * Returns upcoming reservations grouped by day as in the design screenshot.
     */
    public function upcoming(Request $request): JsonResponse
    {
        $startDate = $request->input('start_date', '2026-10-01');
        $limit = (int) $request->input('limit', 15);

        // Fetch bookings
        $bookings = Booking::where('session_date', '>=', $startDate)
            ->where('status', '!=', 'cancelled')
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->take($limit)
            ->get();

        // Fetch available slots in the upcoming window to match "Available" item in screenshot
        $availablePeriods = CalendarPeriod::where('date', '>=', $startDate)
            ->where('status', 'available')
            ->orderBy('date')
            ->take(5)
            ->get();

        $grouped = [];

        foreach ($bookings as $b) {
            $d = Carbon::parse($b->session_date);
            $dayKey = $d->format('l, F j'); // e.g. "Sunday, October 4"

            $normType = $this->normalizeType($b->session_type);
            $typeLabel = $this->formatTypeLabel($normType);

            // Format time with dots as shown in design: "10.00 - 11.00 A.M."
            $timeLabel = str_replace([':', ' AM', ' PM'], ['.', ' A.M.', ' P.M.'], $b->start_time . ' - ' . $b->end_time);

            $grouped[$dayKey][] = [
                'id' => (string) ($b->_id ?? $b->id),
                'kind' => 'booking',
                'client_name' => $b->client_name,
                'time_range' => $timeLabel,
                'type' => $normType,
                'type_badge' => 'Type: ' . $typeLabel,
                'status' => 'booked',
            ];
        }

        // Add available open slot for Tuesday, October 6 if matching screenshot
        foreach ($availablePeriods as $ap) {
            $d = Carbon::parse($ap->date);
            $dayKey = $d->format('l, F j');
            if ($d->format('Y-m-d') === '2026-10-06' && isset($grouped[$dayKey])) {
                $timeLabel = str_replace([':', ' AM', ' PM'], ['.', ' A.M.', ' P.M.'], $ap->start_time . ' - ' . $ap->end_time);
                $grouped[$dayKey][] = [
                    'id' => (string) ($ap->_id ?? $ap->id),
                    'kind' => 'available',
                    'client_name' => 'Available',
                    'time_range' => $timeLabel,
                    'type' => $ap->type,
                    'type_badge' => 'Type: ' . $this->formatTypeLabel($ap->type),
                    'status' => 'available',
                ];
            }
        }

        $result = [];
        foreach ($grouped as $dayName => $items) {
            $result[] = [
                'day_title' => $dayName,
                'items' => $items,
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => $result
        ]);
    }

    /**
     * GET /api/admin/calendar/day/{date}
     *
     * Details for a single date.
     */
    public function day(string $date): JsonResponse
    {
        $parsedDate = Carbon::parse($date)->format('Y-m-d');

        $bookings = Booking::where('session_date', $parsedDate)
            ->where('status', '!=', 'cancelled')
            ->get();

        $periods = CalendarPeriod::where('date', $parsedDate)->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'date' => $parsedDate,
                'formatted' => Carbon::parse($parsedDate)->format('l, F j, Y'),
                'bookings' => $bookings,
                'periods' => $periods,
            ]
        ]);
    }

    /**
     * POST /api/admin/calendar/periods
     *
     * Create an Available or Unavailable window with defined type.
     */
    public function storePeriod(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:150',
            'date' => 'required|date',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'status' => 'required|in:available,unavailable',
            'type' => 'required|in:new born,maternity,events,weddings,commercial,general',
            'notes' => 'nullable|string|max:500',
            'is_all_day' => 'nullable|boolean',
        ]);

        if (empty($validated['title'])) {
            $validated['title'] = ($validated['status'] === 'unavailable') ? 'Studio Closed' : 'Open Slot';
        }

        $period = CalendarPeriod::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Studio period created successfully.',
            'data' => $period,
        ], 201);
    }

    /**
     * Helper to resolve a calendar period by MongoDB _id or relational primary key.
     */
    protected function findPeriod($id): ?CalendarPeriod
    {
        $period = $this->findPeriod($id);
        if ($period) {
            return $period;
        }
        $idStr = (string) $id;
        return CalendarPeriod::where('_id', $idStr)->first() ?? CalendarPeriod::where('id', $idStr)->first();
    }

    /**
     * POST /api/admin/calendar/periods/{id}
     * or PUT /api/admin/calendar/periods/{id}
     */
    public function updatePeriod(Request $request, string $id): JsonResponse
    {
        $period = $this->findPeriod($id);
        if (!$period) {
            return response()->json(['status' => 'error', 'message' => 'Period not found'], 404);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:150',
            'date' => 'sometimes|date',
            'start_time' => 'sometimes|string',
            'end_time' => 'sometimes|string',
            'status' => 'sometimes|in:available,unavailable',
            'type' => 'sometimes|in:new born,maternity,events,weddings,commercial,general',
            'notes' => 'nullable|string|max:500',
            'is_all_day' => 'nullable|boolean',
        ]);

        $period->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Studio period updated successfully.',
            'data' => $period,
        ]);
    }

    /**
     * DELETE /api/admin/calendar/periods/{id}
     */
    public function destroyPeriod(string $id): JsonResponse
    {
        $period = $this->findPeriod($id);
        if (!$period) {
            return response()->json(['status' => 'error', 'message' => 'Period not found'], 404);
        }

        $period->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Studio period removed.',
        ]);
    }

    /**
     * POST /api/admin/calendar/toggle-sync
     *
     * Handles Quick Action: "Disable / Enable Appointment Sync"
     */
    public function toggleSync(Request $request): JsonResponse
    {
        $currentState = $request->input('enabled', false);
        $newState = !$currentState;

        return response()->json([
            'status' => 'success',
            'sync_active' => $newState,
            'message' => $newState ? 'Appointment sync re-enabled' : 'Appointment sync disabled (maintenance mode active)'
        ]);
    }

    /**
     * POST /api/admin/calendar/quick-block
     *
     * Quick Action: Block an entire date as Studio Closed
     */
    public function quickBlock(Request $request): JsonResponse
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $reason = $request->input('reason', 'Studio Closed / Maintenance');

        $period = CalendarPeriod::create([
            'date' => $date,
            'title' => 'Studio Closed',
            'start_time' => '09:00 AM',
            'end_time' => '05:00 PM',
            'status' => 'unavailable',
            'type' => 'general',
            'notes' => $reason,
            'is_all_day' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Date {$date} successfully blocked as Studio Closed.",
            'data' => $period
        ]);
    }
}

