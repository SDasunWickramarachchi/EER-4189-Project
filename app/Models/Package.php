<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Package extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'packages';

    protected $fillable = [
        'name',
        'slug',
        'service_id',
        'description',
        'price',
        'duration',
        'features',
        'image',
        'is_featured',
        'status',
    ];
}