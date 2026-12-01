<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Service extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'services';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'starting_price',
        'duration',
        'status',
    ];
}