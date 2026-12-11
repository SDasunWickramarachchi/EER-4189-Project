<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

/**
 * CalendarPeriod Model
 *
 * Manages available and unavailable studio periods and time slots.
 * Supports types: 'new born', 'maternity', 'events', 'weddings', 'commercial', 'general'
 * Statuses: 'available', 'unavailable'
 * Adapted for MongoDB collections with relational DB fallback via BaseMongoModel.
 */
class CalendarPeriod extends BaseMongoModel
{
    use HasFactory;

    /**
     * The MongoDB collection and SQL table names.
     *
     * @var string
     */
    protected $collection = 'calendar_periods';
    protected $table = 'calendar_periods';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'date',
        'start_time',
        'end_time',
        'status', // 'available', 'unavailable'
        'type',   // 'new born', 'maternity', 'events', 'weddings', 'commercial', 'general'
        'notes',
        'is_all_day',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date' => 'date:Y-m-d',
        'is_all_day' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<string>
     */
    protected $appends = [
        'type_label',
        'status_label',
        'formatted_date',
        'time_window',
        '_id',
    ];

    /**
     * Dynamically initialize database connection and primary key according to environment.
     */
    public function __construct(array $attributes = [])
    {
        $isMongo = extension_loaded('mongodb') && (
            env('DB_CONNECTION') === 'mongodb' ||
            (function_exists('app') && app()->bound('config') && config('database.default') === 'mongodb')
        );

        if ($isMongo) {
            $this->connection = 'mongodb';
            $this->primaryKey = '_id';
            $this->keyType = 'string';
        } else {
            $default = (function_exists('app') && app()->bound('config'))
                ? config('database.default', env('DB_CONNECTION', 'sqlite'))
                : env('DB_CONNECTION', 'sqlite');
            $this->connection = $default;
            $this->primaryKey = 'id';
        }

        parent::__construct($attributes);
    }

    /**
     * Capitalized human-readable type label.
     */
    public function getTypeLabelAttribute(): string
    {
        $type = strtolower($this->type ?? 'general');
        return match ($type) {
            'new born', 'newborn' => 'New Born',
            'maternity' => 'Maternity',
            'events', 'event' => 'Events',
            'weddings', 'wedding' => 'Weddings',
            'commercial', 'comercial' => 'Commercial',
            default => ucfirst($type),
        };
    }

    /**
     * Status display label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'available' => 'Available',
            'unavailable' => $this->title ?: 'Studio Closed',
            default => ucfirst($this->status ?? 'Available'),
        };
    }

    /**
     * Human-friendly date representation (e.g., 'Oct 12, 2026').
     */
    public function getFormattedDateAttribute(): string
    {
        if (empty($this->date)) {
            return '';
        }

        try {
            return Carbon::parse($this->date)->format('M d, Y');
        } catch (\Throwable $e) {
            return (string) $this->date;
        }
    }

    /**
     * Formatted time window (e.g., '09:00 - 11:00 AM' or 'Studio Closed 02:00 - 05:00 PM').
     */
    public function getTimeWindowAttribute(): string
    {
        $start = $this->start_time ?: '09:00 AM';
        $end = $this->end_time ?: '05:00 PM';
        return "{$start} - {$end}";
    }

    /**
     * Scope to filter available periods.
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    /**
     * Scope to filter unavailable periods.
     */
    public function scopeUnavailable($query)
    {
        return $query->where('status', 'unavailable');
    }

    /**
     * Scope to filter by specific date.
     */
    public function scopeForDate($query, $date)
    {
        return $query->where('date', $date);
    }

    /**
     * Scope to filter by type.
     */
    public function scopeForType($query, $type)
    {
        if (!$type || $type === 'all') {
            return $query;
        }
        return $query->where('type', $type);
    }
}

