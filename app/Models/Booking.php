<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Booking extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'bookings';

    protected $fillable = [
        'customer_name',
        'customer_email',
        'customer_phone',
        'service_name',
        'package_name',
        'booking_date',
        'booking_time',
        'location',
        'special_requests',
        'status',
    ];
}
