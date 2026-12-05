<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\MessageCall;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\App;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SendWebPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $userId,
        public string $key,
        public string $title,
        public string $body,
        public string $url,
        public ?string $messageCallId = null,
        public ?string $callerName = null,
        public array $actions = [],
        public ?string $messageId = null,
    ) {
    }

    /**
     * Builds the payload for a notification or message model.
     */
    public static function fromModel(UserNotification|Message $model, int $userId): self
    {
        if ($model instanceof UserNotification) {
            return new self(
                $userId,
                'notification-'.$model->id,
                $model->localized_title ?: $model->title ?: __('New notification'),
                Str::limit($model->localized_message ?: $model->message ?: '', 120),
                route('notifications.show', $model),
            );
        }

        $model->loadMissing('sender:id,name');

        return new self(
            $userId,
            'message-'.$model->id,
            $model->sender?->name ?? __('New message'),
            Str::limit($model->message ?: (
                $model->attachment_name
                    ? __('Shared a file: :name', ['name' => $model->attachment_name])
                    : ''
            ), 120),
            route('messages.index'),
            messageId: (string) $model->id,
        );
    }

    public static function forMessageCall(MessageCall $call, User $caller, User $callee): self
    {
        $previousLocale = App::getLocale();
        $locale = $callee->preferred_language;
        $supportedLocales = config('app.supported_locales', []);
        App::setLocale(is_string($locale) && array_key_exists($locale, $supportedLocales)
            ? $locale
            : config('app.locale'));

        try {
            $callerName = $caller->username ?: __('Unknown user');
            $mediaLabel = $call->media_type === 'video' ? __('Video call') : __('Voice call');

            return new self(
                (int) $callee->id,
                'message-call-'.$call->getKey(),
                __('Incoming call'),
                __(':name is calling you (:type).', ['name' => $callerName, 'type' => $mediaLabel]),
                route('messages.index'),
                (string) $call->getKey(),
                $callerName,
                [
                    ['action' => 'answer', 'title' => __('Answer')],
                    ['action' => 'decline', 'title' => __('Decline')],
                ],
            );
        } finally {
            App::setLocale($previousLocale);
        }
    }

    public function handle(): void
    {
        $messageCall = null;
        if ($this->messageCallId !== null) {
            $messageCall = MessageCall::query()
                ->with('caller:id,username,role')
                ->whereKey($this->messageCallId)
                ->where('callee_id', $this->userId)
                ->where('status', 'ringing')
                ->where('expires_at', '>', now())
                ->first();

            if (! $messageCall) {
                return;
            }

            $recipient = User::query()->find($this->userId);
            if (! $recipient || ! $messageCall->caller?->canDirectMessageWith($recipient)) {
                return;
            }
        }

        if ($this->messageId !== null) {
            $message = Message::query()->with(['sender:id,role', 'receiver:id,role'])->find($this->messageId);
            if (
                ! $message
                || ! $message->sender
                || ! $message->receiver
                || (int) $message->receiver_id !== $this->userId
                || ! $message->sender->canDirectMessageWith($message->receiver)
            ) {
                return;
            }
        }

        $subscriptions = PushSubscription::where('user_id', $this->userId)->get();
        if (! config('webpush.public_key') || ! config('webpush.private_key')) {
            if ($messageCall) {
                Log::warning('Incoming call push skipped because VAPID keys are not configured.', [
                    'user_id' => $this->userId,
                    'call_id' => $messageCall->getKey(),
                ]);
            }

            return;
        }

        if ($subscriptions->isEmpty()) {
            if ($messageCall) {
                Log::notice('Incoming call push skipped because the recipient has no push subscriptions.', [
                    'user_id' => $this->userId,
                    'call_id' => $messageCall->getKey(),
                ]);
            }

            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ],
        ]);

        $payloadData = [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'tag' => $this->key,
            'count' => User::find($this->userId)?->unreadAlertCount() ?? 0,
        ];

        if ($messageCall) {
            $payloadData['kind'] = 'message_call';
            $payloadData['call'] = [
                'id' => (string) $messageCall->getKey(),
                'caller_id' => (int) $messageCall->caller_id,
                'caller_name' => $messageCall->caller?->username ?: $this->callerName,
                'media_type' => $messageCall->media_type,
            ];
            $payloadData['actions'] = $this->actions;
        }

        $payload = json_encode($payloadData, JSON_UNESCAPED_UNICODE);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                ]),
                $payload,
            );
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                Log::notice('Removed an expired push subscription.', [
                    'user_id' => $this->userId,
                    'notification_key' => $this->key,
                ]);
                continue;
            }

            if (! $report->isSuccess()) {
                Log::warning('Web push delivery failed.', [
                    'user_id' => $this->userId,
                    'notification_key' => $this->key,
                    'reason' => Str::limit($report->getReason(), 300),
                ]);
            }
        }
    }
}
