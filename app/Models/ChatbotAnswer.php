<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ChatbotAnswer extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'chatbot_answers';

    protected $fillable = ['question','keywords','answer','link_label','link_url','is_active','sort'];
}
