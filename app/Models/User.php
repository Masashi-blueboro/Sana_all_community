<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\LocalizedValue;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Profile;
use App\Models\Help;
use App\Models\HelpApplication;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLES = ['admin', 'staff', 'teacher', 'student', 'user'];

    public function canInteractWith(self $user): bool
    {
        return ! in_array([$this->role, $user->role], [
            ['student', 'teacher'],
            ['teacher', 'student'],
        ], true);
    }

    public function canDirectMessageWith(self $user): bool
    {
        return $this->canInteractWith($user);
    }

    public function scopeInteractableWith($query, self $user)
    {
        $roleColumn = $query->getModel()->qualifyColumn('role');

        return match ($user->role) {
            'teacher' => $query->where($roleColumn, '!=', 'student'),
            'student' => $query->where($roleColumn, '!=', 'teacher'),
            default => $query,
        };
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone_number',
        'phone_number_normalized',
        'password',
        'role',
        'status',
        'preferred_language',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email',
        'phone_number',
        'phone_number_normalized',
        'allow_email_lookup',
        'allow_phone_lookup',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'allow_email_lookup' => 'boolean',
            'allow_phone_lookup' => 'boolean',
        ];
    }

    /**
     * Search using the site-wide rules in App\Support\Search: name and username (with or without @)
     */
    public function scopeSearch($query, ?string $keyword)
    {
        return \App\Support\Search::apply($query, $keyword, function ($query, string $like, string $word) {
            $username = '%'.ltrim($word, '@').'%';
            $query->where($this->qualifyColumn('name'), 'like', $like)
                ->orWhere($this->qualifyColumn('username'), 'like', $username);
        });
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function blocks()
    {
        return $this->hasMany(UserBlock::class);
    }

    public function blocksMade()
    {
        return $this->hasMany(UserBlock::class, 'blocked_by');
    }

    public function communitiesOwned()
    {
        return $this->hasMany(Community::class, 'owner_id');
    }

    public function communityMemberships()
    {
        return $this->hasMany(CommunityMember::class);
    }

    public function communities()
    {
        return $this->belongsToMany(Community::class, 'community_members')
            ->withPivot(['role', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function getPreferredLanguageLabelAttribute(): string
    {
        return LocalizedValue::language($this->preferred_language);
    }

    public function eventsOwned()
    {
        return $this->hasMany(Event::class, 'owner_id');
    }

    public function eventParticipations()
    {
        return $this->hasMany(EventParticipant::class);
    }

    public function attendingEvents()
    {
        return $this->belongsToMany(Event::class, 'event_participants')
            ->withPivot(['status', 'requested_at', 'responded_at'])
            ->withTimestamps();
    }

    public function eventReviews()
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

    public function followers()
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id');
    }

    public function following()
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id');
    }

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    public function bookmarkedEvents()
    {
        return $this->belongsToMany(Event::class, 'bookmarks', 'user_id', 'event_id')->withPivot('created_at');
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function unreadAlertCount(): int
    {
        return $this->userNotifications()->whereNull('read_at')->count()
            + Message::query()->where('receiver_id', $this->id)->whereNull('read_at')->count();
    }

    public function helps()
    {
        return $this->hasMany(Help::class, 'user_id');
    }

    public function helpApplications()
    {
        return $this->hasMany(HelpApplication::class, 'user_id');
    }

    public function helpBookmarks()
    {
        return $this->hasMany(HelpBookmark::class);
    }

    public function bookmarkedHelps()
    {
        return $this->belongsToMany(
            Help::class,
            'help_bookmarks',
            'user_id',
            'help_id'
        )->withTimestamps();
    }
}
