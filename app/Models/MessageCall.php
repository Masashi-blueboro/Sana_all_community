<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageCall extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'caller_id',
        'callee_id',
        'media_type',
        'status',
        'offer_sdp',
        'answer_sdp',
        'expires_at',
        'caller_last_seen_at',
        'callee_last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'caller_last_seen_at' => 'datetime',
            'callee_last_seen_at' => 'datetime',
        ];
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caller_id');
    }

    public function callee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'callee_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(MessageCallCandidate::class, 'call_id');
    }
}
