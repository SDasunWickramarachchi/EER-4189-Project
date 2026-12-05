<?php

namespace App\Models\Ashan;

use MongoDB\Laravel\Eloquent\Model;

/**
 * READ-ONLY view of the "inquiries" collection written by the inquiry code.
 *
 * Fields: client_name, client_email, client_phone, inquiry_type, message, location,
 * session_date, priority, status, replied_at, history.
 */
class InquiryRecord extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'inquiries';

    // Used only by the demo seeder.
    protected $guarded = [];
}
