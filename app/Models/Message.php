<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'message',
        'read_at',
        'call_event',
        'call_media_type',
    ];

    protected static function booted(): void
    {
        static::created(function (Message $message): void {
            if ($message->receiver_id && ! $message->call_event) {
                $job = \App\Jobs\SendWebPushJob::fromModel($message, (int) $message->receiver_id);
                dispatch($job)->afterResponse();
            }
        });
    }

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}