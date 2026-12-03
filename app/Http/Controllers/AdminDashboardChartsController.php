<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardChartsController extends Controller
{
    private const REAL_STATUSES = ['confirmed', 'completed'];
    public function portfolioShare(): JsonResponse
    {
        $counts = Booking::whereIn('status', self::REAL_STATUSES)
            ->get(['session_type'])
            ->groupBy('session_type')
            ->map->count()
            ->sortDesc();

        $total = (int) $counts->sum();
        $percent = fn (int $count): int => $total > 0 ? (int) round($count / $total * 100) : 0;

        $items = [];
        foreach ($counts->take(4) as $label => $count) {
            $items[] = [
                'label'   => $label !== '' ? (string) $label : 'Other',
                'count'   => (int) $count,
                'percent' => $percent((int) $count),
            ];
        }

        $rest = (int) $counts->slice(4)->sum();
        if ($rest > 0) {
            $items[] = ['label' => 'Other', 'count' => $rest, 'percent' => $percent($rest)];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total' => $total,
                'items' => $items,
                'top'   => $items ? ['label' => $items[0]['label'], 'percent' => $items[0]['percent']] : null,
            ],
        ]);
    }

    public function trajectory(Request $request): JsonResponse
    {
        $period = $request->query('period', 'monthly');

        if (!in_array($period, ['weekly', 'monthly', 'quarterly'], true)) {
            return response()->json([
                'status' => 'error',
                'errors' => ['period' => ['Use weekly, monthly or quarterly.']],
            ], 422);
        }

        $steps = ['weekly' => 8, 'monthly' => 7, 'quarterly' => 4][$period];

        $labels = [];
        $inquiries = [];
        $bookings = [];

        for ($i = $steps - 1; $i >= 0; $i--) {
            if ($period === 'weekly') {
                $start = now()->startOfWeek()->subWeeks($i);
                $end = $start->copy()->endOfWeek();
                $labels[] = $start->format('j M');
            } elseif ($period === 'monthly') {
                $start = now()->startOfMonth()->subMonths($i);
                $end = $start->copy()->endOfMonth();
                $labels[] = $start->format('M');
            } else {
                $start = now()->startOfQuarter()->subQuarters($i);
                $end = $start->copy()->endOfQuarter();
                $labels[] = 'Q' . $start->quarter . ' ' . $start->format('y');
            }

            $inquiries[] = Inquiry::whereBetween('created_at', [$start, $end])->count();
            $bookings[] = Booking::whereIn('status', self::REAL_STATUSES)
                ->whereBetween('created_at', [$start, $end])
                ->count();
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'period'    => $period,
                'labels'    => $labels,
                'inquiries' => $inquiries,
                'bookings'  => $bookings,
            ],
        ]);
    }
}