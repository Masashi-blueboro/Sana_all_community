<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\Category;
use App\Models\Community;
use App\Models\Event;

class CommunityController extends Controller
{
    /**
     * 1. Community directory and discovery page (Discover)
     */
    public function index(Request $request)
    {
        $keyword = trim((string) $request->input('search'));
        $sort = in_array($request->input('sort'), ['latest', 'oldest', 'name'], true)
            ? $request->input('sort')
            : 'latest';
        // Sidebar filters (joined: joined communities / owned: communities created by the current user)
        $filter = in_array($request->input('filter'), ['joined', 'owned'], true)
            ? $request->input('filter')
            : null;
        $userId = $request->user()->id;

        // Show invite-only communities only to their owners, members, and invitees
        $communities = Community::visibleTo($request->user())->when($filter === 'joined', function ($query) use ($userId) {
            $query->where(function ($query) use ($userId) {
                $query->where('owner_id', $userId)
                    ->orWhereHas('memberships', fn ($query) => $query->where('user_id', $userId)->where('status', 'approved'));
            });
        })->when($filter === 'owned', fn ($query) => $query->where('owner_id', $userId))
            // Search by name, description, location, or category (in any display language)
            ->when($keyword !== '', fn ($query) => $query->search($keyword))
            ->withCount([
                'memberships as approved_members_count' => fn ($query) => $query->where('status', 'approved'),
            ])->withExists([
                'memberships as owner_is_member' => fn ($query) => $query->where('status', 'approved')
                    ->whereColumn('user_id', 'communities.owner_id'),
            ])
            ->when($sort === 'latest', fn ($query) => $query->latest())
            ->when($sort === 'oldest', fn ($query) => $query->oldest())
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->get();
        $upcomingEvents = $this->withCardData(Event::with('community'))
            ->where('status', 'published')
            ->where('start_at', '>=', now())
            ->whereHas('community', fn ($query) => $query->visibleTo($request->user()))
            // While searching or filtering with the sidebar, show events only for communities in the visible list
            ->when($keyword !== '' || $filter !== null, fn ($query) => $query->whereIn('community_id', $communities->pluck('id')))
            ->orderBy('start_at')
            ->limit(10)
            ->get();

        return view('community.index', compact('communities', 'upcomingEvents', 'keyword', 'sort', 'filter'));
    }

    /**
     * Load the category and bookmark status needed to render events as cards (events.partials.card)
     */
    private function withCardData($query)
    {
        return $query->with('categories')
            ->withExists(['bookmarkedBy as is_bookmarked' => fn ($query) => $query->where('users.id', Auth::id())]);
    }

    /**
     * 2. Community creation form
     */
    public function create()
    {
        $editing = false;
        $title = 'Create Community';
        $categoryOptions = $this->categoryOptions();

        return view('community.create', compact('editing', 'title', 'categoryOptions'));
    }

    /**
     * Category options (categories created in the admin panel; values are names, displayed in the current language)
     * When editing, retain the current category even if it is no longer in the admin list (including one of the previous six fixed categories), so it can still be saved unchanged
     */
    private function categoryOptions(?Community $community = null)
    {
        $options = Category::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Category $category) => [$category->name => $category->localized_name]);

        if ($community?->category && ! $options->has($community->category)) {
            $options->put($community->category, Community::getLocalizedCategoryName($community->category));
        }

        return $options;
    }

    /**
     * 3. Save a newly created community
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // Only categories created in the admin panel can be selected
            'category' => ['required', 'string', 'max:100', Rule::in($this->categoryOptions()->keys()->all())],
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'visibility' => 'required|in:public,approval,private',
            'guidelines' => 'nullable|string|max:5000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            ...$this->coverCropRules(),
        ]);

        $community = $request->user()->communitiesOwned()->make(collect($validated)->except([
            'icon',
            'cover_image',
            'image_crop',
            'icon_crop',
        ])->all());

        if ($request->hasFile('icon')) {
            $community->icon = $request->file('icon')->store('communities/icons', 'public');
        }

        if ($request->hasFile('cover_image')) {
            $community->image = $request->file('cover_image')->store('communities/covers', 'public');
        }

        $community->image_crop = $this->coverCrop($community, $validated);
        $community->icon_crop = $this->coverCrop($community, $validated, 'icon_crop');
        $community->save();

        return redirect()->route('community.index');
    }

    /**
     * 4. Community details page
     */
    public function show(Request $request, $id)
    {
        $community = Community::with([
            'owner.profile',
            'owner',
            // Do not show cancelled events under Upcoming (only published events, as on the main Upcoming page)
            'events' => fn ($query) => $this->withCardData($query)
                ->where('status', 'published')
                ->where('start_at', '>=', now())
                ->orderBy('start_at')
                ->limit(5),
            'members' => fn ($query) => $query->wherePivot('status', 'approved')
                ->interactableWith($request->user())
                ->with('profile'),
        ])->findOrFail($id);
        // Treat invite-only communities as nonexistent for users who cannot see them
        abort_unless($community->isVisibleTo($request->user()), 404);
        $allEvents = $this->withCardData($community->events())
            ->where('status', 'published')
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->get();
        // Show ended and cancelled events in the lower section of the Events tab, newest first (exclude drafts)
        $pastEvents = $this->withCardData($community->events())
            ->where(fn ($query) => $query->where('status', 'cancelled')
                ->orWhere(fn ($query) => $query->where('status', 'published')->where('start_at', '<', now())))
            ->orderByDesc('start_at')
            ->get();
        // The count beside the tab is the total number of events shown on the page
        $eventCount = $allEvents->count() + $pastEvents->count();
        $memberCount = $community->memberships()->where('status', 'approved')->count();
        if (! $community->memberships()->where('user_id', $community->owner_id)->where('status', 'approved')->exists()) {
            $memberCount++;
        }

        $canInteractWithCommunity = $community->canInteractWithMembers($request->user());
        $canChat = $community->hasMember($request->user()) && $canInteractWithCommunity;
        $unreadCount = $canChat ? $community->unreadMessagesCountFor($request->user()) : 0;
        $unreadSenders = $canChat ? $community->unreadSenderNamesFor($request->user()) : [];
        // The current user's membership status (null: not a member / pending: request pending / approved: member)
        $membershipStatus = $community->memberships()->where('user_id', $request->user()->id)->value('status');
        // Join requests shown to the owner and moderators
        $canManage = $community->canManage($request->user());
        $pendingMembers = $canManage
            ? $community->members()->wherePivot('status', 'pending')
                ->interactableWith($request->user())->with('profile')->get()
            : collect();
        // Pending invitations shown only to the owner
        $invitedMembers = $request->user()->id === $community->owner_id
            ? $community->members()->wherePivot('status', 'invited')
                ->interactableWith($request->user())->with('profile')->get()
            : collect();

        return view('community.show', compact(
            'community', 'allEvents', 'pastEvents', 'eventCount', 'memberCount', 'canChat', 'canInteractWithCommunity', 'unreadCount', 'unreadSenders', 'membershipStatus', 'pendingMembers', 'invitedMembers', 'canManage'
        ));
    }

    /**
     * 5. Community edit page
     */
    public function edit($id)
    {
        $editing = true;
        $title = 'Edit Community';
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === Auth::id(), 403);

        $categoryOptions = $this->categoryOptions($community);

        return view('community.create', compact('editing', 'title', 'community', 'categoryOptions'));
    }

    /**
     * 6. Update a community
     */
    public function update(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === Auth::id(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // In addition to admin categories, allow saving the current category unchanged
            'category' => ['required', 'string', 'max:100', Rule::in($this->categoryOptions($community)->keys()->all())],
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'visibility' => 'required|in:public,approval,private',
            'guidelines' => 'nullable|string|max:5000',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            ...$this->coverCropRules(),
        ]);

        $community->fill(collect($validated)->except(['icon', 'cover_image', 'image_crop', 'icon_crop'])->all());

        // Delete the old file when an image is replaced
        if ($request->hasFile('icon')) {
            if ($community->icon) {
                Storage::disk('public')->delete($community->icon);
            }
            $community->icon = $request->file('icon')->store('communities/icons', 'public');
        }

        if ($request->hasFile('cover_image')) {
            if ($community->image) {
                Storage::disk('public')->delete($community->image);
            }
            $community->image = $request->file('cover_image')->store('communities/covers', 'public');
        }

        $community->image_crop = $this->coverCrop($community, $validated);
        $community->icon_crop = $this->coverCrop($community, $validated, 'icon_crop');
        $community->save();

        return redirect()->route('community.show', $community->id);
    }

    /**
     * Crop rules for cover images and icons (shared by create/edit and matching events)
     * Zoom 1 fits the entire photo inside the frame; higher values zoom in
     */
    private function coverCropRules(): array
    {
        $rules = [];
        foreach (['image_crop', 'icon_crop'] as $field) {
            $rules[$field] = 'nullable|array';
            $rules[$field.'.zoom'] = 'nullable|numeric|min:1|max:10';
            $rules[$field.'.x'] = 'nullable|numeric|min:0|max:100';
            $rules[$field.'.y'] = 'nullable|numeric|min:0|max:100';
        }

        return $rules;
    }

    /**
     * Crop values to save ($field is image_crop for the cover or icon_crop for the icon).
     * Return null if no image is present; if no adjustment is submitted, keep the current value.
     */
    private function coverCrop(Community $community, array $validated, string $field = 'image_crop'): ?array
    {
        $image = $field === 'icon_crop' ? $community->icon : $community->image;
        if (! $image) {
            return null;
        }

        $crop = $validated[$field] ?? null;

        if (! is_array($crop) || ! isset($crop['zoom'], $crop['x'], $crop['y'])) {
            return $community->{$field};
        }

        return [
            'zoom' => (float) $crop['zoom'],
            'x' => (float) $crop['x'],
            'y' => (float) $crop['y'],
        ];
    }

    public function destroy($id)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === Auth::id(), 403);

        $community->delete();

        return redirect()->route('community.index');
    }

}
