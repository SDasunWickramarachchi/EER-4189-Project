<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ashan\BookingRecord;
use App\Models\Ashan\InquiryRecord;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Services\DashboardData as D;

/**
 * GET /api/admin/dashboard-summary
 * Everything the admin dashboard screen needs, in one request.
 *
 * Bookings and inquiries are read from the "bookings" and "inquiries" collections
 * written by the teammates' code (see App\Models\Ashan\BookingRecord / InquiryRecord).
 */
class DashboardController extends Controller
{
    private const LIST_LIMIT = 5;

    public function index()
    {
        $today = D::today();

        // ---- Numbers: how many bookings / inquiries are in each status ----
        $bookingCounts = [];
        foreach (D::BOOKING_STATUSES as $status) {
            $bookingCounts[$status] = BookingRecord::whereIn('status', D::variants($status))->count();
        }

        $enquiryCounts = [];
        foreach (D::ENQUIRY_STATUSES as $status) {
            $enquiryCounts[$status] = InquiryRecord::whereIn('status', D::variants($status))->count();
        }

        // ---- Upcoming confirmed sessions (today or later) ----
        // Filtered here instead of in the query, so it works whether session_date is
        // saved as text ("2026-12-05") or as a date. One photographer has few bookings.
        $confirmed = BookingRecord::whereIn('status', D::variants('confirmed'))->get()->toArray();
        $upcoming  = D::upcomingSessions($confirmed, $today, self::LIST_LIMIT);

        // ---- Newest inquiries that still need a reply ----
        $newEnquiries = InquiryRecord::whereIn('status', D::variants('new'))
            ->orderBy('created_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();

        $urgentNew = InquiryRecord::whereIn('status', D::variants('new'))
            ->whereIn('priority', D::variants('urgent'))->count();

        // ---- Inquiries that need a follow-up (status "in_review") ----
        $followUps = InquiryRecord::whereIn('status', D::variants(D::FOLLOW_UP_STATUS))
            ->orderBy('updated_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();

        // ---- Newest booking requests waiting for a decision ----
        $pendingRequests = BookingRecord::whereIn('status', D::variants('pending'))
            ->orderBy('created_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();

        // ---- Recently handled bookings and inquiries ----
        $resolvedBookings = BookingRecord::whereIn('status', D::variants(D::BOOKING_RESOLVED))
            ->orderBy('updated_at', 'desc')->limit(self::LIST_LIMIT)->get()->toArray();
        $resolvedEnquiries = InquiryRecord::whereIn('status', D::variants(D::ENQUIRY_RESOLVED))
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
                    'urgent_new_enquiries'     => $urgentNew,
                    'follow_ups'               => $enquiryCounts[D::FOLLOW_UP_STATUS],
                    'pending_booking_requests' => $bookingCounts['pending'],
                    'awaiting_retainer'        => $bookingCounts['awaiting_retainer'],
                    'upcoming_sessions'        => $upcoming['total'],
                    'pending_testimonials'     => $pendingTestimonials,
                    'bookings_by_status'       => $bookingCounts,
                    'enquiries_by_status'      => $enquiryCounts,
                ],

                'upcoming_sessions' => $upcoming['items'],
                'new_enquiries'     => array_map([D::class, 'newEnquiryItem'], $newEnquiries),
                'follow_ups'        => array_map([D::class, 'newEnquiryItem'], $followUps),
                'pending_requests'  => array_map([D::class, 'pendingRequestItem'], $pendingRequests),
                'recently_resolved' => D::resolvedItems($resolvedBookings, $resolvedEnquiries, self::LIST_LIMIT),

                'portfolio' => $portfolio,
            ],
        ]);
    }
}
