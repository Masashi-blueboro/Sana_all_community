<?php

namespace App\Http\Controllers;

use App\Jobs\SendWebPushJob;
use App\Models\Message;
use App\Models\MessageCall;
use App\Models\MessageCallCandidate;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageCallController extends Controller
{
    private const RING_TIMEOUT_SECONDS = 45;

    private const ACTIVE_TIMEOUT_SECONDS = 90;

    private const MAX_CANDIDATES_PER_PARTICIPANT = 128;

    public function store(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'media_type' => ['required', 'in:audio,video'],
            'offer_sdp' => ['required', 'string', 'max:200000'],
        ]);
        /** @var User $caller */
        $caller = $request->user();
        $this->ensureCanCall($caller, $user);

        $participantIds = [(int) $caller->id, (int) $user->id];
        sort($participantIds);

        $call = DB::transaction(function () use ($caller, $user, $validated, $participantIds): ?MessageCall {
            User::query()
                ->whereIn('id', $participantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $this->expireStaleCallsForUsers($participantIds);
            $this->ensureCanCall($caller, $user);

            if ($this->hasActiveCallForUsers($participantIds)) {
                return null;
            }

            $call = MessageCall::query()->create([
                'caller_id' => $caller->id,
                'callee_id' => $user->id,
                'media_type' => $validated['media_type'],
                'status' => 'ringing',
                'offer_sdp' => $validated['offer_sdp'],
                'expires_at' => now()->addSeconds(self::RING_TIMEOUT_SECONDS),
                'caller_last_seen_at' => now(),
            ]);

            $this->recordCallEvent(
                (int) $caller->id,
                (int) $user->id,
                $call->media_type,
                'started',
            );

            return $call;
        });

        if (! $call) {
            return response()->json(['message' => 'One of the participants is already on a call.'], 409);
        }

        dispatch(SendWebPushJob::forMessageCall($call, $caller, $user))->afterResponse();

        return response()->json([
            'call' => [
                'id' => $call->id,
                'status' => $call->status,
                'expires_at' => $call->expires_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function failure(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'media_type' => ['required', 'in:audio,video'],
        ]);
        /** @var User $caller */
        $caller = $request->user();
        $this->ensureCanCall($caller, $user);

        $this->recordCallEvent(
            (int) $caller->id,
            (int) $user->id,
            $validated['media_type'],
            'failed',
        );

        return response()->json(['logged' => true], 201);
    }

    public function incoming(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->expireStaleCallsForUsers([(int) $user->id]);

        $call = MessageCall::query()
            ->with('caller:id,username')
            ->where('callee_id', $user->id)
            ->where('status', 'ringing')
            ->where('expires_at', '>', now())
            ->oldest('created_at')
            ->first();

        if (! $call) {
            return response()->json(['call' => null]);
        }

        if (! $call->caller || ! $this->canCall($user, $call->caller)) {
            $call->delete();

            return response()->json(['call' => null]);
        }

        return response()->json([
            'call' => [
                'id' => $call->id,
                'caller_id' => $call->caller_id,
                'caller_name' => $call->caller->username ?: 'Unknown user',
                'media_type' => $call->media_type,
            ],
        ]);
    }

    public function answer(Request $request, MessageCall $call): JsonResponse
    {
        $validated = $request->validate([
            'answer_sdp' => ['required', 'string', 'max:200000'],
        ]);
        /** @var User $user */
        $user = $request->user();
        abort_unless((int) $call->callee_id === (int) $user->id, 403);

        return DB::transaction(function () use ($call, $user, $validated): JsonResponse {
            $lockedCall = MessageCall::query()
                ->lockForUpdate()
                ->find($call->getKey());

            if (! $lockedCall) {
                return response()->json(['message' => 'This call has expired.'], 410);
            }

            $partner = $this->participantFor($lockedCall, (int) $user->id);
            if (! $this->canCall($user, $partner)) {
                $lockedCall->delete();

                return response()->json(['message' => 'Calls are unavailable between these users.'], 403);
            }

            if ($lockedCall->status !== 'ringing') {
                return response()->json(['message' => 'This call has already been answered or ended.'], 409);
            }

            if ($lockedCall->expires_at->isPast()) {
                $this->recordCallEvent(
                    (int) $lockedCall->caller_id,
                    (int) $lockedCall->callee_id,
                    $lockedCall->media_type,
                    'failed',
                );
                $lockedCall->delete();

                return response()->json(['message' => 'This call has expired.'], 410);
            }

            $lockedCall->update([
                'status' => 'accepted',
                'answer_sdp' => $validated['answer_sdp'],
                'callee_last_seen_at' => now(),
            ]);

            return response()->json(['status' => $lockedCall->status]);
        });
    }

    public function candidate(Request $request, MessageCall $call): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'candidate' => ['required', 'array'],
            'candidate.candidate' => ['required', 'string', 'max:4096'],
            'candidate.sdpMid' => ['nullable', 'string', 'max:255'],
            'candidate.sdpMLineIndex' => ['nullable', 'integer', 'min:0', 'max:255'],
            'candidate.usernameFragment' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($call, $user, $validated): JsonResponse {
            $lockedCall = MessageCall::query()
                ->lockForUpdate()
                ->find($call->getKey());

            if (! $lockedCall) {
                return response()->json(['message' => 'This call has ended.'], 410);
            }

            $partner = $this->participantFor($lockedCall, (int) $user->id);
            if (! $this->canCall($user, $partner)) {
                $lockedCall->delete();

                return response()->json(['message' => 'Calls are unavailable between these users.'], 403);
            }

            if ($lockedCall->status === 'ringing' && $lockedCall->expires_at->isPast()) {
                $this->recordCallEvent(
                    (int) $lockedCall->caller_id,
                    (int) $lockedCall->callee_id,
                    $lockedCall->media_type,
                    'failed',
                );
                $lockedCall->delete();

                return response()->json(['message' => 'This call has expired.'], 410);
            }

            abort_unless(in_array($lockedCall->status, ['ringing', 'accepted'], true), 409);

            if ($lockedCall->candidates()->where('sender_id', $user->id)->count() >= self::MAX_CANDIDATES_PER_PARTICIPANT) {
                return response()->json(['message' => 'The call has reached its signaling limit.'], 429);
            }

            MessageCallCandidate::query()->create([
                'call_id' => $lockedCall->id,
                'sender_id' => $user->id,
                'candidate' => $validated['candidate'],
            ]);

            return response()->json(['accepted' => true], 201);
        });
    }

    public function poll(Request $request, MessageCall $call): JsonResponse
    {
        $validated = $request->validate([
            'after_signal_id' => ['sometimes', 'integer', 'min:0'],
        ]);
        /** @var User $user */
        $user = $request->user();
        $partner = $this->authorizeCall($call, $user);

        if ($this->staleCallEvent($call) !== null) {
            $terminalStatus = $this->expireStaleCall((string) $call->getKey());
            if ($terminalStatus !== null) {
                return response()->json([
                    'call' => ['status' => $terminalStatus],
                    'signals' => [],
                ]);
            }

            $call->refresh();
        }

        if ($call->status === 'accepted') {
            $ownLastSeen = (int) $call->caller_id === (int) $user->id
                ? 'caller_last_seen_at'
                : 'callee_last_seen_at';
            $partnerLastSeen = (int) $call->caller_id === (int) $user->id
                ? $call->callee_last_seen_at
                : $call->caller_last_seen_at;

            if (! $partnerLastSeen || $partnerLastSeen->lt(now()->subSeconds(self::ACTIVE_TIMEOUT_SECONDS))) {
                $terminalStatus = $this->expireStaleCall((string) $call->getKey());
                if ($terminalStatus !== null) {
                    return response()->json([
                        'call' => ['status' => $terminalStatus],
                        'signals' => [],
                    ]);
                }

                $call->refresh();
            }

            $call->forceFill([$ownLastSeen => now()])->save();
            $call->refresh();
        }

        $afterSignalId = (int) ($validated['after_signal_id'] ?? 0);
        $signals = $call->candidates()
            ->where('sender_id', '!=', $user->id)
            ->where('id', '>', $afterSignalId)
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'candidate']);

        return response()->json([
            'call' => [
                'id' => $call->id,
                'status' => $call->status,
                'media_type' => $call->media_type,
                'offer_sdp' => (int) $call->callee_id === (int) $user->id ? $call->offer_sdp : null,
                'answer_sdp' => (int) $call->caller_id === (int) $user->id ? $call->answer_sdp : null,
                'participant_name' => $partner->username ?: 'Unknown user',
            ],
            'signals' => $signals,
        ]);
    }

    public function update(Request $request, MessageCall $call): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:declined,cancelled,ended,failed'],
        ]);
        /** @var User $user */
        $user = $request->user();
        $status = $validated['status'];

        return DB::transaction(function () use ($call, $user, $status): JsonResponse {
            $lockedCall = MessageCall::query()
                ->lockForUpdate()
                ->find($call->getKey());

            if (! $lockedCall) {
                return response()->json(['message' => 'This call has ended.'], 404);
            }

            $partner = $this->participantFor($lockedCall, (int) $user->id);

            if ($status === 'declined') {
                abort_unless(
                    (int) $lockedCall->callee_id === (int) $user->id && $lockedCall->status === 'ringing',
                    403
                );
            } elseif ($status === 'cancelled') {
                abort_unless(
                    (int) $lockedCall->caller_id === (int) $user->id && $lockedCall->status === 'ringing',
                    403
                );
            } elseif ($status === 'failed') {
                abort_unless(in_array($lockedCall->status, ['ringing', 'accepted'], true), 409);
            } else {
                abort_unless(in_array($lockedCall->status, ['ringing', 'accepted'], true), 409);
            }

            $this->recordCallEvent(
                (int) $user->id,
                (int) $partner->id,
                $lockedCall->media_type,
                $status === 'ended' ? 'ended' : 'failed',
            );
            $lockedCall->delete();

            return response()->json(['status' => $status]);
        });
    }

    private function ensureCanCall(User $first, User $second): void
    {
        abort_unless($this->canCall($first, $second), 403, 'Calls are unavailable between these users.');
    }

    private function canCall(User $first, User $second): bool
    {
        return (int) $first->id !== (int) $second->id
            && $first->canDirectMessageWith($second)
            && $second->canDirectMessageWith($first)
            && ! UserBlock::blocksEitherWay((int) $first->id, (int) $second->id);
    }

    private function authorizeCall(MessageCall $call, User $user): User
    {
        $partner = $this->participantFor($call, (int) $user->id);

        if (! $this->canCall($user, $partner)) {
            $call->delete();
            abort(403, 'Calls are unavailable between these users.');
        }

        return $partner;
    }

    private function participantFor(MessageCall $call, int $userId): User
    {
        if ((int) $call->caller_id === $userId) {
            return $call->callee()->firstOrFail();
        }

        if ((int) $call->callee_id === $userId) {
            return $call->caller()->firstOrFail();
        }

        abort(404);
    }

    private function hasActiveCallForUsers(array $userIds): bool
    {
        return MessageCall::query()
            ->whereIn('status', ['ringing', 'accepted'])
            ->where(function ($query) use ($userIds): void {
                $query->whereIn('caller_id', $userIds)
                    ->orWhereIn('callee_id', $userIds);
            })
            ->exists();
    }

    private function expireStaleCallsForUsers(array $userIds): void
    {
        $activeCalls = MessageCall::query()
            ->whereIn('status', ['ringing', 'accepted'])
            ->where(function ($query) use ($userIds): void {
                $query->whereIn('caller_id', $userIds)
                    ->orWhereIn('callee_id', $userIds);
            })
            ->get();

        foreach ($activeCalls as $call) {
            if ($this->staleCallEvent($call) !== null) {
                $this->expireStaleCall((string) $call->getKey());
            }
        }
    }

    private function staleCallEvent(MessageCall $call): ?string
    {
        if ($call->status === 'ringing' && $call->expires_at->isPast()) {
            return 'failed';
        }

        if (
            $call->status === 'accepted'
            && (
                ! $call->caller_last_seen_at
                || ! $call->callee_last_seen_at
                || $call->caller_last_seen_at->lt(now()->subSeconds(self::ACTIVE_TIMEOUT_SECONDS))
                || $call->callee_last_seen_at->lt(now()->subSeconds(self::ACTIVE_TIMEOUT_SECONDS))
            )
        ) {
            return 'ended';
        }

        return null;
    }

    private function expireStaleCall(string $callId): ?string
    {
        return DB::transaction(function () use ($callId): ?string {
            $call = MessageCall::query()->lockForUpdate()->find($callId);
            if (! $call) {
                return 'ended';
            }

            $event = $this->staleCallEvent($call);
            if ($event === null) {
                return null;
            }

            $this->recordCallEvent(
                (int) $call->caller_id,
                (int) $call->callee_id,
                $call->media_type,
                $event,
            );
            $call->delete();

            return $event === 'failed' ? 'missed' : 'ended';
        });
    }

    private function recordCallEvent(int $senderId, int $receiverId, string $mediaType, string $event): Message
    {
        $message = match ($event) {
            'started' => __('Call started'),
            'ended' => __('Call ended'),
            'failed' => __('Unable to connect the call.'),
        };

        return Message::query()->create([
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'message' => $message,
            'read_at' => now(),
            'call_event' => $event,
            'call_media_type' => $mediaType,
        ]);
    }
}
