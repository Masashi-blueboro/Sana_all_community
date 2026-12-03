<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// ブックマークの追加と解除（一覧はイベント一覧の ?bookmark=1 で出す）
class BookmarkController extends Controller
{
    public function store(
        Request $request,
        Event $event
    ): RedirectResponse {
        // 招待のみのコミュニティのイベントは、関係ない人にはブックマークさせない
        abort_unless($event->isVisibleTo($request->user()), 404);

        Bookmark::firstOrCreate([
            'user_id' => $request->user()->id,
            'event_id' => $event->id,
        ]);

        return back()->with(
            'success',
            // 'イベントをブックマークに追加しました。'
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
            // 'ブックマークを解除しました。'
        );
    }
}
