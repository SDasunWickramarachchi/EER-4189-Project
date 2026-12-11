<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class AvailabilityPeriod extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'availability_periods';

    protected $fillable = [
        'date',
        'start_time',
        'end_time',
        'is_available',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'is_available' => 'boolean',
    ];
}