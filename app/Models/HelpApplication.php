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
     * Statuses that users can cancel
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
     * Determine whether the application can be cancelled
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
     * Listing the application is for
     */
    public function help(): BelongsTo
    {
        return $this->belongsTo(Help::class, 'help_id');
    }

    /**
     * User who submitted the application
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
