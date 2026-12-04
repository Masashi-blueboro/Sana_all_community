<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// How far a user has read in a community chat (used to calculate unread counts)
class CommunityChatRead extends Model
{
    protected $fillable = ['community_id', 'user_id', 'last_read_message_id'];
}
