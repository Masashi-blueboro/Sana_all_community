<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\PushSubscription;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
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
            Str::limit($model->message ?? '', 120),
            route('messages.conversation', $model->sender_id),
        );
    }

    public function handle(): void
    {
        $subscriptions = PushSubscription::where('user_id', $this->userId)->get();
        if ($subscriptions->isEmpty() || ! config('webpush.public_key') || ! config('webpush.private_key')) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ],
        ]);

        $payload = json_encode([
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'tag' => $this->key,
            'count' => User::find($this->userId)?->unreadAlertCount() ?? 0,
        ], JSON_UNESCAPED_UNICODE);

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
            }
        }
    }
}
