<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ChatbotConversation extends Model
{
    protected $connection = 'ashan_mongo';

    protected $collection = 'chatbot_conversations';

    protected $fillable = ['session_id','client_name','status','first_message','last_message','message_count','messages','lead','avg_reply_ms','reply_count','groups'];
}
