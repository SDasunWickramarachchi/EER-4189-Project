<?php

namespace App\Models\Ashan;

use MongoDB\Laravel\Eloquent\Model;

/**
 * READ-ONLY view of the "bookings" collection that Wickramarachchi's booking code
 * writes to. Hemal's dashboard reads bookings through this class, so it does not
 * depend on teammates' Booking model (which can fall back to SQLite).
 *
 * Fields written by the booking code: client_name, client_email, client_phone,
 * session_date, start_time, end_time, session_type, location, status, notes.
 */
class BookingRecord extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'bookings';

    // Used only by the demo seeder.
    protected $guarded = [];
}
