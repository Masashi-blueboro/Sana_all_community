<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// A single community chat message
class CommunityMessage extends Model
{
    use SoftDeletes;

    protected $fillable = ['community_id', 'user_id', 'message', 'image'];

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // URL of the attached image (null when there is no image)
    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    // Short text for lists and notifications (image-only messages use "Photo")
    public function previewText(): string
    {
        if ($this->message !== null && trim($this->message) !== '') {
            return $this->message;
        }

        return $this->image ? '📷 Photo' : '';
    }

    // Sender's username to display in the chat
    public function senderName(): string
    {
        return $this->user?->username ?: 'Unknown user';
    }
}
