<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\StoredFile;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class MessageController extends Controller
{
    private const ALLOWED_ATTACHMENT_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'text/plain',
        'text/csv',
        'application/csv',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    private const INLINE_IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    public function index()
    {
        $currentUserId = (int) Auth::id();
        /** @var User $currentUser */
        $currentUser = Auth::user();
        $eligiblePeerIds = User::query()
            ->interactableWith($currentUser)
            ->where('id', '!=', $currentUserId)
            ->select('id');
        $blockedUserIds = UserBlock::query()
            ->active()
            ->where('blocked_by', $currentUserId)
            ->whereIn('user_id', $eligiblePeerIds)
            ->pluck('user_id')
            ->all();
        $unreadMessageSenderIds = Message::query()
            ->where('receiver_id', $currentUserId)
            ->whereIn('sender_id', $eligiblePeerIds)
            ->whereNull('read_at')
            ->pluck('sender_id')
            ->map(fn ($senderId): int => (int) $senderId)
            ->all();
        $latestMessageIds = Message::query()
            ->where(function ($query) use ($currentUserId): void {
                $query->where('sender_id', $currentUserId)
                    ->orWhere('receiver_id', $currentUserId);
            })
            ->where(function ($query) use ($currentUserId, $eligiblePeerIds): void {
                $query->where(fn ($query) => $query
                    ->where('sender_id', $currentUserId)
                    ->whereIn('receiver_id', $eligiblePeerIds))
                    ->orWhere(fn ($query) => $query
                        ->where('receiver_id', $currentUserId)
                        ->whereIn('sender_id', $eligiblePeerIds));
            })
            ->selectRaw('MAX(id)')
            ->groupByRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END', [$currentUserId]);

        $records = Message::query()
            ->with(['sender.profile', 'receiver.profile'])
            ->whereIn('id', $latestMessageIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $title = 'Messages';
        $columns = [
            'From' => 'sender.username',
            'To' => 'receiver.username',
            'Message' => 'message',
            'Sent' => 'created_at',
        ];

        return view('layouts.home.show', compact('title', 'columns', 'records', 'blockedUserIds', 'unreadMessageSenderIds'));
    }

    public function conversation(User $user)
    {
        // The chat panel calls this as JSON. A plain browser visit (e.g. an old push notification link) goes to the message list instead.
        if (! request()->expectsJson()) {
            return redirect()->route('messages.index');
        }

        $currentUserId = (int) Auth::id();
        abort_if($user->id === $currentUserId, 404);
        abort_unless(
            Auth::user()->canDirectMessageWith($user),
            403,
            __('Interactions between teachers and students are disabled.')
        );
        $canSend = ! UserBlock::blocksEitherWay($currentUserId, (int) $user->id);

        $messages = $this->conversationMessages($currentUserId, $user)
            ->with(['sender:id,username,name', 'sender.profile'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get([
                'id',
                'sender_id',
                'receiver_id',
                'message',
                'call_event',
                'call_media_type',
                'created_at',
                'attachment_path',
                'attachment_name',
                'attachment_mime_type',
                'attachment_size',
            ]);
        $readCount = Message::query()
            ->where('sender_id', $user->id)
            ->where('receiver_id', $currentUserId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        $unreadCount = Message::query()
            ->where('receiver_id', $currentUserId)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'read_count' => $readCount,
            'participant' => [
                'id' => $user->id,
                'name' => $user->username ?: 'Unknown user',
                'avatar' => $this->avatarUrl($user->profile?->avatar),
            ],
            'can_send' => $canSend,
            'can_call' => $canSend,
            'messages' => $messages
                ->map(fn (Message $message): array => $this->serializeMessage($message, $currentUserId))
                ->values(),
        ]);
    }

    public function send(Request $request, User $user)
    {
        $currentUserId = (int) Auth::id();
        abort_if($user->id === $currentUserId, 404);
        abort_unless(
            Auth::user()->canDirectMessageWith($user),
            403,
            __('Interactions between teachers and students are disabled.')
        );
        abort_if(UserBlock::blocksEitherWay($currentUserId, (int) $user->id), 403, 'Messaging is unavailable because one of you blocked the other.');

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000', 'required_without:file'],
            'file' => [
                'nullable',
                'file',
                'max:5120',
                'mimetypes:'.implode(',', self::ALLOWED_ATTACHMENT_MIME_TYPES),
                'required_without:message',
            ],
        ], [
            'message.required_without' => __('A message or file is required.'),
            'file.required_without' => __('A message or file is required.'),
            'file.max' => __('The file must be 5 MB or smaller.'),
            'file.mimetypes' => __('This file type is not supported.'),
        ]);

        $file = $request->file('file');
        $message = DB::transaction(function () use ($currentUserId, $user, $validated, $file): Message {
            $attachmentAttributes = [];

            if ($file) {
                $path = $file->storeAs('message-attachments', (string) Str::uuid(), 'public');
                if (! is_string($path) || $path === '') {
                    throw new RuntimeException('Unable to store the message attachment.');
                }

                $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?: 'attachment';

                $attachmentAttributes = [
                    'attachment_path' => $path,
                    'attachment_name' => mb_substr($originalName, 0, 255),
                    'attachment_mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'attachment_size' => $file->getSize(),
                ];
            }

            $message = new Message([
                'sender_id' => $currentUserId,
                'receiver_id' => $user->id,
                'message' => trim((string) ($validated['message'] ?? '')),
            ]);
            $message->forceFill($attachmentAttributes);
            $message->save();

            return $message;
        })->load(['sender:id,username,name', 'sender.profile']);

        return response()->json([
            'message' => $this->serializeMessage($message, $currentUserId),
        ], 201);
    }

    public function block(User $user)
    {
        abort_if((int) $user->id === (int) Auth::id(), 404);

        UserBlock::block((int) $user->id, (int) Auth::id());

        return back()->with('status', __('User blocked. Messages between you are disabled.'));
    }

    public function unblock(User $user)
    {
        abort_if((int) $user->id === (int) Auth::id(), 404);

        UserBlock::unblock((int) $user->id, (int) Auth::id());

        return back()->with('status', __('User unblocked.'));
    }

    public function destroy(Message $message)
    {
        abort_unless(
            (int) $message->sender_id === (int) Auth::id()
                || (int) $message->receiver_id === (int) Auth::id(),
            403
        );
        abort_if($message->call_event !== null, 404);
        $this->assertCanAccessConversation($message);

        DB::transaction(function () use ($message): void {
            if ($message->attachment_path && ! Storage::disk('public')->delete($message->attachment_path)) {
                throw new RuntimeException('Unable to delete the message attachment.');
            }

            $message->delete();
        });

        if (request()->expectsJson()) {
            return response()->json(['deleted' => $message->id]);
        }

        return back()->with('status', 'Message deleted.');
    }

    public function update(Request $request, Message $message)
    {
        abort_unless((int) $message->sender_id === (int) Auth::id(), 403);
        abort_if($message->call_event !== null, 404);
        $this->assertCanAccessConversation($message);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $message->update(['message' => trim($validated['message'])]);
        $message->load(['sender:id,username,name', 'sender.profile']);

        return response()->json([
            'message' => $this->serializeMessage($message, (int) Auth::id()),
        ]);
    }

    public function downloadAttachment(Message $message): Response
    {
        return $this->attachmentResponse($message, false);
    }

    public function previewAttachment(Message $message): Response
    {
        return $this->attachmentResponse($message, true);
    }

    private function serializeMessage(Message $message, int $currentUserId): array
    {
        $sender = $message->sender;
        $attachmentMimeType = $message->attachment_mime_type;

        return [
            'id' => $message->id,
            'body' => $message->message,
            'call_event' => $message->call_event,
            'call_media_type' => $message->call_media_type,
            'attachment' => $message->attachment_path ? [
                'name' => $message->attachment_name ?: 'attachment',
                'mime_type' => $attachmentMimeType,
                'size' => (int) $message->attachment_size,
                'is_image' => in_array($attachmentMimeType, self::INLINE_IMAGE_MIME_TYPES, true),
                'download_url' => route('messages.attachments.download', $message),
                'preview_url' => in_array($attachmentMimeType, self::INLINE_IMAGE_MIME_TYPES, true)
                    ? route('messages.attachments.preview', $message)
                    : null,
            ] : null,
            'sent_at' => \App\Support\LocalizedValue::dateTime($message->created_at),
            'datetime' => $message->created_at?->toIso8601String(),
            'is_mine' => (int) $message->sender_id === $currentUserId,
            'update_url' => route('messages.update', $message),
            'delete_url' => route('messages.destroy', $message),
            'translate_url' => route('messages.translate', $message),
            'sender' => [
                'name' => $sender?->username ?: 'Unknown user',
                'username' => $sender?->username ?: 'Unknown user',
                'avatar' => $this->avatarUrl($sender?->profile?->avatar),
                'profile_url' => $sender ? route('profile.show', $sender->id) : null,
            ],
        ];
    }

    private function attachmentResponse(Message $message, bool $preview): Response
    {
        abort_unless(
            (int) $message->sender_id === (int) Auth::id()
                || (int) $message->receiver_id === (int) Auth::id(),
            403
        );
        $this->assertCanAccessConversation($message);
        abort_unless(
            $message->attachment_path
                && str_starts_with($message->attachment_path, 'message-attachments/'),
            404
        );

        $storedFile = StoredFile::query()->where('path', $message->attachment_path)->firstOrFail();
        $mimeType = $storedFile->mime_type ?: 'application/octet-stream';
        $isInlineImage = in_array($mimeType, self::INLINE_IMAGE_MIME_TYPES, true);
        abort_unless(! $preview || $isInlineImage, 404);

        $filename = $message->attachment_name ?: 'attachment';
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'attachment';
        $fallbackName = trim($fallbackName, '._-') ?: 'attachment';
        $disposition = $preview
            ? ResponseHeaderBag::DISPOSITION_INLINE
            : ResponseHeaderBag::DISPOSITION_ATTACHMENT;
        $contentDisposition = (new ResponseHeaderBag())->makeDisposition(
            $disposition,
            $filename,
            $fallbackName,
        );

        return response($storedFile->content, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (int) $storedFile->size,
            'Content-Disposition' => $contentDisposition,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function assertCanAccessConversation(Message $message): void
    {
        $currentUserId = (int) Auth::id();
        $otherUser = (int) $message->sender_id === $currentUserId
            ? $message->receiver
            : $message->sender;

        abort_unless(
            $otherUser && Auth::user()->canDirectMessageWith($otherUser),
            403,
            __('Interactions between teachers and students are disabled.')
        );
    }

    private function avatarUrl(?string $avatar): ?string
    {
        if (! $avatar) {
            return null;
        }

        return str_starts_with($avatar, 'https://') || str_starts_with($avatar, 'http://')
            ? $avatar
            : asset('storage/' . ltrim($avatar, '/'));
    }

    private function conversationMessages(int $currentUserId, User $user): Builder
    {
        return Message::query()->where(function ($query) use ($currentUserId, $user): void {
            $query->where(function ($query) use ($currentUserId, $user): void {
                $query->where('sender_id', $currentUserId)
                    ->where('receiver_id', $user->id);
            })->orWhere(function ($query) use ($currentUserId, $user): void {
                $query->where('sender_id', $user->id)
                    ->where('receiver_id', $currentUserId);
            });
        });
    }
}
