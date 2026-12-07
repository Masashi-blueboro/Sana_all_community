<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageCallCandidate extends Model
{
    protected $fillable = ['call_id', 'sender_id', 'candidate'];

    protected function casts(): array
    {
        return ['candidate' => 'array'];
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(MessageCall::class, 'call_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
