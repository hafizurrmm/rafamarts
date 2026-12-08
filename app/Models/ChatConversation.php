<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatConversation extends Model
{
    protected $fillable = ['channel', 'external_id', 'customer_name', 'history', 'human_mode', 'last_order_id', 'last_message_at'];

    protected $casts = ['history' => 'array', 'human_mode' => 'boolean', 'last_message_at' => 'datetime'];
}
