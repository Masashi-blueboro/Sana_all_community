<?php

namespace App\Http\Controllers;

use App\Models\Follow;
use App\Models\Event;
use App\Models\EventReview;
use App\Models\UserReview;
use App\Models\User;
use App\Models\UserBlock;
use App\Rules\PhoneNumber;
use App\Services\ProfileImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    private $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function show(Request $request, $id)
    {
        $isOwnProfile = (int) Auth::id() === (int) $id;
        $activeTab = $request->query('tab', 'event');
        $activeTab = $activeTab === 'profile' ? 'feed' : $activeTab;
        if (!in_array($activeTab, ['feed', 'event', 'review', 'community', 'bookmark', 'history'], true)) {
            $activeTab = 'event';
        }
        if (!$isOwnProfile && in_array($activeTab, ['feed', 'bookmark', 'history'], true)) {
            return redirect()->route('profile.show', ['id' => Auth::id(), 'tab' => $activeTab]);
        }
        $user = $this->user->with('profile')->withCount([
            'attendingEvents' => fn ($query) => $query->whereIn('event_participants.status', ['approved', 'pending']),
            'eventsOwned' => function ($query) use ($id) {
                $query->visibleTo(Auth::user());
                if ((int) Auth::id() !== (int) $id) {
                    $query->where('visibility', 'public')->where('status', 'published');
                }
            },
            'followers', 'following',
        ])->findOrFail($id);
        $profileNow = now();
        $eventFilter = $request->query('event_filter', 'all');
        $allowedEventFilters = $isOwnProfile ? ['all', 'upcoming', 'past', 'draft'] : ['all', 'upcoming', 'past'];
        if (!in_array($eventFilter, $allowedEventFilters, true)) {
            $eventFilter = 'all';
        }
        // Hide events in invite-only communities from profiles of users who cannot see those communities
        $events = $user->eventsOwned()
            ->visibleTo(Auth::user())
            ->with('categories')
            ->withExists(['bookmarkedBy as is_bookmarked' => fn ($query) => $query->where('users.id', Auth::id())])
            ->when(Auth::id() !== $user->id, function ($query) {
                $query->where('visibility', 'public')->where('status', 'published');
            })
            ->when($eventFilter === 'draft', fn ($query) => $query->where('status', 'draft'))
            ->when(in_array($eventFilter, ['upcoming', 'past'], true), fn ($query) => $query
                ->where('status', 'published')->where('end_at', $eventFilter === 'upcoming' ? '>=' : '<', $profileNow))
            ->when($eventFilter === 'upcoming', fn ($query) => $query->orderBy('start_at'))
            ->latest()
            ->orderByDesc('id')
            ->get();
        $reviewType = $request->query('review_type', 'event');
        if (!in_array($reviewType, ['event', 'host', 'written'], true)) {
            $reviewType = 'event';
        }
        abort_if($activeTab === 'review' && $reviewType === 'written' && !$isOwnProfile, 403);
        $writtenType = $request->query('written_type', 'all');
        if (!in_array($writtenType, ['all', 'event', 'host'], true)) {
            $writtenType = 'all';
        }
        $writtenReviews = null;
        if ($activeTab === 'review' && $reviewType === 'written') {
            $eventQuery = EventReview::query()->where('user_id', Auth::id())
                ->select(['id', 'event_id', 'rating', 'comment', 'created_at'])->selectRaw("'event' as review_kind");
            $hostQuery = UserReview::query()->where('user_id', Auth::id())
                ->select(['id', 'event_id', 'rating', 'comment', 'created_at'])->selectRaw("'host' as review_kind");
            $writtenReviews = DB::query()->fromSub($eventQuery->toBase()->unionAll($hostQuery->toBase()), 'written_reviews')
                ->when($writtenType !== 'all', fn ($query) => $query->where('review_kind', $writtenType))
                ->orderByDesc('created_at')->orderByDesc('id')->orderBy('review_kind')
                ->paginate(10, ['*'], 'written_reviews_page')
                ->appends(['tab' => 'review', 'review_type' => 'written', 'written_type' => $writtenType]);
            $reviewEvents = Event::with('owner')->whereIn('id', $writtenReviews->pluck('event_id'))->get()->keyBy('id');
            $writtenReviews->getCollection()->each(function ($review) use ($reviewEvents) {
                $review->event = $reviewEvents->get($review->event_id);
            });
        }
        $eventReviews = null;
        $hostReviews = null;
        $visibleHostedEvent = function ($query) use ($user, $isOwnProfile) {
            // Do not aggregate or show ratings for events in invite-only communities to users who cannot see them
            $query->where('owner_id', $user->id)->visibleTo(Auth::user());
            if (!$isOwnProfile) {
                $query->where('visibility', 'public')->where('status', 'published');
            }
        };
        $hostRatingSummary = UserReview::query()
            ->whereHas('event', $visibleHostedEvent)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();
        if ($activeTab === 'review' && $reviewType !== 'written') {
            $eventReviews = EventReview::query()
                ->whereHas('event', $visibleHostedEvent)
                ->with(['user', 'event'])
                ->latest()->orderByDesc('id')
                ->paginate(10, ['*'], 'event_reviews_page')
                ->appends(['tab' => 'review', 'review_type' => 'event']);
            $hostReviews = UserReview::query()
                ->whereHas('event', $visibleHostedEvent)
                ->with(['user', 'event'])
                ->latest()->orderByDesc('id')
                ->paginate(10, ['*'], 'host_reviews_page')
                ->appends(['tab' => 'review', 'review_type' => 'host']);
        }

        $isBlockedByViewer = Auth::check()
            && Auth::id() !== $user->id
            && UserBlock::query()
                ->active()
                ->where('user_id', $user->id)
                ->where('blocked_by', Auth::id())
                ->exists();

        $bookmarkFilter = $request->query('bookmark_filter', 'upcoming');
        if (!in_array($bookmarkFilter, ['upcoming', 'all'], true)) {
            $bookmarkFilter = 'upcoming';
        }
        $bookmarkSort = $request->query('bookmark_sort', 'saved');
        if (!in_array($bookmarkSort, ['saved', 'nearest'], true)) {
            $bookmarkSort = 'saved';
        }
        $bookmarkedEvents = Auth::id() === $user->id
            ? $user->bookmarkedEvents()
                ->visibleTo(Auth::user())
                ->with('categories')
                ->when($bookmarkFilter === 'upcoming', fn ($query) => $query->where('events.end_at', '>=', $profileNow))
                ->when($bookmarkSort === 'nearest', fn ($query) => $query
                    ->orderByRaw('CASE WHEN events.start_at >= ? THEN 0 ELSE 1 END', [$profileNow])
                    ->orderByRaw('CASE WHEN events.start_at >= ? THEN events.start_at END ASC', [$profileNow])
                    ->orderByRaw('CASE WHEN events.start_at < ? THEN events.start_at END DESC', [$profileNow]))
                ->orderByPivot('created_at', 'desc')
                ->orderByDesc('events.id')
                ->paginate(12, ['events.*'], 'bookmarks_page')
                ->appends(['tab' => 'bookmark', 'bookmark_filter' => $bookmarkFilter, 'bookmark_sort' => $bookmarkSort])
            : null;

        $historyFilter = $request->query('history_filter', 'upcoming');
        if (!in_array($historyFilter, ['all', 'upcoming', 'pending', 'past'], true)) {
            $historyFilter = 'upcoming';
        }
        $historySort = $request->query('history_sort', 'nearest');
        if (!in_array($historySort, ['nearest', 'newest', 'oldest'], true)) {
            $historySort = 'nearest';
        }
        $historyNow = now();
        $historyEvents = Auth::id() === $user->id
            ? $user->attendingEvents()
                ->wherePivotIn('status', ['approved', 'pending'])
                ->with('categories')
                ->withExists(['bookmarkedBy as is_bookmarked' => fn ($query) => $query->where('users.id', Auth::id())])
                ->when($historyFilter === 'pending', fn ($query) => $query->where('event_participants.status', 'pending'))
                ->when(in_array($historyFilter, ['upcoming', 'past'], true), function ($query) use ($historyFilter, $historyNow) {
                    $query->where('event_participants.status', 'approved')
                        ->where('events.end_at', $historyFilter === 'upcoming' ? '>=' : '<', $historyNow);
                })
                ->when($historySort === 'nearest', fn ($query) => $query
                    ->orderByRaw('CASE WHEN events.start_at >= ? THEN 0 ELSE 1 END', [$historyNow])
                    ->orderByRaw('CASE WHEN events.start_at >= ? THEN events.start_at END ASC', [$historyNow])
                    ->orderByRaw('CASE WHEN events.start_at < ? THEN events.start_at END DESC', [$historyNow]))
                ->when($historySort !== 'nearest', fn ($query) => $query->orderBy('events.start_at', $historySort === 'newest' ? 'desc' : 'asc'))
                ->orderBy('events.id', $historySort === 'oldest' ? 'asc' : 'desc')
                ->paginate(12, ['events.*'], 'history_page')
                ->appends(['tab' => 'history', 'history_filter' => $historyFilter, 'history_sort' => $historySort])
            : null;

        $joinedCommunities = $user->communities()
            ->wherePivot('status', 'approved')
            ->when(Auth::id() !== $user->id, fn ($query) => $query->where('communities.visibility', 'public'))
            ->orderByPivot('joined_at', 'desc')
            ->orderByDesc('communities.id')
            ->paginate(12, ['communities.*'], 'communities_page')
            ->appends(['tab' => 'community']);

        $isFollowing = Auth::check() && Follow::where('follower_id', Auth::id())
            ->where('following_id', $user->id)
            ->exists();
        $followingEvents = Event::query()
            ->visibleTo(Auth::user())
            ->whereIn('owner_id', Follow::query()
                ->where('follower_id', Auth::id())
                ->whereIn('following_id', User::query()->interactableWith(Auth::user())->select('users.id'))
                ->select('following_id'))
            ->where('visibility', 'public')
            ->where('status', 'published')
            ->with(['owner.profile', 'categories'])
            ->withExists(['bookmarkedBy as is_bookmarked' => fn ($query) => $query->where('users.id', Auth::id())])
            ->latest()
            ->orderByDesc('id')
            ->paginate(12, ['events.*'], 'following_posts_page')
            ->appends(['tab' => 'feed']);
        $followBlocked = Auth::id() !== $user->id
            && UserBlock::blocksEitherWay(Auth::id(), $user->id);
        $connectionType = $request->query('connections');
        $connectionSearch = $request->validate(['connection_search' => 'nullable|string|max:100'])['connection_search'] ?? '';
        $connectionQuery = match ($connectionType) {
            'followers', 'following' => $user->{$connectionType}(),
            'people' => User::query()->where('users.id', '!=', Auth::id())
                ->whereNotIn('users.id', UserBlock::active()->where('blocked_by', Auth::id())->select('user_id'))
                ->whereNotIn('users.id', UserBlock::active()->where('user_id', Auth::id())->select('blocked_by')),
            default => null,
        };
        $connections = $connectionQuery
            ? $connectionQuery->interactableWith(Auth::user())->with('profile')
                ->when($connectionSearch !== '', fn ($query) => $query->where(function ($query) use ($connectionSearch) {
                    $query->where('users.name', 'like', '%'.$connectionSearch.'%')
                        ->orWhere('users.username', 'like', '%'.$connectionSearch.'%');
                }))
                ->orderBy('users.name')->orderBy('users.id')
                ->paginate(20, ['users.*'], 'connections_page')
                ->appends(['connections' => $connectionType, 'connection_search' => $connectionSearch, 'tab' => $activeTab])
            : null;
        if ($connections !== null) {
            if ($connections->currentPage() > $connections->lastPage()) {
                return redirect()->route('profile.show', [
                    'id' => $user->id, 'tab' => $activeTab, 'connections' => $connectionType,
                    'connection_search' => $connectionSearch, 'connections_page' => $connections->lastPage(),
                ]);
            }
            $ids = $connections->getCollection()->pluck('id');
            $followingIds = Follow::where('follower_id', Auth::id())->whereIn('following_id', $ids)->pluck('following_id')->all();
            $followerIds = Follow::where('following_id', Auth::id())->whereIn('follower_id', $ids)->pluck('follower_id')->all();
            $connections->getCollection()->each(function ($person) use ($followingIds, $followerIds) {
                $person->followed_by_viewer = in_array($person->id, $followingIds);
                $person->follows_viewer = in_array($person->id, $followerIds);
            });
        }
        $connectionBlockedIds = UserBlock::query()->active()
            ->where(fn ($query) => $query->where('blocked_by', Auth::id())->orWhere('user_id', Auth::id()))
            ->get()->map(fn ($block) => (int) $block->blocked_by === (int) Auth::id() ? (int) $block->user_id : (int) $block->blocked_by)->all();
        $canInteractWithProfile = Auth::check() && Auth::user()->canInteractWith($user);

        return view('profile.show', compact('writtenType', 'writtenReviews', 'eventFilter', 'bookmarkFilter', 'bookmarkSort', 'historyFilter', 'historySort', 'historyNow', 'hostRatingSummary', 'user', 'events', 'eventReviews', 'hostReviews', 'reviewType', 'isBlockedByViewer', 'bookmarkedEvents', 'historyEvents',
            'isFollowing', 'followBlocked', 'canInteractWithProfile', 'connectionType', 'connections', 'joinedCommunities', 'followingEvents', 'activeTab', 'connectionSearch', 'connectionBlockedIds'));

    }

    public function follow(Request $request, User $user)
    {
        abort_if($request->user()->id === $user->id, 403, 'You cannot follow yourself.');
        abort_unless(
            $request->user()->canInteractWith($user),
            403,
            __('Interactions between teachers and students are disabled.')
        );
        abort_if(UserBlock::blocksEitherWay($request->user()->id, $user->id), 403,
            'You cannot follow a blocked user.');

        Follow::firstOrCreate([
            'follower_id' => $request->user()->id,
            'following_id' => $user->id,
        ], ['created_at' => now()]);

        return $this->followReturn($request, $user)->with('success', __('You are now following this user.'));
    }

    public function unfollow(Request $request, User $user)
    {
        $request->user()->following()->detach($user->id);

        return $this->followReturn($request, $user)->with('success', __('You unfollowed this user.'));
    }

    private function followReturn(Request $request, User $user)
    {
        if ($request->filled('connections_owner')) {
            $data = $request->validate([
                'connections_owner' => 'required|integer|exists:users,id',
                'connections' => 'required|in:followers,following,people',
                'connection_search' => 'nullable|string|max:100',
                'connections_page' => 'nullable|integer|min:1',
                'tab' => 'nullable|in:event,review,community,bookmark,history,feed',
            ]);
            $id = $data['connections_owner'];
            unset($data['connections_owner']);
            return redirect()->route('profile.show', ['id' => $id] + $data);
        }

        return redirect()->route('profile.show', $user->id);
    }

    public function edit(Request $request)
    {
        $user = $this->user->with('profile')->withCount([
            'attendingEvents', 'eventsOwned', 'followers', 'following',
        ])->findOrFail(Auth::id());

        if ($request->query('tab') === 'blocked') {
            $blockedUsers = $user->blocksMade()->active()
                ->whereHas('user')
                ->with('user.profile')
                ->orderByDesc('blocked_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->appends(['tab' => 'blocked']);

            return view('profile.blocked', compact('user', 'blockedUsers'));
        }

        return view('profile.edit')->with('user', $user);
    }

    private function imageRules(Request $request): array
    {
        return [
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:6144', Rule::prohibitedIf($request->boolean('remove_avatar'))],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:6144', Rule::prohibitedIf($request->boolean('remove_cover_image'))],
            'remove_avatar' => 'sometimes|boolean',
            'remove_cover_image' => 'sometimes|boolean',
            'avatar_crop' => 'sometimes|array:x,y,zoom',
            'avatar_crop.x' => 'required_with:avatar_crop|numeric|between:0,100',
            'avatar_crop.y' => 'required_with:avatar_crop|numeric|between:0,100',
            'avatar_crop.zoom' => 'required_with:avatar_crop|numeric|between:1,3',
            'cover_image_crop' => 'sometimes|array:x,y,zoom',
            'cover_image_crop.x' => 'required_with:cover_image_crop|numeric|between:0,100',
            'cover_image_crop.y' => 'required_with:cover_image_crop|numeric|between:0,100',
            'cover_image_crop.zoom' => 'required_with:cover_image_crop|numeric|between:1,3',
        ];
    }

    public function updateImage(Request $request, string $field, ProfileImages $images)
    {
        abort_unless(in_array($field, ['avatar', 'cover_image'], true), 404);
        $rules = array_filter($this->imageRules($request), fn ($key) =>
            $key === $field || $key === 'remove_'.$field || str_starts_with($key, $field.'_crop'), ARRAY_FILTER_USE_KEY);
        $validated = $request->validate($rules);

        try {
            $profile = DB::transaction(function () use ($validated, $images) {
                $profile = $this->user->findOrFail(Auth::id())->profile()->firstOrCreate([]);
                $images->apply($profile, $validated);
                $profile->save();

                return $profile;
            });
        } catch (\Throwable $error) {
            $images->discardNewFiles();
            throw $error;
        }
        $images->deleteObsoleteFiles();

        $imageUrl = fn ($path) => $path
            ? (str_starts_with($path, 'https://') || str_starts_with($path, 'http://') ? $path : asset('storage/'.$path))
            : null;

        return response()->json([
            'url' => $imageUrl($profile->$field),
            'source' => $imageUrl($profile->{$field.'_original'}),
        ]);
    }

    public function update(Request $request, ProfileImages $images)
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();
        if ($request->hasAny(['birthday_year', 'birthday_month', 'birthday_day'])) {
            $parts = $request->validate([
                'birthday_year' => 'nullable|required_with:birthday_month,birthday_day|integer|min:1|max:9999',
                'birthday_month' => 'nullable|required_with:birthday_year,birthday_day|integer|min:1|max:12',
                'birthday_day' => 'nullable|required_with:birthday_year,birthday_month|integer|min:1|max:31',
            ]);
            $request->merge(['birthday' => empty($parts['birthday_year']) ? null : sprintf(
                '%04d-%02d-%02d', $parts['birthday_year'], $parts['birthday_month'], $parts['birthday_day']
            )]);
        }

        $validated = $request->validate([
            'name' => 'required|string|min:1|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore(Auth::id())],
            'preferred_language' => ['required', Rule::in(array_keys(config('app.supported_locales')))],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore(Auth::id()),
            ],
            'phone_number' => [
                Rule::requiredIf(fn () => $request->boolean('allow_phone_lookup')
                    && ! filled($request->input('phone_number', $currentUser->phone_number))),
                'nullable',
                'string',
                'max:32',
                new PhoneNumber(),
            ],
            'allow_email_lookup' => 'sometimes|required|boolean',
            'allow_phone_lookup' => 'sometimes|required|boolean',

            ...$this->imageRules($request),
            'bio' => 'nullable|string|max:300',
            'region' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'gender' => 'nullable|in:male,female,other',
            'birthday' => 'nullable|date|before_or_equal:today',
            'occupation' => 'nullable|string|max:100',
            'show_location' => 'sometimes|required|boolean',
            'show_occupation' => 'sometimes|required|boolean',
        ]);

        try {
            DB::transaction(function () use ($validated, $images) {
                $user = $this->user->findOrFail(Auth::id());
                $user->name = $validated['name'];
                $user->email = mb_strtolower(trim($validated['email'] ?? $user->email));
                $user->username = $validated['username'];
                $user->preferred_language = $validated['preferred_language'];
                if (array_key_exists('phone_number', $validated)) {
                    $user->phone_number = filled($validated['phone_number']) ? trim($validated['phone_number']) : null;
                    $user->phone_number_normalized = PhoneNumber::normalize($user->phone_number);
                }
                foreach (['allow_email_lookup', 'allow_phone_lookup'] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $user->$field = (bool) $validated[$field];
                    }
                }
                if ($user->phone_number_normalized === null) {
                    $user->allow_phone_lookup = false;
                }
                $user->save();

                $profile = $user->profile()->firstOrCreate([]);
                $profile->bio = $validated['bio'] ?? null;
                $profile->country = $validated['country'] ?? null;
                foreach (['region', 'gender', 'birthday', 'occupation', 'show_location', 'show_occupation'] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $profile->$field = $validated[$field];
                    }
                }
                if (array_key_exists('birthday', $validated)) {
                    $profile->age = $profile->birthday?->age;
                }
                $images->apply($profile, $validated);
                $profile->save();
            });
        } catch (\Throwable $error) {
            $images->discardNewFiles();
            throw $error;
        }
        $images->deleteObsoleteFiles();

        return redirect()
            ->route('profile.show', Auth::id())
            ->with('success', __('Profile updated successfully.'));
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => __('Current password is incorrect.'),
        ]);

        $user = Auth::user();
        $user->password = $validated['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate();

        return back()->with('password_status', __('Password changed successfully.'));
    }
}
