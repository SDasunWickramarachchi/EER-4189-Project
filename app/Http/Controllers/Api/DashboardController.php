<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Services\DashboardData as D;

/**
 * GET /api/admin/dashboard
 * Everything the admin dashboard screen needs, in one request.
 */
class DashboardController extends Controller
{
    private const LIST_LIMIT = 5;

    public function index()
    {
        $today = D::today();

        // ---- Numbers: how many bookings / enquiries are in each status ----
        $bookingCounts = [];
        foreach (D::BOOKING_STATUSES as $status) {
            $bookingCounts[$status] = Booking::whereIn('status', D::variants($status))->count();
        }

        $enquiryCounts = [];
        foreach (D::ENQUIRY_STATUSES as $status) {
            $enquiryCounts[$status] = Enquiry::whereIn('status', D::variants($status))->count();
        }

        // ---- Upcoming confirmed sessions (today or later) ----
        // Filtered here instead of in the query, so it works whether booking_date is
        // saved as text ("2026-12-05") or as a date. One photographer has few bookings.
        $confirmed = Booking::whereIn('status', D::variants('confirmed'))->get()->toArray();
        $upcoming  = D::upcomingSessions($confirmed, $today, self::LIST_LIMIT);

        // ---- Newest enquiries that still need a reply ----
        $newEnquiries = Enquiry::whereIn('status', D::variants('new'))
            ->orderBy('created_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();

        // ---- Newest booking requests waiting for a decision ----
        $pendingRequests = Booking::whereIn('status', D::variants('pending'))
            ->orderBy('created_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();

        // ---- Recently handled bookings and enquiries ----
        $resolvedBookings = Booking::whereIn('status', D::variants(D::BOOKING_RESOLVED))
            ->orderBy('updated_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();
        $resolvedEnquiries = Enquiry::whereIn('status', D::variants(D::ENQUIRY_RESOLVED))
            ->orderBy('updated_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();

        // ---- Testimonials and portfolio ----
        $pendingTestimonials = Testimonial::whereIn('status', D::variants('pending'))->count();
        $portfolio = D::portfolioSummary(PortfolioItem::get(['category', 'status'])->toArray());

        return response()->json([
            'data' => [
                'generated_at' => now()->toISOString(),
                'today'        => $today,

                'counts' => [
                    'new_enquiries'            => $enquiryCounts['new'],
                    'pending_booking_requests' => $bookingCounts['pending'],
                    'upcoming_sessions'        => $upcoming['total'],
                    'pending_testimonials'     => $pendingTestimonials,
                    'bookings_by_status'       => $bookingCounts,
                    'enquiries_by_status'      => $enquiryCounts,
                ],

                'upcoming_sessions' => $upcoming['items'],
                'new_enquiries'     => array_map([D::class, 'newEnquiryItem'], $newEnquiries),
                'pending_requests'  => array_map([D::class, 'pendingRequestItem'], $pendingRequests),
                'recently_resolved' => D::resolvedItems($resolvedBookings, $resolvedEnquiries, self::LIST_LIMIT),

                'portfolio' => $portfolio,
            ],
        ]);
    }
}
