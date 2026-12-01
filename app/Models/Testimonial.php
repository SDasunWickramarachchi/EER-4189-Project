<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Testimonial extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'testimonials';

    protected $fillable = [
        'customer_name',
        'customer_email',
        'rating',
        'message',
        'status',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];
}