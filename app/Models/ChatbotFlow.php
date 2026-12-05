<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ChatbotFlow extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'chatbot_flows';

    protected $fillable = ['name','trigger_keywords','steps','is_active'];
}
