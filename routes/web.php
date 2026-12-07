<?php


use App\Http\Controllers\Admin\ContactController as AdminContactController;
use App\Http\Controllers\Admin\helpsController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MessageCallController;
use App\Http\Controllers\MessageTranslationController;
use App\Http\Controllers\ContentTranslationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\EventsController;
use App\Http\Controllers\Admin\CommunitiesController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\AccountDiscoveryController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityChatController;
use App\Http\Controllers\CommunityMembershipController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\LanguageController as AdminLanguageController;
use App\Http\Controllers\Admin\JobsController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HelpApplicationController;
use App\Http\Controllers\HelpBookmarkController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();

// Data without login

Route::get('/storage/{path}', [\App\Http\Controllers\StoredFileController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.show');
Route::get('/', [HomeController::class, 'index'])->name('index');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
Route::get('/search', [HomeController::class, 'search'])->name('search');
// Suggestions displayed below every search bar
Route::get('/search/suggest', \App\Http\Controllers\SearchSuggestionController::class)
    ->middleware('throttle:60,1')
    ->name('search.suggest');
Route::get('/browse', [BrowseController::class, 'index'])->name('browse.index');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('contact.store');
Route::post('/language', [LanguageController::class, 'update'])->name('language.update');
Route::get('/translate', [\App\Http\Controllers\TranslationController::class, 'index'])->name('translate');
Route::post('/translate', [\App\Http\Controllers\TranslationController::class, 'translate'])
    ->middleware('throttle:20,1')
    ->name('translate.store');
Route::post('/policies/{suffix}/translate', [\App\Http\Controllers\PolicyTranslationController::class, 'translate'])
    ->middleware('throttle:20,1')
    ->name('policies.translate');

// Login User Middleware (Daichi)

Route::group(['middleware' => 'auth'], function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings/email', [\App\Http\Controllers\SettingsController::class, 'updateEmail'])->name('settings.email.update');
    Route::patch('/settings/password', [\App\Http\Controllers\SettingsController::class, 'updatePassword'])->middleware('throttle:5,1')->name('settings.password.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/alerts', [NotificationController::class, 'alerts'])
        ->middleware('throttle:10,1')
        ->name('notifications.alerts');
    Route::post('/push/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('push.subscribe');
    Route::post('/push/unsubscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:10,1')
        ->name('push.unsubscribe');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');
    // Show joined communities under "Joined Communities" on the community list (redirect legacy URLs there)
    Route::get('/communities/joined', fn() => redirect()->route('community.index', ['filter' => 'joined']))->name('communities.joined');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/people', [AccountDiscoveryController::class, 'index'])->name('people.index');
    Route::post('/people/search', [AccountDiscoveryController::class, 'search'])
        ->middleware('throttle:10,1')
        ->name('people.search');
    Route::get('/messages/{user}/conversation', [MessageController::class, 'conversation'])
        ->name('messages.conversation');
    Route::get('/messages/calls/incoming', [MessageCallController::class, 'incoming'])
        ->middleware('throttle:30,1')
        ->name('messages.calls.incoming');
    Route::post('/messages/{user}/calls', [MessageCallController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('messages.calls.store');
    Route::post('/messages/{user}/calls/failure', [MessageCallController::class, 'failure'])
        ->middleware('throttle:6,1')
        ->name('messages.calls.failure');
    Route::post('/messages/calls/{call}/answer', [MessageCallController::class, 'answer'])
        ->middleware('throttle:30,1')
        ->name('messages.calls.answer');
    Route::post('/messages/calls/{call}/candidates', [MessageCallController::class, 'candidate'])
        ->middleware('throttle:120,1')
        ->name('messages.calls.candidates');
    Route::post('/messages/calls/{call}/poll', [MessageCallController::class, 'poll'])
        ->middleware('throttle:120,1')
        ->name('messages.calls.poll');
    Route::patch('/messages/calls/{call}', [MessageCallController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('messages.calls.update');
    Route::post('/messages/{user}', [MessageController::class, 'send'])
        ->middleware('throttle:20,1')
        ->name('messages.send');
    Route::get('/messages/{message}/attachment', [MessageController::class, 'downloadAttachment'])
        ->middleware('throttle:60,1')
        ->name('messages.attachments.download');
    Route::get('/messages/{message}/attachment/preview', [MessageController::class, 'previewAttachment'])
        ->middleware('throttle:60,1')
        ->name('messages.attachments.preview');
    Route::post('/messages/{message}/translate', [MessageTranslationController::class, 'direct'])
        ->middleware('throttle:20,1')
        ->name('messages.translate');
    Route::patch('/messages/{message}', [MessageController::class, 'update'])
        ->name('messages.update');
    Route::post('/messages/{user}/block', [MessageController::class, 'block'])
        ->name('messages.block');
    Route::post('/users/{user}/report', [ContactController::class, 'report'])
        ->middleware('throttle:5,10')
        ->name('users.report');
    Route::delete('/messages/{user}/block', [MessageController::class, 'unblock'])
        ->name('messages.unblock');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])
        ->name('messages.destroy');
    Route::get('messages/{user}', [MessageController::class, 'show'])->name('show');


    // Review(Masa)
    Route::group(['prefix' => 'review', 'as' => 'review.'], function () {
        Route::post('/{event}/store', [ReviewController::class, 'store'])->name('store');
        Route::delete('/{id}/destroy', [ReviewController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/edit', [ReviewController::class, 'edit'])->name('edit');
        Route::patch('/{id}/update', [ReviewController::class, 'update'])->name('update');
    });

    // Profile(daichi)
    Route::group(['prefix' => 'profile', 'as' => 'profile.'], function () {
        Route::get('/reviews/{type}/{id}/edit', [\App\Http\Controllers\ProfileReviewController::class, 'edit'])->where('type', 'event|host')->whereNumber('id')->name('reviews.edit');
        Route::patch('/reviews/{type}/{id}', [\App\Http\Controllers\ProfileReviewController::class, 'update'])->where('type', 'event|host')->whereNumber('id')->name('reviews.update');
        Route::delete('/reviews/{type}/{id}', [\App\Http\Controllers\ProfileReviewController::class, 'destroy'])->where('type', 'event|host')->whereNumber('id')->name('reviews.destroy');
        Route::post('/{user}/follow', [ProfileController::class, 'follow'])->name('follow');
        Route::delete('/{user}/follow', [ProfileController::class, 'unfollow'])->name('unfollow');
        Route::get('/profile/{id}/show', [ProfileController::class, 'show'])->name('show');
        Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/profile/images/{field}', [ProfileController::class, 'updateImage'])->name('image.update');
        Route::patch('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [ProfileController::class, 'changePassword'])
            ->middleware('throttle:5,1')
            ->name('password.change');
    });

    // Community(Souuuuuu)
    // Community directory and discovery
    Route::get('/community', [CommunityController::class, 'index'])->name('community.index');

    // Create and store a community
    Route::get('/community/create', [CommunityController::class, 'create'])->name('community.create');
    Route::post('/community', [CommunityController::class, 'store'])->name('community.store');

    // Community details
    Route::get('/community/{id}', [CommunityController::class, 'show'])->name('community.show');

    // Create a community event using the event creation form
    Route::get('/community/{community}/events/create', [EventController::class, 'create'])->name('community.events.create');
    Route::post('/community/{community}/events', [EventController::class, 'store'])->name('community.events.store');

    Route::get('/community-chats', [CommunityChatController::class, 'communities'])->name('community.chats');

    // Edit and update a community
    Route::get('/community/{id}/edit', [CommunityController::class, 'edit'])->name('community.edit');
    Route::put('/community/{id}', [CommunityController::class, 'update'])->name('community.update');
    Route::delete('/community/{id}', [CommunityController::class, 'destroy'])->name('community.destroy');

    // Community chat
    Route::get('/community/{id}/chat', [CommunityChatController::class, 'index'])
        ->middleware('throttle:30,1')
        ->name('community.chat.index');
    Route::post('/community/{id}/chat', [CommunityChatController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('community.chat.store');
    Route::get('/community/{id}/chat/unread', [CommunityChatController::class, 'unread'])
        ->middleware('throttle:30,1')
        ->name('community.chat.unread');
    Route::post('/community/{id}/chat/read', [CommunityChatController::class, 'markRead'])
        ->middleware('throttle:30,1')
        ->name('community.chat.read');
    Route::patch('/community/{id}/chat/{message}', [CommunityChatController::class, 'update'])->name('community.chat.update');
    Route::delete('/community/{id}/chat/{message}', [CommunityChatController::class, 'destroy'])->name('community.chat.destroy');
    Route::post('/community/{id}/chat/{message}/translate', [MessageTranslationController::class, 'community'])
        ->middleware('throttle:20,1')
        ->name('community.chat.translate');
    Route::post('/comments/{comment}/translate', [ContentTranslationController::class, 'comment'])
        ->middleware('throttle:20,1')
        ->name('comments.translate');
    Route::post('/events/{event}/translate', [ContentTranslationController::class, 'event'])
        ->middleware('throttle:20,1')
        ->whereNumber('event')
        ->name('events.translate');
    Route::post('/helps/{help}/translate', [ContentTranslationController::class, 'help'])
        ->middleware('throttle:20,1')
        ->whereNumber('help')
        ->name('helps.translate');
    Route::post('/helps/{help}/requirements/translate', [ContentTranslationController::class, 'helpRequirements'])
        ->middleware('throttle:20,1')
        ->whereNumber('help')
        ->name('helps.requirements.translate');
    Route::post('/reviews/{review}/translate', [ContentTranslationController::class, 'review'])
        ->middleware('throttle:20,1')
        ->name('reviews.translate');
    Route::post('/host-reviews/{review}/translate', [ContentTranslationController::class, 'hostReview'])
        ->middleware('throttle:20,1')
        ->name('host-reviews.translate');

    // Join and leave communities, and approve membership requests
    Route::post('/community/{id}/join', [CommunityMembershipController::class, 'join'])->name('community.join');
    Route::delete('/community/{id}/leave', [CommunityMembershipController::class, 'leave'])->name('community.leave');
    Route::post('/community/{id}/invitations', [CommunityMembershipController::class, 'invite'])->name('community.invitations.store');
    Route::patch('/community/{id}/invitations/accept', [CommunityMembershipController::class, 'accept'])->name('community.invitations.accept');
    Route::patch('/community/{id}/members/{user}', [CommunityMembershipController::class, 'approve'])->name('community.members.approve');
    Route::delete('/community/{id}/members/{user}', [CommunityMembershipController::class, 'remove'])->name('community.members.remove');
    // Promote or demote moderators and transfer ownership (owner only)
    Route::patch('/community/{id}/members/{user}/role', [CommunityMembershipController::class, 'updateRole'])->name('community.members.role');
    Route::patch('/community/{id}/owner', [CommunityMembershipController::class, 'transferOwnership'])->name('community.owner.transfer');

    // ==========================================================================================
    // ====================================ADMIN ROUTES==========================================
    // =========================================================================================

    // Admin (Masa)
    Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => 'admin'], function () {

        // Manegement(Masa)
        Route::get('/users/{user}', [UsersController::class, 'show'])->name('users.show');

        Route::get('/users', [UsersController::class, 'index'])->name('users');
        Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics');
        Route::get('/settings', [SiteSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SiteSettingsController::class, 'update'])->name('settings.update');
        Route::delete('/users/{id}', [UsersController::class, 'destroy'])->name('users.destroy');
        Route::delete('/users/{id}/deactivate', [UsersController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('/users/{id}/activate', [UsersController::class, 'activate'])->name('users.activate');
        Route::patch('/users/{id}/role', [UsersController::class, 'changeRole'])->name('users.role');
        Route::get('/events', [EventsController::class, 'index'])->name('events');
        Route::get('/jobs', [JobsController::class, 'index'])->name('jobs');
        Route::post('/jobs/process-next', [JobsController::class, 'processNext'])->name('jobs.process-next');
        Route::delete('/jobs/{jobId}', [JobsController::class, 'destroy'])->name('jobs.destroy');
        Route::get('/events/{event}', [EventsController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/edit', [EventsController::class, 'edit'])->name('events.edit');
        Route::patch('/events/{event}', [EventsController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [EventsController::class, 'destroy'])->name('events.destroy');
        Route::get('/communities', [CommunitiesController::class, 'index'])->name('communities');
        Route::get('/communities/{community}', [CommunitiesController::class, 'show'])->name('communities.show');
        Route::get('/communities/{community}/edit', [CommunitiesController::class, 'edit'])->name('communities.edit');
        Route::patch('/communities/{community}', [CommunitiesController::class, 'update'])->name('communities.update');
        Route::patch('/communities/{community}/owner', [CommunitiesController::class, 'replaceOwner'])->name('communities.owner.replace');
        Route::patch('/communities/{community}/members/{member}/role', [CommunitiesController::class, 'updateMemberRole'])->name('communities.members.role');
        Route::delete('/communities/{community}/members/{member}', [CommunitiesController::class, 'removeMember'])->name('communities.members.remove');
        Route::delete('/communities/{community}', [CommunitiesController::class, 'destroy'])->name('communities.destroy');
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications');
        Route::get('/notifications/create', [AdminNotificationController::class, 'create'])->name('notifications.create');
        Route::get('/notifications/{notification}', [AdminNotificationController::class, 'show'])->name('notifications.show');
        Route::post('/notifications', [AdminNotificationController::class, 'store'])->name('notifications.store');
        Route::get('/notifications/{notification}/edit', [AdminNotificationController::class, 'edit'])->name('notifications.edit');
        Route::patch('/notifications/{notification}', [AdminNotificationController::class, 'update'])->name('notifications.update');
        Route::delete('/notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::get('/messages', [ContentController::class, 'messages'])->name('messages');
        Route::get('/messages/{message}', [ContentController::class, 'showMessage'])->name('messages.show');
        Route::post('/messages/users/{user}/block', [ContentController::class, 'blockMessageUser'])
            ->name('messages.block');
        Route::delete('/messages/users/{user}/block', [ContentController::class, 'unblockMessageUser'])
            ->name('messages.unblock');
        Route::delete('/messages/{message}', [ContentController::class, 'destroyMessage'])
            ->name('messages.destroy');
        Route::get('/comments', [ContentController::class, 'comments'])->name('comments');
        Route::get('/comments/{comment}', [ContentController::class, 'showComment'])->name('comments.show');
        Route::get('/comments/{comment}/edit', [ContentController::class, 'editComment'])->name('comments.edit');
        Route::patch('/comments/{comment}', [ContentController::class, 'updateComment'])->name('comments.update');
        Route::delete('/comments/{comment}', [ContentController::class, 'destroyComment'])->name('comments.destroy');
        Route::get('/reviews', [ContentController::class, 'reviews'])->name('reviews');
        Route::get('/contacts', [AdminContactController::class, 'index'])->name('contacts');
        Route::get('/contacts/{contact}', [AdminContactController::class, 'show'])->name('contacts.show');
        Route::post('/contacts/{contact}/translate', [AdminContactController::class, 'translate'])->name('contacts.translate');
        Route::post('/contacts/{contact}/reply', [AdminContactController::class, 'reply'])->name('contacts.reply');

        // Categories Management Admin (Masa)
        Route::get('/categories', [ContentController::class, 'categories'])->name('categories.index');
        Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
        Route::patch('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('/languages', [AdminLanguageController::class, 'index'])->name('languages.index');
        Route::get('/languages/create', [AdminLanguageController::class, 'create'])->name('languages.create');
        Route::post('/languages', [AdminLanguageController::class, 'store'])->name('languages.store');
        Route::get('/languages/{locale}/{key}/edit', [AdminLanguageController::class, 'edit'])
            ->where('locale', '[a-zA-Z_-]+')
            ->name('languages.edit');
        Route::patch('/languages/{locale}/{key}', [AdminLanguageController::class, 'update'])
            ->where('locale', '[a-zA-Z_-]+')
            ->name('languages.update');
        Route::delete('/languages/{locale}/{key}', [AdminLanguageController::class, 'destroy'])
            ->where('locale', '[a-zA-Z_-]+')
            ->name('languages.destroy');

        // Event Review Management Admin(Masa)
        Route::group(['prefix' => 'reviews', 'as' => 'reviews.'], function () {
            Route::get('/{review}', [ContentController::class, 'showReview'])->name('show');
            Route::get('/{review}/edit', [AdminReviewController::class, 'edit'])->name('edit');
            Route::patch('/{review}', [AdminReviewController::class, 'update'])->name('update');
            Route::delete('/{review}', [AdminReviewController::class, 'destroy'])->name('destroy');
        });
    });
});

// ==========================================================================
// ============================ Event Management ============================
// ==========================================================================
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

Route::middleware('auth')->group(function () {
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');

    Route::patch('/events/{event}/cancel', [EventController::class, 'cancelEvent'])->name('events.cancel');
    Route::post('/events/{event}/comments', [EventController::class, 'storeComment'])->name('events.comments.store');
    Route::delete('/events/{event}/comments/{comment}', [EventController::class, 'destroyComment'])->name('events.comments.destroy');
    Route::post('/events/{event}/reviews', [EventController::class, 'storeReview'])->name('events.reviews.store');
    Route::post('/events/{event}/host-reviews', [EventController::class, 'storeHostReview'])->name('events.host-reviews.store');
    Route::post('/events/{event}/join', [EventController::class, 'requestJoin'])->name('events.join');
    Route::delete('/events/{event}/join', [EventController::class, 'cancelJoin'])->name('events.join.cancel');
    Route::get('/events/{event}/participants', [EventController::class, 'participants'])->name('events.participants');
    Route::patch('/events/{event}/participants/{participant}/approve', [EventController::class, 'approveParticipant'])->name('events.participants.approve');
    Route::patch('/events/{event}/participants/{participant}/reject', [EventController::class, 'rejectParticipant'])->name('events.participants.reject');

    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    // Bookmark
    // Show bookmarks on the event list under "Bookmark" (redirect legacy URLs there)
    Route::get('/bookmarks', fn() => redirect()->route('events.index', ['bookmark' => 1]))->name('bookmark');
    Route::post('/events/{event}/bookmark', [BookmarkController::class, 'store'])->name('bookmarks.store');
    Route::delete('/events/{event}/bookmark', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');
});

// ==========================================================================
// =============================== Help Routes ===============================
// ==========================================================================
Route::get('/helps', [HelpController::class, 'index'])->name('helps.index');

Route::middleware('auth')->group(function () {
    Route::get('/helps/create', [HelpController::class, 'create'])->name('helps.create');
    Route::post('/helps', [HelpController::class, 'store'])->name('helps.store');
    Route::get('/helps/{help}/edit', [HelpController::class, 'edit'])->name('helps.edit');
    Route::put('/helps/{help}', [HelpController::class, 'update'])->name('helps.update');
    Route::patch('helps/{help}/cancel', [HelpController::class, 'cancel'])->name('helps.cancel');

    // Application
    Route::post('/helps/{help}/applications', [HelpApplicationController::class, 'store'])->name('helps.applications.store');
    Route::get('/helps/{help}/applications', [HelpApplicationController::class, 'index'])->name('helps.applications.index');
    Route::patch('/helps/{help}/applications/{application}', [HelpApplicationController::class, 'updateStatus'])->name('helps.applications.update-status');
    Route::patch('/helps/{help}/applications/{application}/cancel', [HelpApplicationController::class, 'cancel'])->name('helps.applications.cancel');
    
    // Bookmark
    Route::get('/help-bookmarks', [HelpBookmarkController::class, 'index'])->name('helps.bookmarks.index');
    Route::post('/helps/{help}/bookmarks', [HelpBookmarkController::class, 'store'])->name('helps.bookmarks.store');
    Route::delete('/helps/{help}/bookmarks', [HelpBookmarkController::class, 'destroy'])->name('helps.bookmarks.destroy');
});

Route::get('/helps/{help}', [HelpController::class, 'show'])->name('helps.show');
