<?php

namespace App\Models;

use App\Support\LocalizedValue;
use App\Support\Search;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'owner_id',
        'community_id',
        'title',
        'description',
        'language',
        'region',
        'location',
        'start_at',
        'join_till',
        'end_at',
        'capacity',
        'price',
        'fee_note',
        'approval_required',
        'visibility',
        'status',
        'image',
        'image_crop',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'join_till' => 'datetime',
            'end_at' => 'datetime',
            'price' => 'decimal:2',
            'approval_required' => 'boolean',
            'image_crop' => 'array',
        ];
    }
        
    public function imageStyle(): string
    {
        $crop = $this->image_crop;

        if (empty($crop)) {
            return 'object-fit: cover;';
        }

        $zoom = (float) ($crop['zoom'] ?? 1);
        $x = (float) ($crop['x'] ?? 50);
        $y = (float) ($crop['y'] ?? 50);

        return "object-fit: contain; object-position: {$x}% {$y}%; "
            . "transform: scale({$zoom}); transform-origin: {$x}% {$y}%;";
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    public function canInteractWithParticipants(User $user): bool
    {
        $owner = $this->owner;
        if ($owner && ! $user->canInteractWith($owner)) {
            return false;
        }

        $communityOwner = $this->community?->owner;
        if ($communityOwner && ! $user->canInteractWith($communityOwner)) {
            return false;
        }

        $hasTeacher = $owner?->role === 'teacher' || $communityOwner?->role === 'teacher';
        $hasStudent = $owner?->role === 'student' || $communityOwner?->role === 'student';
        $hasTeacher = $hasTeacher || $this->participants()
            ->where('status', 'approved')
            ->whereHas('user', fn ($participant) => $participant->where('role', 'teacher'))
            ->exists();
        $hasStudent = $hasStudent || $this->participants()
            ->where('status', 'approved')
            ->whereHas('user', fn ($participant) => $participant->where('role', 'student'))
            ->exists();

        if ($hasTeacher && $hasStudent) {
            return false;
        }

        $incompatibleRole = match ($user->role) {
            'teacher' => 'student',
            'student' => 'teacher',
            default => null,
        };

        if ($incompatibleRole === null) {
            return true;
        }

        return ! $this->participants()
            ->where('status', 'approved')
            ->whereHas('user', fn ($participant) => $participant->where('role', $incompatibleRole))
            ->exists();
    }

    /**
     * Search using the site-wide rules in App\Support\Search: title, description, location, host, and category (in any language)
     */
    public function scopeSearch($query, ?string $keyword)
    {
        return Search::apply($query, $keyword, function ($query, string $like, string $word) {
            $categoryIds = Search::categoryIds($word);
            $query->where($this->qualifyColumn('title'), 'like', $like)
                ->orWhere($this->qualifyColumn('description'), 'like', $like)
                ->orWhere($this->qualifyColumn('location'), 'like', $like)
                ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', $like)->orWhere('username', 'like', $like))
                ->when($categoryIds !== [], fn ($query) => $query->orWhereHas('categories', fn ($category) => $category->whereIn('categories.id', $categoryIds)));
        });
    }

    /**
     * Events allowed in search suggestions and global search: published and visible events (also show the current user's drafts and private events)
     */
    public function scopeListedFor($query, ?User $user)
    {
        return $query->visibleTo($user)->where(function ($query) use ($user) {
            $query->where(fn ($query) => $query
                ->where($this->qualifyColumn('status'), 'published')
                ->where(function ($query) use ($user) {
                    // All users: visible to everyone
                    $query->where($this->qualifyColumn('visibility'), 'public');

                    if ($user) {
                        // Logged-in users: visible to signed-in users
                        $query->orWhere($this->qualifyColumn('visibility'), 'members')
                            // Followers only: visible to people who follow the host
                            ->orWhere(fn ($query) => $query
                                ->where($this->qualifyColumn('visibility'), 'followers')
                                ->whereIn($this->qualifyColumn('owner_id'), Follow::query()
                                    ->where('follower_id', $user->id)
                                    ->select('following_id')));
                    }
                }))
                ->when($user, fn ($query) => $query->orWhere($this->qualifyColumn('owner_id'), $user->id));
        });
    }

    // Show events outside communities to everyone; show community events only to people who can see that community
    // This keeps events in invite-only communities out of unrelated users' lists and detail pages.
    public function scopeVisibleTo($query, ?User $user)
    {
        return $query->where(function ($query) use ($user) {
            $query->whereNull($this->qualifyColumn('community_id'))
                ->orWhereHas('community', fn ($query) => $query->visibleTo($user));
        });
    }

    public function isVisibleTo(?User $user): bool
    {
        return ! $this->community_id || (bool) $this->community?->isVisibleTo($user);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'event_categories')->using(EventCategory::class);
    }

    public function getCategoryNamesAttribute(): string
    {
        return $this->categories->pluck('localized_name')->implode(', ');
    }

    public function participants()
    {
        return $this->hasMany(EventParticipant::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'event_participants')
            ->withPivot(['status', 'requested_at', 'responded_at'])
            ->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(EventReview::class);
    }

    public function userReviews()
    {
        return $this->hasMany(UserReview::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    public function bookmarkedBy()
    {
        return $this->belongsToMany(User::class, 'bookmarks', 'event_id', 'user_id')->withPivot('created_at');
    }

    public function bookmarkedUsers()
    {
        return $this->belongsToMany(User::class, 'bookmarks', 'event_id', 'user_id')->withPivot('created_at');
    }

    public function translations()
    {
        return $this->morphMany(Translation::class, 'translatable');
    }

    public function getStatusLabelAttribute(): string
    {
        return LocalizedValue::status($this->status);
    }

    public function getVisibilityLabelAttribute(): string
    {
        return LocalizedValue::visibility($this->visibility);
    }

    // 言語は "en,ja" のようにカンマ区切りで入っている
    public function getLanguagesAttribute(): array
    {
        return array_values(array_filter(explode(',', (string) $this->language)));
    }

    public function getLanguageLabelAttribute(): string
    {
        return collect($this->languages)
            ->map(fn (string $code) => LocalizedValue::language($code))
            ->implode(', ');
    }

    public function getApprovalLabelAttribute(): string
    {
        return LocalizedValue::approval($this->approval_required);
    }

    /////////////////    Event Page - Change badge color of join_till. /////////////
    public function getJoinTillBadgeAttribute(): array
    {
        if (!$this->join_till) {
            return [
                'label' => '-',
                'class' => 'status-closed',
            ];
        }

        $today = Carbon::today(config('app.timezone'));
        $joinTill = Carbon::parse($this->join_till)->startOfDay();

        // regester closed
        if ($joinTill->lt($today)) {
            return [
                'label' => __('Registration closed'),
                'class' => 'status-closed',
            ];
        }

        $daysLeft = $today->diffInDays($joinTill);

        // Today
        if ($daysLeft <= 0) {
            return [
                'label' => __('Today'),
                'class' => 'status-today',
            ];
        }

        // 1~3 days left
        if ($daysLeft <= 3) {
            return [
                'label' => __(':count days left', ['count' => $daysLeft]),
                'class' => 'status-urgent',
            ];
        }

        // 4~7 days left
        if ($daysLeft <= 7) {
            return [
                'label' => __(':count days left', ['count' => $daysLeft]),
                'class' => 'status-info',
            ];
        }

        // after 8 days left
        $localizedDate = \App\Support\LocalizedValue::dateTime($joinTill, 'date');

        return [
            'label' => $localizedDate,
            'class' => 'status-info',
        ];
    }
}
