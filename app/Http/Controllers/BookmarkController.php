<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Add or remove a bookmark (the list is shown on the events index with ?bookmark=1)
class BookmarkController extends Controller
{
    public function store(
        Request $request,
        Event $event
    ): RedirectResponse {
        // Prevent unrelated users from bookmarking events in invite-only communities
        abort_unless($event->isVisibleTo($request->user()), 404);

        Bookmark::firstOrCreate([
            'user_id' => $request->user()->id,
            'event_id' => $event->id,
        ]);

        return back()->with(
            'success',
            // 'Event added to bookmarks.'
        );
    }

    public function destroy(
        Request $request,
        Event $event
    ): RedirectResponse {
        Bookmark::where('user_id', $request->user()->id)
            ->where('event_id', $event->id)
            ->delete();

        return back()->with(
            'success',
            // 'Bookmark removed.'
        );
    }
}
