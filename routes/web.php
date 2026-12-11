<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\AdminInquiryController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\CalendarController;

// Web Routes
Route::get('/', function () {
    return view('home');
});

Route::get('/services', function () {
    return view('services');
});

Route::get('/booking', function () {
    return view('booking');
});

Route::get('/about', function () {
    return view('about');
});

Route::get('/portfolio', function () {
    return view('portfolio');
});

// ---- Admin pages ----
// /admin and /admin/login show the same login page (no redirect)
Route::get('/admin', function () {
    return view('admin.login');
});

Route::get('/admin/login', function () {
    return view('admin.login');
});

Route::get('/admin/forgot-password', function () {
    return view('admin.forgot-password');
});

Route::get('/admin/dashboard', function () {
    return view('admin.dashboard');
});

Route::get('/admin/inquiries', function () {
    return view('admin.inquiries');
});

Route::get('/admin/services', function () {
    return view('admin.services');
});

Route::get('/admin/packages', function () {
    return view('admin.packages');
});

Route::get('/admin/booking', function () {
    return view('admin.booking');
});

Route::get('/admin/settings', function () {
    return view('admin.settings');
});

Route::get('/admin/chatbot-settings', function () {
    return view('admin.chatbot-settings');
});

Route::get('/admin/calendar', function () {
    return view('admin.calendar');
});

Route::get('/contact', function () {
    return view('contact');
});
// API Routes (MongoDB Integrated)
Route::prefix('api')->group(function () {
    // Services Endpoints
    Route::get('/services', [ServiceController::class, 'publicIndex']);

    // =========================================================================
    // 👩‍💻 [TEAMMATE AREA - FEATURE 1]: Availability Engine & Busy Dates
    // Assigned to: Teammate
    // Scope: Check availability for date/slots and fetch booked calendar dates
    // =========================================================================
    Route::get('/bookings/availability', [BookingController::class, 'checkAvailability']);
    Route::get('/bookings/busy-dates', [BookingController::class, 'getBusyDates']);

    // =========================================================================
    // 👨‍💻 [LEAD AREA - FEATURE 2]: Booking Submission, Pending Workflow & Confirmation
    // Assigned to: Lead (You)
    // Scope: Customer booking submission, 'pending' status enforcement, reference number
    // =========================================================================
    Route::post('/bookings', [BookingController::class, 'storeCustomerBooking']);

    // Admin Management Endpoints (login required)
    Route::prefix('admin')->middleware('firebase.admin')->group(function () {
        // Services Management
        Route::get('/services', [ServiceController::class, 'adminIndex']);
        Route::post('/services', [ServiceController::class, 'store']);
        Route::get('/services/{id}', [ServiceController::class, 'show']);
        Route::post('/services/{id}', [ServiceController::class, 'update']);
        Route::put('/services/{id}', [ServiceController::class, 'update']);
        Route::delete('/services/{id}', [ServiceController::class, 'destroy']);

        // Bookings Management
        Route::get('/bookings', [BookingController::class, 'adminIndex']);
        Route::post('/bookings', [BookingController::class, 'adminStore']);
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
        Route::post('/bookings/{id}', [BookingController::class, 'update']);
        Route::put('/bookings/{id}', [BookingController::class, 'update']);
        Route::delete('/bookings/{id}', [BookingController::class, 'destroy']);
        // Calendar Management Endpoints (Available / Unavailable Periods)
        Route::get('/calendar/month', [CalendarController::class, 'month']);
        Route::get('/calendar/upcoming', [CalendarController::class, 'upcoming']);
        Route::get('/calendar/day/{date}', [CalendarController::class, 'day']);
        Route::post('/calendar/periods', [CalendarController::class, 'storePeriod']);
        Route::post('/calendar/periods/{id}', [CalendarController::class, 'updatePeriod']);
        Route::put('/calendar/periods/{id}', [CalendarController::class, 'updatePeriod']);
        Route::delete('/calendar/periods/{id}', [CalendarController::class, 'destroyPeriod']);
        Route::post('/calendar/toggle-sync', [CalendarController::class, 'toggleSync']);
        Route::post('/calendar/quick-block', [CalendarController::class, 'quickBlock']);
    });
});

Route::post('/api/inquiries', [InquiryController::class, 'store'])->middleware('throttle:5,1');

// Inquiries + Settings (login required)
Route::prefix('api/admin')->middleware('firebase.admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);
    Route::get('/inquiries/summary', [AdminInquiryController::class, 'summary']); // keep above {id}
    Route::get('/inquiries', [AdminInquiryController::class, 'index']);
    Route::get('/inquiries/{id}', [AdminInquiryController::class, 'show']);
    Route::patch('/inquiries/{id}/status', [AdminInquiryController::class, 'updateStatus']);
    Route::patch('/inquiries/{id}/priority', [AdminInquiryController::class, 'updatePriority']);
    Route::post('/inquiries/{id}/notes', [AdminInquiryController::class, 'addNote']);
    Route::delete('/inquiries/{id}', [AdminInquiryController::class, 'destroy']);
    Route::get('/settings', [AdminSettingsController::class, 'show']);
    Route::put('/settings', [AdminSettingsController::class, 'update']);
    Route::post('/settings/avatar', [AdminSettingsController::class, 'uploadAvatar']);
    Route::delete('/settings/avatar', [AdminSettingsController::class, 'removeAvatar']);
});
