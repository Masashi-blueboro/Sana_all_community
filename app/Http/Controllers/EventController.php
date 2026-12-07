<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Community;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventParticipant;
use App\Models\UserNotification;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\EventReview;
use App\Models\UserReview;
use App\Models\User;
use App\Jobs\NotifyEventParticipantsOnUpdateJob;

class EventController extends Controller
{
    public function index(Request $request)
    {
        // Do not show community events on the events page
        // Hide other users' drafts and private events (show the current user's events; same rule as search suggestions and global search)
        // Show cancelled events only to their host (and only if they have not ended)
        $query = Event::query()
            ->listedFor(Auth::user())
            ->whereNull('community_id')
            ->where(function ($visibilityQuery) {
                $visibilityQuery->where(function ($publicQuery) {
                    $publicQuery
                        ->where(function ($statusQuery) {
                            $statusQuery
                                ->whereNull('status')
                                ->orWhere('status', '!=', 'cancelled');
                        })
                        ->where('end_at', '>=', now());
                });

                if (Auth::check()) {
                    $visibilityQuery->orWhere(function ($ownerQuery) {
                        $ownerQuery
                            ->where('status', 'cancelled')
                            ->where('owner_id', Auth::id())
                            ->where('end_at', '>=', now());
                    });
                }
            });

        // get categories
        $categories = Category::query()
            ->orderBy('name')
            ->with(['translations' => fn($query) => $query->where('field', 'name')->where('target_language', app()->getLocale())])
            ->get()
            ->mapWithKeys(fn(Category $category): array => [$category->id => $category->localized_name]);

        // search keywords
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:100'],
            'event_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
        ]);

        $keyword = trim($validated['keyword'] ?? '');

        // Site-wide search rules (title, description, location, host, and category; all split terms must match)
        $query->when($keyword !== '', fn($query) => $query->search($keyword));

        // search categories
        $query->when(
            $request->filled('category') &&
                $request->input('category') !== 'all',
            function ($query) use ($request) {
                $query->whereHas('categories', function ($categoryQuery) use ($request) {
                    $categoryQuery->where(
                        is_numeric($request->input('category')) ? 'categories.id' : 'categories.name',
                        $request->input('category')
                    );
                });
            }
        );

        ///////////////////   My Event   /////////////////////
        if ($request->boolean('my_event')) {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            $query->where('owner_id', Auth::id());
        }

        ///////////////////   Bookmark / Registration Status   /////////////////////

        if (
            $request->boolean('bookmark') ||
            $request->boolean('registered') ||
            $request->boolean('confirmed')
        ) {
            if (!Auth::check()) {
                return redirect()->route('login');
            }
        }

        // Bookmark Event
        if ($request->boolean('bookmark')) {
            $query->whereIn(
                'id',
                Bookmark::query()
                    ->where('user_id', Auth::id())
                    ->select('event_id')
            );
        }

        // Waiting Approval Event
        elseif ($request->boolean('registered')) {
            $query->whereIn(
                'id',
                DB::table('event_participants')
                    ->where('user_id', Auth::id())
                    ->where('status', 'pending')
                    ->select('event_id')
            );
        }

        // After Required & No need approval
        elseif ($request->boolean('confirmed')) {
            $query->whereIn(
                'id',
                EventParticipant::query()
                    ->where('user_id', Auth::id())
                    ->where('status', 'approved')
                    ->select('event_id')
            );
        }

        ///////////////////   sort   /////////////////////////
        $allowedSorts = [
            'date_asc',
            'date_desc',
            'created_desc',
        ];

        if ($request->filled('sort')) {
            // If sort is present in the URL, use that value and save it in the session
            $sort = in_array($request->input('sort'), $allowedSorts, true)
                ? $request->input('sort')
                : 'date_asc';

            $request->session()->put('events.sort', $sort);
        } else {
            // If sort is absent from the URL, use the last saved value
            $sort = $request->session()->get('events.sort', 'date_asc');
        }

        match ($sort) {
            'date_desc' => $query->orderByDesc('start_at'),
            'created_desc' => $query->latest(),
            default => $query->orderBy('start_at'),
        };

        ////////////////////   Calendar   ////////////////////
        // get month and year that be displayed
        $displayMonth = $request->input('month', now()->format('Y-m'));
        $startOfMonth = Carbon::parse($displayMonth)->startOfMonth();
        $endOfMonth = Carbon::parse($displayMonth)->endOfMonth();

        $startDate = $startOfMonth->copy()->startOfWeek(Carbon::SUNDAY);
        $endDate = $endOfMonth->copy()->endOfWeek(Carbon::SATURDAY);

        $selectedEventDate = $validated['event_date'] ?? null;

        // Filter by the event dates selected on the calendar
        if ($selectedEventDate) {
            $query->whereDate('start_at', $selectedEventDate);
        }

        // Check each calendar day individually
        $period = CarbonPeriod::create($startDate, $endDate);
        $calendarDays = [];

        foreach ($period as $date) {
            $dateString = $date->format('Y-m-d');

            $calendarDays[] = [
                'date' => $dateString,
                'is_other_month' => $date->month !== $startOfMonth->month,
                'is_selected' => $selectedEventDate === $dateString,
            ];
        }

        //////////////////////////// Event /////////////////////////////
        if (Auth::check()) {
            $query->with([
                'participants' => function ($participantQuery) {
                    $participantQuery
                        ->where('user_id', Auth::id())
                        ->select([
                            'id',
                            'event_id',
                            'user_id',
                            'status',
                        ]);
                },
            ]);
        }

        $events = $query->with(['categories.translations'])->paginate(24)->withQueryString();

        $hasMyEvents = Auth::check() && Event::where('owner_id', Auth::id())->whereNull('community_id')->exists();

        // Get IDs of events currently displayed that the logged-in user has bookmarked
        $bookmarkedEventIds = collect();

        if (Auth::check()) {
            $bookmarkedEventIds = Bookmark::query()
                ->where('user_id', Auth::id())
                ->whereIn(
                    'event_id',
                    $events->getCollection()->pluck('id')
                )
                ->pluck('event_id')
                ->flip();
        }

        // Add display values
        $events->getCollection()->transform(function ($event) use ($bookmarkedEventIds) {
            $event->category_name = ucfirst($event->category);

            $event->status_label = $event->start_at->isToday()
                ? __('Today')
                : \App\Support\LocalizedValue::relativeTime($event->start_at);

            $event->status_color = 'blue';

            // Set the actual registration status here
            $event->is_bookmarked = $bookmarkedEventIds->has($event->id);

            $event->is_owner = Auth::check() && (int) $event->owner_id === (int) Auth::id();

            return $event;
        });

        return view('events.index', array_merge(
            [
                'events' => $events,
                'categories' => $categories,
                'sort' => $sort,
                'hasMyEvents' => $hasMyEvents,
                'calendarDays' => $calendarDays,
                'selectedEventDate' => $selectedEventDate,
            ],
            $this->calendarData()
        ));
    }

    public function show(Event $event)
    {
        $this->abortUnlessVisible($event);
        DB::table('category_views')->insert([
            'user_id'     => Auth::id(),
            'session_id'  => session()->getId(),
            'category_id' => $event->categories()->value('categories.id'),
            'created_at'  => now(),
        ]);
        $event->load(['owner', 'categories', 'comments.user', 'reviews.user', 'userReviews']);
        $canInteractWithEvent = Auth::check() && $event->canInteractWithParticipants(Auth::user());
        $myParticipation = null;
        if (Auth::check()) {
            $myParticipation = EventParticipant::where('event_id', $event->id)
                ->where('user_id', Auth::id())
                ->first();
        }
        $hostEventIds = Event::where('owner_id', $event->owner_id)->pluck('id');
        $hostRating = round((float) UserReview::whereIn('event_id', $hostEventIds)->avg('rating'), 1);
        $hostReviewCount = UserReview::whereIn('event_id', $hostEventIds)->count();


        return view('events.detail', array_merge(
            compact('event', 'myParticipation', 'hostRating', 'hostReviewCount', 'canInteractWithEvent'),
            $this->calendarData()
        ));
    }

    // When $community is set, create this as a community event (owner only)
    public function create(?Community $community = null)
    {
        abort_if($community && $community->owner_id !== Auth::id(), 403);

        $categories = Category::with(['translations' => fn($query) => $query->where('field', 'name')->where('target_language', app()->getLocale())])->get();

        return view('events.create', array_merge(compact('categories', 'community'), $this->calendarData()));
    }

    public function store(Request $request, ?Community $community = null)
    {
        abort_if($community && $community->owner_id !== Auth::id(), 403);

        $rules = [
            'title'             => 'required|string|max:60',
            'category_id'       => 'required|integer|exists:categories,id',
            'price'             => 'required|numeric|min:0',
            'fee_note'          => 'nullable|string|max:100',
            'start_at'          => 'required|date',
            'end_at'            => 'required|date|after_or_equal:start_at',
            'join_till'         => 'required|date|before_or_equal:start_at',
            'capacity'          => 'required|integer|min:1',
            'description'       => 'required|string',
            'location'          => 'required|string|max:60',
            'image'             => 'nullable|image|max:2048',
            'image_crop'        => 'nullable|array',
            'image_crop.zoom'   => 'nullable|numeric|min:1|max:10',
            'image_crop.x'      => 'nullable|numeric|min:0|max:100',
            'image_crop.y'      => 'nullable|numeric|min:0|max:100',
        ];

        // Community events use the table defaults instead of these three options
        if (! $community) {
            $rules += [
                'language'          => 'required|array|min:1',
                'language.*'        => [Rule::in(array_keys(config('app.supported_locales')))],
                'visibility'        => 'required|in:public,members,followers',
                'approval_required' => 'required|boolean',
            ];
        }

        $this->wrapLanguageInArray($request);
        $validated = $request->validate($rules);
        $this->joinLanguages($validated);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('events', 'public');
        }

        $validated['owner_id'] = Auth::id();
        $validated['community_id'] = $community?->id;

        $categoryId = $validated['category_id'];
        unset($validated['category_id']);

        $event = Event::create($validated);
        $event->categories()->attach($categoryId);

        if ($community) {
            $this->notifyCommunityMembersOfNewEvent($event, $community);

            return redirect()->route('community.show', $community->id);
        }

        return redirect()->route('events.show', $event);
    }

    private function notifyCommunityMembersOfNewEvent(Event $event, Community $community): void
    {
        $senderName = Auth::user()->username ?: 'Unknown user';

        $community->memberships()
            ->where('status', 'approved')
            ->whereHas('user', fn ($user) => $user->interactableWith(Auth::user()))
            ->pluck('user_id')
            ->push($community->owner_id)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn (int $id) => $id === (int) $event->owner_id)
            ->each(fn (int $userId) => UserNotification::create([
                'user_id' => $userId,
                'sender_name' => $senderName,
                'type' => 'event_created',
                'title' => 'New community event',
                'message' => "A new event '{$event->title}' was created in {$community->name}.",
                'related_type' => Event::class,
                'related_id' => $event->id,
            ]));
    }

    public function edit(Event $event)
    {
        if ($event->owner_id !== Auth::id()) {
            abort(403);
        }

        $categories = Category::with(['translations' => fn($query) => $query->where('field', 'name')->where('target_language', app()->getLocale())])->get();
        $selectedCategoryId = EventCategory::where('event_id', $event->id)->value('category_id');

        return view('events.edit', array_merge(compact('event', 'categories', 'selectedCategoryId'), $this->calendarData()));
    }

    public function update(Request $request, Event $event)
    {
        // Only the host can save changes
        if ($event->owner_id !== Auth::id()) {
            abort(403);
        }

        $this->wrapLanguageInArray($request);
        $validated = $request->validate([
            'title'             => 'required|string|max:60',
            'category_id'       => 'required|integer|exists:categories,id',
            'price'             => 'required|numeric|min:0',
            'fee_note'          => 'nullable|string|max:100',
            'start_at'          => 'required|date',
            'end_at'            => 'required|date|after_or_equal:start_at',
            'join_till'         => 'required|date|before_or_equal:start_at',
            'capacity'          => 'required|integer|min:1',
            'description'       => 'required|string',
            'location'          => 'required|string|max:60',
            'image'             => 'nullable|image|max:2048',
            'image_crop'        => 'nullable|array',
            'image_crop.zoom'   => 'nullable|numeric|min:1|max:10',
            'image_crop.x'      => 'nullable|numeric|min:0|max:100',
            'image_crop.y'      => 'nullable|numeric|min:0|max:100',
            'language'          => 'required|array|min:1',
            'language.*'        => [Rule::in(array_keys(config('app.supported_locales')))],
            'visibility'        => 'required|in:public,members,followers',
            'approval_required' => 'required|boolean',
        ]);

        if ($request->hasFile('image')) {
            if ($event->image) {
                Storage::disk('public')->delete($event->image);
            }
            $validated['image'] = $request->file('image')->store('events', 'public');
        }

        $this->joinLanguages($validated);

        $categoryId = $validated['category_id'];
        unset($validated['category_id']);

        $event->fill($validated);
        $changedFields = array_keys($event->getDirty());
        $event->save();
        $event->categories()->sync([$categoryId]);

        if ($changedFields !== []) {
            NotifyEventParticipantsOnUpdateJob::dispatch($event, $changedFields)->afterCommit();
        }
        return redirect()->route('events.show', $event);
    }

    // 言語は複数選べる（チェックボックス）。1つだけ文字で送られてきても配列として受け取る
    private function wrapLanguageInArray(Request $request): void
    {
        if ($request->filled('language') && ! is_array($request->input('language'))) {
            $request->merge(['language' => [$request->input('language')]]);
        }
    }

    // 選んだ言語は "en,ja" のようにカンマ区切りで保存する
    private function joinLanguages(array &$validated): void
    {
        if (isset($validated['language'])) {
            $validated['language'] = implode(',', array_values(array_unique($validated['language'])));
        }
    }

    public function storeComment(Request $request, Event $event)
    {
        $this->abortUnlessVisible($event);
        $this->abortUnlessCanInteractWithEvent($event, $request->user());
        if ($event->end_at->isPast()) {
            return back()->with('error', 'Comments are closed because this event has ended.');
        }
        $request->validate([
            'content' => 'required|string|max:500',
        ]);

        $comment = new Comment();
        $comment->event_id = $event->id;
        $comment->user_id = Auth::id();
        $comment->content = $request->content;
        $comment->save();

        $commenter = Auth::user();
        $recipientIds = EventParticipant::query()
            ->where('event_id', $event->id)
            ->where('status', 'approved')
            ->pluck('user_id')
            ->push($event->owner_id)
            ->unique()
            ->reject(fn($userId): bool => (int) $userId === (int) $commenter->id);

        foreach ($recipientIds as $recipientId) {
            UserNotification::create([
                'user_id' => $recipientId,
                'sender_name' => $commenter->username ?: 'Unknown user',
                'type' => 'event_comment',
                'title' => 'New event comment',
                'message' => ($commenter->username ?: 'Unknown user') . " commented on '{$event->title}'.",
                'related_type' => Event::class,
                'related_id' => $event->id,
            ]);
        }

        return redirect()->route('events.show', $event);
    }

    public function requestJoin(Event $event)
    {
        $this->abortUnlessVisible($event);
        $this->abortUnlessCanInteractWithEvent($event, Auth::user());
        if ($event->status === 'cancelled') {
            return back()->with('error', 'This event has been cancelled.');
        }
        $alreadyRequested = EventParticipant::where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->exists();
        if ($alreadyRequested) {
            return back()->with('error', 'You have already requested to join this event.');
        }

        if (now()->greaterThan($event->join_till)) {
            return back()->with('error', 'Registration for this event is closed.');
        }

        $joinedCount = EventParticipant::where('event_id', $event->id)
            ->where('status', 'approved')
            ->count();
        if ($event->capacity && $joinedCount >= $event->capacity) {
            return back()->with('error', 'This event is full.');
        }

        $participant = new EventParticipant();
        $participant->event_id = $event->id;
        $participant->user_id = Auth::id();
        $participant->status = $event->approval_required ? 'pending' : 'approved';
        $participant->requested_at = now();
        if (! $event->approval_required) {
            $participant->responded_at = now();
        }
        $participant->save();

        $user = Auth::user();

        if ($event->approval_required) {
            // Events requiring approval: notify the host that a join request was received
            UserNotification::create([
                'user_id' => $event->owner_id,
                'sender_name' => $user->username ?: 'Unknown user',
                'type' => 'event_join_request',
                'title' => 'Event registration request',
                'message' => ($user->username ?: 'Unknown user') . " requested to join '{$event->title}'.",
                'related_type' => Event::class,
                'related_id' => $event->id,
            ]);
        } else {
            // Events that do not require approval: notify the host that an attendee joined
            UserNotification::create([
                'user_id' => $event->owner_id,
                'sender_name' => $user->username ?: 'Unknown user',
                'type' => 'event_joined',
                'title' => 'New participant',
                'message' => ($user->username ?: 'Unknown user') . " joined '{$event->title}'.",
                'related_type' => Event::class,
                'related_id' => $event->id,
            ]);
        }

        return redirect()->route('events.show', $event);
    }

    public function cancelJoin(Event $event)
    {
        $participant = EventParticipant::where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $participant) {
            return redirect()->route('events.show', $event);
        }

        $wasApproved = $participant->status === 'approved';
        $participant->delete();

        // Notify the host only when an approved attendee cancels
        if (
            $wasApproved
            && $event->owner_id !== Auth::id()
            && Auth::user()->canInteractWith($event->owner)
        ) {
            $userName = Auth::user()->username ?: 'Unknown user';

            UserNotification::create([
                'user_id' => $event->owner_id,
                'type' => 'participant_cancelled',
                'title' => 'Participant cancelled',
                'message' => "{$userName} cancelled their participation in '{$event->title}'.",
                'related_type' => Event::class,
                'related_id' => $event->id,
            ]);
        }

        return redirect()->route('events.show', $event);
    }

    public function participants(Event $event)
    {
        $isOwner = $event->owner_id === Auth::id();
        $participants = EventParticipant::with('user')
            ->where('event_id', $event->id)
            ->whereHas('user', fn ($query) => $query->interactableWith(Auth::user()))
            ->when(! $isOwner, fn($query) => $query->where('status', 'approved'))
            ->orderBy('requested_at')
            ->get();

        return view('events.participants', array_merge(compact('event', 'participants', 'isOwner'), $this->calendarData()));
    }

    public function approveParticipant(Event $event, EventParticipant $participant)
    {
        if ($event->owner_id !== Auth::id() || $participant->event_id !== $event->id) {
            abort(403);
        }
        abort_unless(
            Auth::user()->canInteractWith($participant->user)
                && $event->canInteractWithParticipants($participant->user),
            403,
            __('Interactions between teachers and students are disabled.')
        );

        $joinedCount = EventParticipant::where('event_id', $event->id)
            ->where('status', 'approved')
            ->count();
        if ($event->capacity && $joinedCount >= $event->capacity) {
            return back()->with('error', __('This event is already full.'));
        }

        $participant->status = 'approved';
        $participant->responded_at = now();
        $participant->save();

        UserNotification::create([
            'user_id' => $participant->user_id,
            'sender_name' => Auth::user()->username ?: 'Unknown user',
            'type' => 'event_join_approved',
            'title' => 'Event registration approved',
            'message' => "Your registration for '{$event->title}' was approved.",
            'related_type' => Event::class,
            'related_id' => $event->id,
        ]);

        return back();
    }

    public function rejectParticipant(Request $request, Event $event, EventParticipant $participant)
    {
        if ($event->owner_id !== Auth::id() || $participant->event_id !== $event->id) {
            abort(403);
        }

        $participant->status = 'rejected';
        $participant->responded_at = now();
        $participant->save();

        if ($request->user()->canInteractWith($participant->user)) {
            UserNotification::create([
                'user_id' => $participant->user_id,
                'sender_name' => Auth::user()->username ?: 'Unknown user',
                'type' => 'event_join_rejected',
                'title' => 'Event registration declined',
                'message' => "Your registration for '{$event->title}' was not accepted.",
                'related_type' => Event::class,
                'related_id' => $event->id,
            ]);
        }

        return back();
    }

    public function destroyComment(Event $event, Comment $comment)
    {
        if ($comment->event_id !== $event->id) {
            abort(404);
        }

        if (Auth::id() !== $event->owner_id && Auth::id() !== $comment->user_id) {
            abort(403);
        }

        $comment->delete();

        return redirect()->route('events.show', $event);
    }

    public function cancelEvent(Request $request, Event $event)
    {
        if ($event->owner_id !== Auth::id()) {
            abort(403);
        }

        if ($event->status === 'cancelled') {
            return back()->with('error', 'This event has already been cancelled.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($request, $event): void {
            $event->status = 'cancelled';
            $event->cancel_reason = $request->cancel_reason;
            $event->save();

            // Notify approved and pending participants for both community and standalone events.
            $owner = $request->user();
            $event->participants()
                ->whereIn('status', ['approved', 'pending'])
                ->where('user_id', '!=', $event->owner_id)
                ->whereHas('user', fn ($user) => $user->interactableWith($owner))
                ->pluck('user_id')
                ->unique()
                ->each(fn($userId) => UserNotification::create([
                    'user_id' => $userId,
                    'sender_name' => $owner->username ?: 'Unknown user',
                    'type' => 'event_cancelled',
                    'title' => 'Event cancelled',
                    'message' => "The event '{$event->title}' has been cancelled.\nReason: {$event->cancel_reason}",
                    'related_type' => Event::class,
                    'related_id' => $event->id,
                ]));
        });

        return redirect()->route('events.show', $event);
    }

    public function storeReview(Request $request, Event $event)
    {
        $this->abortUnlessVisible($event);
        $this->abortUnlessCanInteractWithEvent($event, $request->user());
        // Prevent this if the event has not ended
        if (! $event->end_at->isPast()) {
            return back()->with('error', 'You can write a review after the event ends.');
        }

        // Prevent this if the event was cancelled
        if ($event->status === 'cancelled') {
            return back()->with('error', 'This event has been cancelled.');
        }

        // Only confirmed attendees
        $joined = EventParticipant::where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->exists();
        if (! $joined) {
            abort(403);
        }

        // Prevent this if a review already exists
        $alreadyReviewed = EventReview::where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->exists();
        if ($alreadyReviewed) {
            return back()->with('error', 'You have already reviewed this event.');
        }

        $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $review = new EventReview();
        $review->event_id = $event->id;
        $review->user_id = Auth::id();
        $review->rating = $request->rating;
        $review->comment = $request->comment;
        $review->save();

        return redirect()->route('events.show', $event);
    }

    public function storeHostReview(Request $request, Event $event)
    {
        $this->abortUnlessVisible($event);
        $this->abortUnlessCanInteractWithEvent($event, $request->user());
        if (! $event->end_at->isPast()) {
            return back()->with('error', 'You can review the host after the event ends.');
        }

        if ($event->status === 'cancelled') {
            return back()->with('error', 'This event has been cancelled.');
        }

        // Hosts cannot review themselves
        if ($event->owner_id === Auth::id()) {
            abort(403);
        }

        // Only confirmed attendees
        $joined = EventParticipant::where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->exists();
        if (! $joined) {
            abort(403);
        }

        $alreadyReviewed = UserReview::where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->exists();
        if ($alreadyReviewed) {
            return back()->with('error', 'You have already reviewed the host.');
        }

        $request->validate([
            'host_rating'  => 'required|integer|min:1|max:5',
            'host_comment' => 'nullable|string|max:500',
        ]);

        $review = new UserReview();
        $review->event_id = $event->id;
        $review->user_id = Auth::id();
        $review->rating = $request->host_rating;
        $review->comment = $request->host_comment;
        $review->save();

        return redirect()->route('events.show', $event);
    }

    private function calendarData(): array
    {
        // Year and month to display
        $displayMonth = request()->input(
            'month',
            now()->format('Y-m')
        );

        $startOfMonth = Carbon::parse($displayMonth)->startOfMonth();
        $endOfMonth = Carbon::parse($displayMonth)->endOfMonth();

        // Calendar start and end dates
        $startDate = $startOfMonth
            ->copy()
            ->startOfWeek(Carbon::SUNDAY);

        $endDate = $endOfMonth
            ->copy()
            ->endOfWeek(Carbon::SATURDAY);

        // Event dates selected on the calendar
        $selectedEventDate = request()->input('event_date');

        // Build all calendar dates
        $period = CarbonPeriod::create($startDate, $endDate);

        $calendarDays = [];

        foreach ($period as $date) {
            $dateString = $date->format('Y-m-d');

            $calendarDays[] = [
                'date' => $dateString,
                'is_other_month' => $date->month !== $startOfMonth->month,
                'is_selected' => $selectedEventDate === $dateString,
            ];
        }

        $baseQuery = request()->except(['page', 'month', 'event_date',]);

        $previousMonthQuery = array_merge($baseQuery, [
            'month' => $startOfMonth
                ->copy()
                ->subMonth()
                ->format('Y-m'),
        ]);

        $nextMonthQuery = array_merge($baseQuery, [
            'month' => $startOfMonth
                ->copy()
                ->addMonth()
                ->format('Y-m'),
        ]);

        return [
            'calendarDays' => $calendarDays,
            'displayMonth' => \App\Support\LocalizedValue::dateTime($startOfMonth, 'month-year'),
            'previousMonthUrl' => route('events.index', $previousMonthQuery),
            'nextMonthUrl' => route('events.index', $nextMonthQuery),
            'selectedEventDate' => $selectedEventDate,
        ];
    }

    private function abortUnlessCanInteractWithEvent(Event $event, User $user): void
    {
        abort_unless(
            $event->canInteractWithParticipants($user),
            403,
            __('Interactions between teachers and students are disabled.')
        );
    }

    public function destroy(Event $event)
    {
        if ((int) $event->owner_id !== (int) Auth::id()) {
            abort(403);
        }

        $imagePath = $event->image;
        $event->categories()->detach();

        DB::transaction(function () use ($event) {
            $event->categories()->detach();
            Bookmark::where('event_id', $event->id)->delete();
            EventParticipant::where('event_id', $event->id)->delete();
            Comment::where('event_id', $event->id)->delete();
        });

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        $event->delete();

        // Return to the community for community events
        if ($event->community) {
            return redirect()->route('community.show', $event->community_id);
        }

        return redirect()->route('events.index');
    }

    // Treat events in invite-only communities as nonexistent for users who cannot see the community
    private function abortUnlessVisible(Event $event): void
    {
        $isOwner = Auth::check()
            && (int) $event->owner_id === (int) Auth::id();

        // Cancelled events are visible only to the host and participants (approved or pending)
        // This lets participants view the cancellation reason from the notification.
        if ($event->status === 'cancelled') {
            $wasParticipant = Auth::check()
                && EventParticipant::where('event_id', $event->id)
                    ->where('user_id', Auth::id())
                    ->whereIn('status', ['approved', 'pending'])
                    ->exists();

            abort_unless($isOwner || $wasParticipant, 404);

            return;
        }

        // Keep the existing visibility rules for regular events
        abort_unless(
            $event->isVisibleTo(Auth::user()),
            404
        );
    }

    /////////// Bookmark /////////////////////
    public function addBookmark(Event $event)
    {
        $this->abortUnlessVisible($event);

        if ($event->status === 'cancelled') {
            return back()->with(
                'error',
                'This event has been cancelled.'
            );
        }

        Bookmark::firstOrCreate([
            'user_id' => Auth::id(),
            'event_id' => $event->id,
        ]);

        return back()->with(
            'success',
            'Event added to bookmarks.'
        );
    }

    public function removeBookmark(Event $event)
    {
        Bookmark::query()
            ->where('user_id', Auth::id())
            ->where('event_id', $event->id)
            ->delete();

        return back()->with(
            'success',
            'Event removed from bookmarks.'
        );
    }

    public function bookmarkIndex()
    {
        $events = Event::query()
            ->whereIn(
                'id',
                Bookmark::query()
                    ->where('user_id', Auth::id())
                    ->select('event_id')
            )
            ->where(function ($visibilityQuery) {
                // Events that have not been cancelled
                $visibilityQuery->where(function ($statusQuery) {
                    $statusQuery
                        ->whereNull('status')
                        ->orWhere('status', '!=', 'cancelled');
                });

                // Cancelled events are visible only to the host
                $visibilityQuery->orWhere(function ($ownerQuery) {
                    $ownerQuery
                        ->where('status', 'cancelled')
                        ->where('owner_id', Auth::id());
                });
            })
            ->visibleTo(Auth::user())
            ->with(['categories'])
            ->orderBy('start_at')
            ->paginate(24);

        $events->getCollection()->transform(function ($event) {
            $event->category_name = ucfirst($event->category);

            $event->status_label = $event->start_at->isToday()
                ? __('Today')
                : \App\Support\LocalizedValue::relativeTime($event->start_at);

            $event->status_color = 'blue';
            $event->is_bookmarked = true;

            return $event;
        });

        return view('bookmarks.index', compact('events'));
    }
}
