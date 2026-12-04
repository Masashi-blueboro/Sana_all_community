<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpApplication extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * ユーザーが取消可能なステータス
     */
    public const CANCELABLE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACCEPTED,
    ];

    protected $fillable = [
        'help_id',
        'user_id',
        'cover_letter',
        'status',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];

    /**
     * 申込を取消可能か判定
     */
    public function canBeCancelled(): bool
    {
        return in_array(
            $this->status,
            self::CANCELABLE_STATUSES,
            true
        );
    }

    /**
     * 応募対象の求人
     */
    public function help(): BelongsTo
    {
        return $this->belongsTo(Help::class, 'help_id');
    }

    /**
     * 応募したユーザー
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
