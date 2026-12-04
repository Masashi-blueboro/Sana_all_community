<?php

namespace App\Providers;

use App\Http\Middleware\TrackUserPresence;
use App\Models\Comment;
use App\Models\Category;
use App\Models\Community;
use App\Models\Event;
use App\Models\Follow;
use App\Models\Help;
use App\Models\Message;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\SiteSetting;
use App\Services\MissingTranslationService;
use App\Support\DatabaseFileAdapter;
use App\Support\DatabaseTranslationLoader;
use Illuminate\Filesystem\FilesystemAdapter as LaravelFilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use App\Services\LocalizedPolicyService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MissingTranslationService::class);
        $this->app->singleton(LocalizedPolicyService::class);
        $this->app->extend('translation.loader', fn ($loader) => new DatabaseTranslationLoader($loader));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Storage::extend('database', function ($app, $config) {
            $adapter = new DatabaseFileAdapter;

            return new LaravelFilesystemAdapter(new Filesystem($adapter), $adapter, $config);
        });

        $isRenderRequest = ! app()->runningInConsole()
            && str_ends_with((string) request()->getHost(), '.onrender.com');

        if (config('app.env') === 'production' || $isRenderRequest) {
            URL::forceScheme('https');
        }

        Lang::handleMissingKeysUsing(function (
            string $key,
            array $replace,
            ?string $locale,
            bool $fallback,
        ): ?string {
            return app(MissingTranslationService::class)->translate($key, $locale);
        });

        Relation::morphMap([
            'comment' => Comment::class,
            'category' => Category::class,
            'community' => Community::class,
            'event' => Event::class,
        ]);

        View::composer('layouts.app', function ($view): void {
            $currentUserId = Auth::id();
            /** @var User|null $currentUser */
            $currentUser = Auth::user();
            $storedOrder = json_decode((string) SiteSetting::get('header_category_order', ''), true);
            $categoryOrder = array_values(array_filter(is_array($storedOrder) ? $storedOrder : ['Events', 'Meet up', 'Sports', 'Exchange', 'Jobs', 'Help']));
            $categoryOrder = $categoryOrder ?: ['Events', 'Meet up', 'Sports', 'Exchange', 'Jobs', 'Help'];
            $storedCategories = Category::query()
                ->whereIn('name', $categoryOrder)
                ->with(['translations' => fn ($query) => $query->where('field', 'name')->where('target_language', app()->getLocale())])
                ->get()
                // Treat lowercase database names (such as sports) as the same category
                ->keyBy(fn (Category $category) => mb_strtolower($category->name));
            $categories = collect($categoryOrder)->mapWithKeys(function (string $label) use ($storedCategories): array {
                $category = $storedCategories->get(mb_strtolower($label));

                // Localize categories not in the database using the available translations
                // For English, use the label from the configured order instead of the database value (such as sports).
                $name = app()->getLocale() === 'en'
                    ? $label
                    : ($category?->localized_name ?? Category::localizeName($label));

                return [$category?->id ?? $label => $name];
            });
            $unreadMessageSenderIds = $currentUserId
                ? Message::query()
                    ->where('receiver_id', $currentUserId)
                    ->whereNull('read_at')
                    ->pluck('sender_id')
                    ->map(fn ($senderId): int => (int) $senderId)
                    ->all()
                : [];
            $chats = $currentUserId
                ? Message::with(['sender:id,username', 'sender.profile', 'receiver:id,username', 'receiver.profile'])
                    ->where(function ($query) use ($currentUserId): void {
                        $query->where('sender_id', $currentUserId)
                            ->orWhere('receiver_id', $currentUserId);
                    })
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get()
                    ->unique(fn (Message $message) => (int) $message->sender_id === (int) $currentUserId
                        ? $message->receiver_id
                        : $message->sender_id)
                    ->filter(function (Message $message) use ($currentUserId, $currentUser): bool {
                        $participant = (int) $message->sender_id === $currentUserId
                            ? $message->receiver
                            : $message->sender;

                        return $participant !== null
                            && $currentUser?->canDirectMessageWith($participant);
                    })
                    ->map(function (Message $message) use ($currentUserId, $unreadMessageSenderIds): array {
                        $participant = (int) $message->sender_id === (int) $currentUserId
                            ? $message->receiver
                            : $message->sender;

                        return [
                            'participant' => $participant,
                            'last_message' => $message,
                            'has_unread' => $participant !== null
                                && in_array((int) $participant->id, $unreadMessageSenderIds, true),
                        ];
                    })
                    ->filter(fn (array $chat): bool => $chat['participant'] !== null)
                    ->values()
                : collect();

            $notifications = $currentUserId
                ? UserNotification::query()
                    ->where('user_id', $currentUserId)
                    ->whereNull('read_at')
                    // Exclude community notifications and comments/contact messages shown in their own sections from the bell
                    ->notCommunityHeaderFilter()
                    ->whereNotIn('type', ['event_comment', 'admin_contact'])
                    ->with('related')
                    ->latest()
                    ->limit(5)
                    ->get()
                : collect();
            $unreadNotificationCount = $currentUserId
                ? UserNotification::query()
                    ->where('user_id', $currentUserId)
                    ->whereNull('read_at')
                    // Exclude community notifications and comments/contact messages shown in their own sections from the bell
                    ->notCommunityHeaderFilter()
                    ->whereNotIn('type', ['event_comment', 'admin_contact'])
                    ->count()
                : 0;
            $unreadMessagesCount = $currentUserId
                ? Message::query()
                    ->where('receiver_id', $currentUserId)
                    ->whereNull('read_at')
                    ->count()
                    + UserNotification::query()
                        ->where('user_id', $currentUserId)
                        ->where('type', 'event_comment')
                        ->whereNull('read_at')
                        ->count()
                    + ($currentUserId && Auth::user()?->role === 'admin'
                        ? UserNotification::query()
                            ->where('user_id', $currentUserId)
                            ->where('type', 'admin_contact')
                            ->whereNull('read_at')
                            ->count()
                        : 0)
                : 0;
            $eventCommentNotifications = $currentUserId
                ? UserNotification::query()
                    ->where('user_id', $currentUserId)
                    ->whereNull('read_at')
                    ->where('type', 'event_comment')
                    ->with('related')
                    ->latest()
                    ->limit(5)
                    ->get()
                : collect();
            $adminContactNotifications = $currentUserId && Auth::user()?->role === 'admin'
                ? UserNotification::query()
                    ->where('user_id', $currentUserId)
                    ->whereNull('read_at')
                    ->where('type', 'admin_contact')
                    ->with('related')
                    ->latest()
                    ->limit(5)
                    ->get()
                : collect();
            $communityNotificationCount = $currentUserId
                ? UserNotification::query()
                    ->where('user_id', $currentUserId)
                    ->whereNull('read_at')
                    ->communityHeaderFilter()
                    ->count()
                : 0;
            // Hide read notifications from the community notifications section (older items remain available under Show All)
            $communityNotifications = $currentUserId
                ? UserNotification::query()
                    ->where('user_id', $currentUserId)
                    ->whereNull('read_at')
                    ->communityHeaderFilter()
                    ->with('related')
                    ->latest()
                    ->limit(5)
                    ->get()
                : collect();
            $hasMyEvents = $currentUserId
                ? Event::query()->where('owner_id', $currentUserId)->exists()
                : false;
            $hasMyCommunities = $currentUserId
                ? Community::query()
                    ->where('owner_id', $currentUserId)
                    ->orWhereHas('memberships', fn ($query) => $query
                        ->where('user_id', $currentUserId)
                        ->where('status', 'approved'))
                    ->exists()
                : false;
            $followedRecipientIds = $currentUserId
                ? Follow::query()->where('follower_id', $currentUserId)->pluck('following_id')->all()
                : [];
            $messageRecipients = $currentUserId
                ? User::query()
                    ->with('profile')
                    ->where('id', '!=', $currentUserId)
                    ->orderByRaw(
                        'CASE WHEN id IN (SELECT following_id FROM follows WHERE follower_id = ?) THEN 0 ELSE 1 END',
                        [$currentUserId]
                    )
                    ->inRandomOrder()
                    ->get(['id', 'username'])
                    ->filter(fn (User $recipient): bool => $currentUser?->canDirectMessageWith($recipient))
                : collect();
            // Consider users with activity in the last five minutes to be online
            $onlineUserIds = DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(5)->getTimestamp())
                ->distinct()
                ->pluck('user_id')
                ->map(fn ($userId): int => (int) $userId)
                ->all();
            // Also use cached activity records so this works with non-database session drivers (such as file)
            $presenceCandidateIds = $messageRecipients->pluck('id')
                ->merge(collect($chats)->map(fn ($chat) => $chat['participant']->id ?? null))
                ->filter()
                ->unique()
                ->values();
            $presenceKeys = $presenceCandidateIds->mapWithKeys(fn ($id): array => [TrackUserPresence::cacheKey((int) $id) => (int) $id]);
            $cachedOnlineIds = collect(Cache::many($presenceKeys->keys()->all()))
                ->filter()
                ->keys()
                ->map(fn ($key): int => $presenceKeys[$key])
                ->all();
            $onlineUserIds = array_values(array_unique(array_merge($onlineUserIds, $cachedOnlineIds)));
            $followedMessageRecipients = $messageRecipients->whereIn('id', $followedRecipientIds)->values();
            $otherMessageRecipients = $messageRecipients->whereNotIn('id', $followedRecipientIds)->values();

            $policySettings = SiteSetting::query()
                ->whereIn('key', [
                    'policy_terms', 'policy_guidelines', 'policy_report', 'policy_event',
                    'policy_job', 'policy_advertising', 'policy_p2p',
                ])
                ->pluck('value', 'key')
                ->mapWithKeys(fn ($value, $key): array => [str_replace('policy_', '', $key) => $value])
                ->all();

            $view->with([
                'categories' => $categories,
                'chats' => $chats,
                'followedMessageRecipients' => $followedMessageRecipients,
                'onlineUserIds' => $onlineUserIds,
                'otherMessageRecipients' => $otherMessageRecipients,
                'notifications' => $notifications,
                'unreadNotificationCount' => $unreadNotificationCount,
                'unreadMessagesCount' => $unreadMessagesCount,
                'eventCommentNotifications' => $eventCommentNotifications,
                'adminContactNotifications' => $adminContactNotifications,
                'communityNotificationCount' => $communityNotificationCount,
                'communityNotifications' => $communityNotifications,
                'hasMyEvents' => $hasMyEvents,
                'hasMyCommunities' => $hasMyCommunities,
                'siteSettings' => SiteSetting::query()->pluck('value', 'key'),
                'localizedPolicies' => app(LocalizedPolicyService::class)->localizedPolicies($policySettings, app()->getLocale()),
            ]);
        });

        // Event Page
        View::composer('events.partials.sidebar', function ($view) {
            $hasMyEvents = Auth::check()
                && Event::where('owner_id', Auth::id())->whereNull('community_id')->exists();

            $view->with('hasMyEvents', $hasMyEvents);
        });

        View::composer('helps.partials.sidebar', function ($view) {
            $hasMyHelps = Auth::check()
                && Help::where('user_id', Auth::id())->exists();

            $view->with('hasMyHelps', $hasMyHelps);
        });

        // Choose either Bootstrap 5 or Bootstrap 4 depending on your frontend
        Paginator::useBootstrapFour(); 
        // or Paginator::useBootstrapFour();

        // Pass data to shared components that include the header (for example, layouts.app or partials.header)
        View::composer(['layouts.app', 'partials.header'], function ($view) {
        
        $userId = Auth::id();
        $sessionId = session()->getId();

        // 1. Get the IDs of categories frequently viewed by the signed-in user or guest over the last 30 days
        $frequentCategoryIds = DB::table('category_views')
            ->select('category_id')
            ->where(function($query) use ($userId, $sessionId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('session_id', $sessionId);
                }
            })
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('category_id')
            ->orderByRaw('COUNT(*) DESC')
            ->take(3) // Top three for shortcuts
            ->pluck('category_id');

        // 2. Get the corresponding category models (use the default categories if there is no data)
        if ($frequentCategoryIds->isNotEmpty()) {
            // Keep the most-viewed order without MySQL-specific FIELD(), so this also works with SQLite tests
            $personalizedCategories = Category::whereIn('id', $frequentCategoryIds)
                ->with(['translations' => fn ($query) => $query
                    ->where('field', 'name')
                    ->where('target_language', app()->getLocale())])
                ->get()
                ->sortBy(fn (Category $category) => $frequentCategoryIds->search($category->id))
                ->values();
        } else {
            // Show the overall popular categories by default when there is no view history
            $popularIds = DB::table('category_views')
                ->select('category_id')
                ->groupBy('category_id')
                ->orderByRaw('COUNT(*) DESC')
                ->take(3)
                ->pluck('category_id');
                
            $personalizedCategories = Category::whereIn('id', $popularIds)
                ->with(['translations' => fn ($query) => $query
                    ->where('field', 'name')
                    ->where('target_language', app()->getLocale())])
                ->get();
        }

        // Pass the categories to the view as an array
        $view->with('headerShortcuts', $personalizedCategories);
        });
    }
}
