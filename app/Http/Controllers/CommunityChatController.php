<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityMessage;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Community chat (only the owner and approved members can read and send messages)
class CommunityChatController extends Controller
{
    public function communities(Request $request)
    {
        $userId = (int) $request->user()->id;
        $unreadMessageCounts = UserNotification::query()
            ->where('user_id', $userId)
            ->where('type', 'community_message')
            ->whereNull('read_at')
            ->get(['related_id'])
            ->countBy('related_id');
        $ownedCommunities = Community::query()
            ->where('owner_id', $userId)
            ->interactableWithMembers($request->user())
            ->orderBy('name')
            ->get()
            ->map(fn (Community $community) => $this->withChatData(
                $community,
                $userId,
                (int) $unreadMessageCounts->get($community->id, 0),
            ));
        $joinedCommunities = Community::query()
            ->where('owner_id', '!=', $userId)
            ->interactableWithMembers($request->user())
            ->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $userId)
                ->where('status', 'approved'))
            ->orderBy('name')
            ->get()
            ->map(fn (Community $community) => $this->withChatData(
                $community,
                $userId,
                (int) $unreadMessageCounts->get($community->id, 0),
            ));

        return view('community.chats', compact('ownedCommunities', 'joinedCommunities'));
    }

    /**
     * List messages (when after is provided, return only messages with newer IDs)
     * When since is provided, also return IDs of messages deleted since that time and any edited messages
     */
    public function index(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $this->authorizeChatAccess($community, $request);

        $syncedAt = now();
        // Check once whether the current user can delete other people's messages (owner or moderator)
        $canManage = $community->canManage($request->user());
        $since = rescue(fn () => Carbon::parse($request->query('since')), null, false);
        $deletedIds = $request->filled('since') && $since
            ? $community->messages()->onlyTrashed()->where('deleted_at', '>=', $since)->pluck('id')
            : collect();

        $afterId = (int) $request->query('after', 0);
        $messages = $community->messages()
            ->with(['user:id,name,username', 'user.profile'])
            ->when($afterId > 0, fn ($query) => $query->where('id', '>', $afterId))
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
        $updatedMessages = $request->filled('since') && $since && $afterId > 0
            ? $community->messages()
                ->with(['user:id,name,username', 'user.profile'])
                ->where('id', '<=', $afterId)
                ->where('updated_at', '>=', $since)
                ->whereColumn('updated_at', '>', 'created_at')
                ->get()
            : collect();

        return response()->json([
            'messages' => $messages->map(fn (CommunityMessage $message) => $this->serialize($message, $request->user()->id, $canManage)),
            'updated_messages' => $updatedMessages->map(fn (CommunityMessage $message) => $this->serialize($message, $request->user()->id, $canManage)),
            'deleted_ids' => $deletedIds,
            'synced_at' => $syncedAt->toIso8601String(),
        ]);
    }

    /**
     * Send a message
     */
    public function store(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $this->authorizeChatAccess($community, $request);

        // Allow text only, an image only, or both
        $validated = $request->validate([
            'message' => 'nullable|string|max:2000|required_without:image',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], [
            'message.required_without' => 'Write a message or attach a photo.',
        ]);

        $message = $community->messages()->create([
            'user_id' => $request->user()->id,
            'message' => trim((string) ($validated['message'] ?? '')),
            'image' => $request->hasFile('image')
                ? $request->file('image')->store('communities/chat', 'public')
                : null,
        ]);

        $recipientIds = $community->memberships()
            ->where('status', 'approved')
            ->pluck('user_id')
            ->push($community->owner_id)
            ->unique()
            ->reject(fn ($userId) => (int) $userId === (int) $request->user()->id);

        foreach ($recipientIds as $recipientId) {
            UserNotification::create([
                'user_id' => $recipientId,
                'sender_name' => $request->user()->username ?: 'Unknown user',
                'type' => 'community_message',
                'title' => 'New community message',
                'message' => "There is a new message in '{$community->name}'.",
                'related_type' => Community::class,
                'related_id' => $community->id,
            ]);
        }

        if ($request->expectsJson()) {
            $canManage = $community->canManage($request->user());
            $message->load(['user:id,username', 'user.profile']);

            return response()->json(['message' => $this->serialize($message, $request->user()->id, $canManage)], 201);
        }

        return redirect()->to(route('community.show', $community->id) . '#chat');
    }

    /**
     * Edit a message (only its author; even the owner cannot edit someone else's message)
     */
    public function update(Request $request, $id, $messageId)
    {
        $community = Community::findOrFail($id);
        $this->authorizeChatAccess($community, $request);
        $message = $community->messages()->findOrFail($messageId);
        abort_unless((int) $message->user_id === $request->user()->id, 403);

        // Messages with images may have an empty text body
        $validated = $request->validate([
            'message' => [$message->image ? 'nullable' : 'required', 'string', 'max:2000'],
        ]);

        $message->update(['message' => trim((string) ($validated['message'] ?? ''))]);

        if ($request->expectsJson()) {
            $canManage = $community->canManage($request->user());
            $message->load(['user:id,name,username', 'user.profile']);

            return response()->json(['message' => $this->serialize($message, $request->user()->id, $canManage)]);
        }

        return redirect()->to(route('community.show', $community->id) . '#chat');
    }

    /**
     * Count unread messages (for the Chat tab badge)
     */
    public function unread(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $this->authorizeChatAccess($community, $request);

        return response()->json([
            'unread' => $community->unreadMessagesCountFor($request->user()),
            'senders' => $community->unreadSenderNamesFor($request->user()),
        ]);
    }

    /**
     * Mark messages as read up to the specified message (the read position never moves backward)
     */
    public function markRead(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $this->authorizeChatAccess($community, $request);

        $validated = $request->validate([
            'last_read_id' => 'required|integer|min:0',
        ]);

        // Cap the ID at the latest message so a nonexistent future ID cannot hide unread messages
        $lastReadId = min($validated['last_read_id'], (int) $community->messages()->max('id'));
        $userId = $request->user()->id;

        $community->chatReads()->firstOrCreate(['user_id' => $userId]);
        $community->chatReads()
            ->where('user_id', $userId)
            ->where('last_read_message_id', '<', $lastReadId)
            ->update(['last_read_message_id' => $lastReadId]);

        // Mark chat notifications as read too, so they disappear from the community notifications in the navbar
        // If none remain unread, mark all as read (including notifications for deleted messages); otherwise, mark only those through the last read message
        $unread = $community->unreadMessagesCountFor($request->user());
        $readUpTo = $community->messages()->withTrashed()->whereKey($lastReadId)->value('created_at');
        if ($unread === 0 || $readUpTo) {
            UserNotification::query()
                ->where('user_id', $userId)
                ->where('type', 'community_message')
                ->where('related_id', $community->id)
                ->whereNull('read_at')
                ->when($unread > 0, fn ($query) => $query->where('created_at', '<=', $readUpTo))
                ->update(['read_at' => now()]);
        }

        return response()->json([
            'unread' => $unread,
            // Update the community notification count in the navbar without reloading the page
            'community_notification_count' => UserNotification::query()
                ->where('user_id', $userId)
                ->whereNull('read_at')
                ->communityHeaderFilter()
                ->count(),
        ]);
    }

    /**
     * Delete a message (only its author, the community owner, or a moderator can do this)
     */
    public function destroy(Request $request, $id, $messageId)
    {
        $community = Community::findOrFail($id);
        $this->authorizeChatAccess($community, $request);
        $message = $community->messages()->findOrFail($messageId);
        abort_unless((int) $message->user_id === $request->user()->id || $community->canManage($request->user()), 403);

        $message->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => $message->id]);
        }

        return redirect()->to(route('community.show', $community->id) . '#chat');
    }

    private function serialize(CommunityMessage $message, int $currentUserId, bool $canManage = false): array
    {
        $user = $message->user;
        $avatar = $user?->profile?->avatar;
        if ($avatar && ! str_starts_with($avatar, 'http://') && ! str_starts_with($avatar, 'https://')) {
            $avatar = asset('storage/' . $avatar);
        }

        return [
            'id' => $message->id,
            'body' => $message->message,
            'image_url' => $message->imageUrl(),
            'datetime' => $message->created_at?->toIso8601String(),
            'is_mine' => (int) $message->user_id === $currentUserId,
            'is_edited' => (bool) $message->updated_at?->gt($message->created_at),
            'can_edit' => (int) $message->user_id === $currentUserId,
            'can_delete' => (int) $message->user_id === $currentUserId || $canManage,
            'update_url' => route('community.chat.update', [$message->community_id, $message->id]),
            'delete_url' => route('community.chat.destroy', [$message->community_id, $message->id]),
            'translate_url' => route('community.chat.translate', [$message->community_id, $message->id]),
            'sender' => [
                'id' => (int) $message->user_id,
                'name' => $message->senderName(),
                'profile_url' => $user ? route('profile.show', $user->id) : null,
                'initial' => strtoupper(substr($user?->username ?: '?', 0, 1)),
                'avatar' => $avatar,
            ],
        ];
    }

    private function authorizeChatAccess(Community $community, Request $request): void
    {
        abort_unless($community->hasMember($request->user()), 403);
        abort_unless(
            $community->canInteractWithMembers($request->user()),
            403,
            __('Interactions between teachers and students are disabled.')
        );
    }

    private function withChatData(Community $community, int $userId, int $unreadCount): Community
    {
        $community->setRelation('latestMessages', $community->messages()
            ->with(['user:id,username'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->reverse()
            ->values());
        $community->setRelation('unreadMessages', $unreadCount > 0
            ? $community->messages()
                ->where('user_id', '!=', $userId)
                ->with(['user:id,name,username'])
                ->latest('id')
                ->limit($unreadCount)
                ->get()
                ->reverse()
                ->values()
            : collect());

        return $community;
    }
}
