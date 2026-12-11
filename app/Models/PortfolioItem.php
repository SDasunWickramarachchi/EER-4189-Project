<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PortfolioItem extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'portfolios';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'category',
        'client_name',
        'location',
        'cover_image',
        'images',
        'project_date',
        'is_featured',
        'status',
    ];
}
