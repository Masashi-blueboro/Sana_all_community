<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Category;
use App\Models\Community;
use App\Models\Event;
use App\Models\Help;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrowseController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'section' => ['nullable', Rule::in(['all', 'events', 'communities', 'organizer-events', 'organizer-communities'])],
            'search' => ['nullable', 'string', 'max:'.Search::MAX_LENGTH],
            'sort' => ['nullable', Rule::in(['upcoming', 'newest', 'oldest', 'name'])],
        ]);

        $section = $validated['section'] ?? 'all';
        $keyword = trim($validated['search'] ?? '');
        $sort = $validated['sort'] ?? 'upcoming';
        $user = $request->user();
        $categories = Category::query()
            ->orderBy('name')
            ->with(['translations' => fn ($query) => $query->where('field', 'name')->where('target_language', app()->getLocale())])
            ->get()
            ->mapWithKeys(fn (Category $category): array => [$category->id => $category->localized_name]);
        $isOrganizerEvents = $section === 'organizer-events';
        $isOrganizerCommunities = $section === 'organizer-communities';

        if (($isOrganizerEvents || $isOrganizerCommunities) && ! $user) {
            return redirect()->guest(route('login'));
        }

        $showEventsAndHelp = in_array($section, ['all', 'events', 'organizer-events'], true);
        $showHelps = in_array($section, ['all', 'organizer-events'], true);
        $showCommunities = in_array($section, ['all', 'communities', 'organizer-communities'], true);

        $events = collect();
        if ($showEventsAndHelp) {
            $eventQuery = Event::query()
                ->listedFor($user)
                ->where(function ($visibilityQuery) use ($user): void {
                    $visibilityQuery->where(function ($publicQuery): void {
                        $publicQuery
                            ->where(function ($statusQuery): void {
                                $statusQuery->whereNull('status')->orWhere('status', '!=', 'cancelled');
                            })
                            ->where('end_at', '>=', now());
                    });

                    if ($user) {
                        $visibilityQuery->orWhere(function ($ownerQuery) use ($user): void {
                            $ownerQuery
                                ->where('status', 'cancelled')
                                ->where('owner_id', $user->id)
                                ->where('end_at', '>=', now());
                        });
                    }
                })
                ->when($isOrganizerEvents, fn ($query) => $query->where('owner_id', $user->id))
                ->when($keyword !== '', fn ($query) => $query->search($keyword));

            if ($sort === 'newest') {
                $eventQuery->orderByDesc('created_at');
            } elseif ($sort === 'oldest') {
                $eventQuery->orderBy('created_at');
            } elseif ($sort === 'name') {
                $eventQuery->orderBy('title');
            } else {
                $eventQuery->orderBy('start_at');
            }

            if ($user) {
                $eventQuery->with([
                    'participants' => fn ($query) => $query
                        ->where('user_id', $user->id)
                        ->select(['id', 'event_id', 'user_id', 'status']),
                ]);
            }

            $events = $eventQuery
                ->with(['categories.translations'])
                ->orderBy('id')
                ->get();

            if ($user) {
                $bookmarkedEventIds = Bookmark::query()
                    ->where('user_id', $user->id)
                    ->whereIn('event_id', $events->pluck('id'))
                    ->pluck('event_id')
                    ->flip();

                $events->each(function (Event $event) use ($bookmarkedEventIds, $user): void {
                    $event->is_bookmarked = $bookmarkedEventIds->has($event->id);
                    $event->is_owner = (int) $event->owner_id === (int) $user->id;
                });
            }
        }

        $helps = collect();
        if ($showHelps) {
            $helpQuery = Help::query()
                ->where(function ($visibilityQuery) use ($user): void {
                    $visibilityQuery->where(function ($publishedQuery): void {
                        $publishedQuery
                            ->where('status', 'published')
                            ->whereDate('event_start_at', '>=', today());
                    });

                    if ($user) {
                        $visibilityQuery->orWhere(function ($cancelledQuery) use ($user): void {
                            $cancelledQuery
                                ->where('status', 'cancelled')
                                ->where('user_id', $user->id)
                                ->whereDate('event_start_at', '>=', today());
                        });
                    }
                })
                ->when($isOrganizerEvents, fn ($query) => $query->where('user_id', $user->id))
                ->when($keyword !== '', fn ($query) => $query->search($keyword))
                ->with(['user', 'category']);

            if ($sort === 'newest') {
                $helpQuery->orderByDesc('created_at');
            } elseif ($sort === 'oldest') {
                $helpQuery->orderBy('created_at');
            } elseif ($sort === 'name') {
                $helpQuery->orderBy('title');
            } else {
                $helpQuery->orderBy('event_start_at');
            }

            if ($user) {
                $helpQuery
                    ->with([
                        'applications' => fn ($query) => $query
                            ->where('user_id', $user->id)
                            ->select(['id', 'help_id', 'user_id', 'status']),
                    ])
                    ->withCount([
                        'bookmarks as is_bookmarked' => fn ($query) => $query->where('user_id', $user->id),
                    ]);
            }

            $helps = $helpQuery->orderBy('id')->get();
        }

        $activityItems = $events
            ->map(fn (Event $event) => ['type' => 'event', 'item' => $event])
            ->concat($helps->map(fn (Help $help) => ['type' => 'help', 'item' => $help]));

        if ($sort === 'newest') {
            $activityItems = $activityItems->sortByDesc(fn (array $activity) => $activity['item']->created_at);
        } elseif ($sort === 'oldest') {
            $activityItems = $activityItems->sortBy(fn (array $activity) => $activity['item']->created_at);
        } elseif ($sort === 'name') {
            $activityItems = $activityItems->sortBy(fn (array $activity) => mb_strtolower($activity['item']->title));
        } else {
            $activityItems = $activityItems->sortBy(fn (array $activity) => $activity['type'] === 'event'
                ? $activity['item']->start_at
                : $activity['item']->event_start_at);
        }

        $activityItems = $activityItems->values();

        $communities = collect();
        if ($showCommunities) {
            $communityQuery = Community::query()
                ->visibleTo($user)
                ->when($isOrganizerCommunities, fn ($query) => $query->where('owner_id', $user->id))
                ->when($keyword !== '', fn ($query) => $query->search($keyword))
                ->withCount([
                    'memberships as approved_members_count' => fn ($query) => $query->where('status', 'approved'),
                ])
                ->withExists([
                    'memberships as owner_is_member' => fn ($query) => $query
                        ->where('status', 'approved')
                        ->whereColumn('user_id', 'communities.owner_id'),
                ]);

            if ($sort === 'oldest') {
                $communityQuery->orderBy('created_at');
            } elseif ($sort === 'name') {
                $communityQuery->orderBy('name');
            } else {
                $communityQuery->orderByDesc('created_at');
            }

            $communities = $communityQuery->orderBy('id')->get();
        }

        $pageTitle = match ($section) {
            'events' => __('Events'),
            'communities' => __('Communities'),
            'organizer-events' => __('My Event'),
            'organizer-communities' => __('My Communities'),
            default => __('View All'),
        };

        return view('browse.index', compact(
            'activityItems',
            'categories',
            'communities',
            'events',
            'helps',
            'keyword',
            'pageTitle',
            'section',
            'showCommunities',
            'showEventsAndHelp',
            'showHelps',
            'sort',
        ));
    }
}
