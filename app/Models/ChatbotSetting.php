<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ChatbotSetting extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'chatbot_settings';

    protected $fillable = ['key','values'];
}
