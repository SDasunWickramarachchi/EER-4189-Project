<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Testimonial extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'testimonials';

    protected $fillable = [
        'customer_name',
        'customer_email',
        'rating',
        'message',
        'status',
        'source',
        'external_id',
        'author_url',
        'author_photo',
        'published_at',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];
}