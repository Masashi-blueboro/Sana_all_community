<?php

namespace App\Models;

use App\Support\LocalizedValue;
use App\Support\Search;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Community extends Model
{
    use SoftDeletes;

    // Categories used by the creation form and list filters
    public const CATEGORIES = ['Creative', 'Technology', 'Outdoors', 'Learning', 'Wellness', 'Other'];

    private const LOCALIZED_CATEGORIES = [
        'ja' => ['Creative' => 'クリエイティブ', 'Technology' => 'テクノロジー', 'Outdoors' => 'アウトドア', 'Learning' => '学習', 'Wellness' => 'ウェルネス', 'Other' => 'その他'],
        'es' => ['Creative' => 'Creatividad', 'Technology' => 'Tecnología', 'Outdoors' => 'Aire libre', 'Learning' => 'Aprendizaje', 'Wellness' => 'Bienestar', 'Other' => 'Otros'],
        'pt' => ['Creative' => 'Criatividade', 'Technology' => 'Tecnologia', 'Outdoors' => 'Ar livre', 'Learning' => 'Aprendizagem', 'Wellness' => 'Bem-estar', 'Other' => 'Outro'],
        'ru' => ['Creative' => 'Творчество', 'Technology' => 'Технологии', 'Outdoors' => 'Активный отдых', 'Learning' => 'Обучение', 'Wellness' => 'Здоровье', 'Other' => 'Другое'],
        'ar' => ['Creative' => 'الإبداع', 'Technology' => 'التقنية', 'Outdoors' => 'الأنشطة الخارجية', 'Learning' => 'التعلم', 'Wellness' => 'العافية', 'Other' => 'أخرى'],
        'ko' => ['Creative' => '창작', 'Technology' => '기술', 'Outdoors' => '야외 활동', 'Learning' => '학습', 'Wellness' => '웰니스', 'Other' => '기타'],
        'zh' => ['Creative' => '创意', 'Technology' => '科技', 'Outdoors' => '户外', 'Learning' => '学习', 'Wellness' => '健康', 'Other' => '其他'],
        'vi' => ['Creative' => 'Sáng tạo', 'Technology' => 'Công nghệ', 'Outdoors' => 'Ngoài trời', 'Learning' => 'Học tập', 'Wellness' => 'Sức khỏe', 'Other' => 'Khác'],
        'th' => ['Creative' => 'สร้างสรรค์', 'Technology' => 'เทคโนโลยี', 'Outdoors' => 'กิจกรรมกลางแจ้ง', 'Learning' => 'การเรียนรู้', 'Wellness' => 'สุขภาพ', 'Other' => 'อื่นๆ'],
    ];

    protected $fillable = [
        'owner_id', 'name', 'description', 'category', 'location', 'guidelines',
        'image', 'image_crop', 'icon', 'icon_crop', 'visibility', 'language',
    ];

    protected $casts = [
        'image_crop' => 'array',
        'icon_crop' => 'array',
    ];

    /**
     * Cover image display style using the position and zoom set on the create/edit form; used in the <img> style.
     * Matches Event::imageStyle: fit the entire photo inside the frame (contain), then position and zoom it.
     * Returns null when no adjustment has been made (show the entire photo as before).
     */
    public function imageStyle(): ?string
    {
        return self::cropStyle($this->image_crop);
    }

    /**
     * Icon display style (same as the cover image); returns null when no adjustment has been made.
     */
    public function iconStyle(): ?string
    {
        return self::cropStyle($this->icon_crop);
    }

    private static function cropStyle(?array $crop): ?string
    {
        if (empty($crop['zoom'])) {
            return null;
        }

        $zoom = (float) ($crop['zoom'] ?? 1);
        $x = (float) ($crop['x'] ?? 50);
        $y = (float) ($crop['y'] ?? 50);

        return "object-fit: contain; object-position: {$x}% {$y}%; "
            ."transform: scale({$zoom}); transform-origin: {$x}% {$y}%;";
    }

    public static function getLocalizedCategoryName(?string $category): string
    {
        if ($category === null || $category === '') {
            return '';
        }

        return self::LOCALIZED_CATEGORIES[app()->getLocale()][$category]
            ?? __($category);
    }

    /**
     * Search using the site-wide rules in App\Support\Search: name, description, location, category, and organizer (owner).
     * Categories are stored in English, so they can be found by their display names in any language.
     */
    public function scopeSearch($query, ?string $keyword)
    {
        return Search::apply($query, $keyword, function ($query, string $like, string $word) {
            $categories = Search::communityCategories($word);
            // As with events, organizers can be found by name or username (with or without @)
            $username = '%'.ltrim($word, '@').'%';
            $query->where($this->qualifyColumn('name'), 'like', $like)
                ->orWhere($this->qualifyColumn('description'), 'like', $like)
                ->orWhere($this->qualifyColumn('location'), 'like', $like)
                ->orWhere($this->qualifyColumn('category'), 'like', $like)
                ->when($categories !== [], fn ($query) => $query->orWhereIn($this->qualifyColumn('category'), $categories))
                ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', $like)->orWhere('username', 'like', $username));
        });
    }

    /**
     * Category display names in each language, defined in the code (for example, Creative → its localized label)
     */
    public static function localizedCategoryNames(string $category): array
    {
        return array_values(array_filter(array_map(
            fn (array $names) => $names[$category] ?? null,
            self::LOCALIZED_CATEGORIES,
        )));
    }

    public function getLocalizedCategoryAttribute(): string
    {
        return self::getLocalizedCategoryName($this->category);
    }

    public function getVisibilityLabelAttribute(): string
    {
        return LocalizedValue::visibility($this->visibility);
    }

    public function getLanguageLabelAttribute(): string
    {
        return LocalizedValue::language($this->language);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function memberships()
    {
        return $this->hasMany(CommunityMember::class);
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'community_members')
            ->withPivot(['role', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function messages()
    {
        return $this->hasMany(CommunityMessage::class);
    }

    public function chatReads()
    {
        return $this->hasMany(CommunityChatRead::class);
    }

    // Count unread messages from other people
    public function unreadMessagesCountFor(User $user): int
    {
        return $this->unreadMessages($user)->count();
    }

    // Names of people who sent unread messages, ordered by most recent message
    public function unreadSenderNamesFor(User $user): array
    {
        return $this->unreadMessages($user)
            ->with('user:id,name,username')
            ->select('user_id')
            ->selectRaw('MAX(id) as latest_id')
            ->groupBy('user_id')
            ->orderByDesc('latest_id')
            ->get()
            ->map(fn (CommunityMessage $message) => $message->senderName())
            ->all();
    }

    private function unreadMessages(User $user)
    {
        $lastReadId = $this->chatReads()->where('user_id', $user->id)->value('last_read_message_id') ?? 0;

        return $this->messages()
            ->where('id', '>', $lastReadId)
            ->where('user_id', '!=', $user->id);
    }

    // Show invite-only (private) communities only to their owners, members, and invitees
    public function scopeVisibleTo($query, ?User $user)
    {
        return $query->where(function ($query) use ($user) {
            $query->where('visibility', '!=', 'private');
            if ($user) {
                $query->orWhere('owner_id', $user->id)
                    ->orWhereHas('memberships', fn ($query) => $query
                        ->where('user_id', $user->id)
                        ->whereIn('status', ['approved', 'invited']));
            }
        });
    }

    public function scopeInteractableWithMembers($query, User $user)
    {
        $query->where(function ($communities) {
            $communities->where(function ($communities) {
                $communities->whereHas('owner', fn ($owner) => $owner->where('role', '!=', 'teacher'))
                    ->whereDoesntHave('memberships', fn ($memberships) => $memberships
                        ->where('status', 'approved')
                        ->whereHas('user', fn ($member) => $member->where('role', 'teacher')));
            })->orWhere(function ($communities) {
                $communities->whereHas('owner', fn ($owner) => $owner->where('role', '!=', 'student'))
                    ->whereDoesntHave('memberships', fn ($memberships) => $memberships
                        ->where('status', 'approved')
                        ->whereHas('user', fn ($member) => $member->where('role', 'student')));
            });
        });

        $incompatibleRole = match ($user->role) {
            'teacher' => 'student',
            'student' => 'teacher',
            default => null,
        };

        if ($incompatibleRole === null) {
            return $query;
        }

        return $query
            ->whereHas('owner', fn ($owner) => $owner->where('role', '!=', $incompatibleRole))
            ->whereDoesntHave('memberships', fn ($memberships) => $memberships
                ->where('status', 'approved')
                ->whereHas('user', fn ($member) => $member->where('role', $incompatibleRole)));
    }

    public function canInteractWithMembers(User $user): bool
    {
        return static::query()
            ->interactableWithMembers($user)
            ->whereKey($this->getKey())
            ->exists();
    }

    public function isVisibleTo(?User $user): bool
    {
        if ($this->visibility !== 'private') {
            return true;
        }
        if (! $user) {
            return false;
        }

        return $this->owner_id === $user->id
            || $this->memberships()->where('user_id', $user->id)->whereIn('status', ['approved', 'invited'])->exists();
    }

    // Moderator: selected by the owner from approved members
    public function isModerator(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->memberships()
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('role', 'moderator')
            ->exists();
    }

    // The owner or a moderator can approve join requests and delete chat messages
    public function canManage(?User $user): bool
    {
        return $user !== null && ($this->owner_id === $user->id || $this->isModerator($user));
    }

    // People who receive join-request notifications (the owner and moderators)
    public function managerIds()
    {
        return $this->memberships()
            ->where('status', 'approved')
            ->where('role', 'moderator')
            ->pluck('user_id')
            ->push($this->owner_id)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    // The owner and approved members can use the chat
    public function hasMember(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->owner_id === $user->id
            || $this->memberships()->where('user_id', $user->id)->where('status', 'approved')->exists();
    }

    public function translations()
    {
        return $this->morphMany(Translation::class, 'translatable');
    }
}