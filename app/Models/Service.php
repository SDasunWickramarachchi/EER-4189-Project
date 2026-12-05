<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Service extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'services';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'image_url',
        'starting_price',
        'duration',
        'status',
        'button_text',
        'button_link',
        'display_order',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
