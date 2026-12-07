<style>
    /* Overall card styling */
    .event-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        overflow: hidden;
        isolation: isolate;
        display: flex;
        flex-direction: column;
        width: 100%;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .event-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    /* Image area */
    .event-card-image-wrapper {
        position: relative;
        width: 100%;
        height: 160px;
        background-color: #f3f4f6;
    }

    .event-card-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Favorite (heart) button */
    .favorite-button {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 36px;
        height: 36px;
        border-radius: 0;
        border: none;
        background: transparent;
        box-shadow: none;
        text-decoration: none;
        backdrop-filter: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #9ca3af;
        transition: color 0.2s ease;
    }

    .favorite-button:hover,
    .favorite-button.active {
        color: #ec4899;
        background: transparent;
        box-shadow: none;
    }

    /* Owner Actions Button */
    .event-actions {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 20;
    }

    .event-menu-button {
        display: flex;
        align-items: center;
        justify-content: center;

        width: 36px;
        height: 36px;

        padding: 0;
        border: none;
        border-radius: 50%;
        background: transparent;

        color: #ffffff;
        font-size: 28px;
        font-weight: 700;
        line-height: 1;
        text-shadow: 0 1px 4px rgba(0, 0, 0, 0.5);

        cursor: pointer;
    }

    .event-menu-button:hover,
    .event-menu-button:focus {
        background: rgba(0, 0, 0, 0.25);
        color: #ffffff;
        outline: none;
    }

    .event-actions .dropdown-menu {
        min-width: 120px;
        z-index: 30;
    }

    .event-actions .dropdown-item {
        font-size: 14px;
    }

    /* Card body */
    .event-card-body {
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    /* Badges */
    .event-card-badges {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }

    .event-card .badge {
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
    }

    .event-category {
        background: #BEDB74;
        color: #365314;
    }

    .event-status {
        background: #fecdd3;
        color: #9f1239;
    }

    .event-status.status-today {
        background: #fda4af;
        color: #9f1239;
    }

    .event-status.status-urgent {
        background: #fde047;
        color: #713f12;
    }

    .event-status.status-info {
        background: #7dd3fc;
        color: #075985;
    }

    .event-status.status-closed {
        background: #e5e7eb;
        color: #4b5563;
    }

    /* Title and description */
    .event-card-title {
        font-size: 16px;
        font-weight: 700;
        color: #111827;
        margin: 0 0 8px 0;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        isolation: isolate;
        overflow-wrap: anywhere;
        height: 2.8em;
        flex-shrink: 0;
    }

    .event-card-description {
        font-size: 13px;
        color: #6b7280;
        margin: 0 0 16px 0;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        isolation: isolate;
        overflow-wrap: anywhere;
        height: 3em;
        flex-shrink: 0;
    }

    /* Footer (date and link) */
    .event-card-footer {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid #f3f4f6;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        color: #6b7280;
    }

    .event-card-footer a {
        color: #111827;
        font-weight: 600;
        text-decoration: none;
    }

    .event-status.status-accepted {
        background: #bbf7d0;
        color: #166534;
    }

    .event-status.status-rejected {
        background: #fecaca;
        color: #991b1b;
    }

    .event-status.status-cancelled {
        background: #e5e7eb;
        color: #4b5563;
    }

    /* Responsive layout */
    @media (max-width: 1200px) {
        .event-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .event-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<article class="event-card">
    <div class="event-card-image-wrapper">
        @php
            $eventImageUrl = $event->image
                ? (str_starts_with($event->image, 'https://') || str_starts_with($event->image, 'http://')
                    ? $event->image
                    : asset('storage/' . $event->image))
                : asset('images/onlylogo.jpg');
        @endphp
        <img src="{{ $eventImageUrl }}" alt="{{ $event->title }}" class="event-card-image"
            style="{{ $event->imageStyle() }}">

        @if (auth()->check() && (int) $event->owner_id === (int) auth()->id())
            {{-- My Event --}}
            @include('events.partials.event-actions', [
                'event' => $event,
            ])
        @else
            {{-- Bookmark --}}
            @auth
                @php
                    $isBookmarked = (bool) ($event->is_bookmarked ?? false);
                @endphp

                <form method="POST"
                    action="{{ $isBookmarked ? route('bookmarks.destroy', $event) : route('bookmarks.store', $event) }}">
                    @csrf

                    @if ($isBookmarked)
                        @method('DELETE')
                    @endif

                    <button type="submit" class="favorite-button {{ $isBookmarked ? 'active' : '' }}"
                        aria-label="{{ $isBookmarked ? __('Remove from bookmarks') : __('Add to bookmarks') }}"
                        aria-pressed="{{ $isBookmarked ? 'true' : 'false' }}">
                        {{ $isBookmarked ? '♥' : '♡' }}
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="favorite-button"
                    aria-label="{{ __('Please log in to bookmark this') }}">
                    ♡
                </a>
            @endauth
        @endif
    </div>

    <div class="event-card-body">
        <div class="event-card-badges">
            @foreach ($event->categories as $event_category)
                <span class="badge event-category">{{ __($event_category->localized_name) }}</span>
            @endforeach

            @php
                $myParticipation = null;

                if (auth()->check() && $event->relationLoaded('participants')) {
                    $myParticipation = $event->participants->first();
                }

                $participationBadge = match ($myParticipation?->status) {
                    'pending' => [
                        'label' => 'Pending approval',
                        'class' => 'status-info',
                    ],
                    'approved' => [
                        'label' => 'Approved',
                        'class' => 'status-accepted',
                    ],
                    'rejected' => [
                        'label' => 'Rejected',
                        'class' => 'status-rejected',
                    ],
                    default => null,
                };

                $joinTillBadge =
                    $event->status === 'cancelled'
                        ? [
                            'label' => 'Cancelled',
                            'class' => 'status-cancelled',
                        ]
                        : $event->join_till_badge;
            @endphp

            <span class="badge event-status {{ $joinTillBadge['class'] }}">
                {{ __($joinTillBadge['label']) }}
            </span>

            @if ($participationBadge)
                <span class="badge event-status {{ $participationBadge['class'] }}">
                    {{ __($participationBadge['label']) }}
                </span>
            @endif
        </div>
        <h2 class="event-card-title">{{ $event->title }}</h2>
        <div class="content-translation-block d-flex align-items-start gap-2">
            <p class="event-card-description content-translation-source flex-grow-1" style="min-width: 0;">{{ $event->description }}</p>
            @auth
                <button type="button" class="btn btn-link btn-sm p-0 content-translate-button flex-shrink-0"
                    data-translation-replace
                    data-translation-url="{{ route('events.translate', $event) }}"
                    data-translation-error="{{ __('Translation is unavailable right now.') }}"
                    aria-label="{{ __('Translate') }}" title="{{ __('Translate') }}">
                    <i class="fa-solid fa-language" aria-hidden="true"></i>
                </button>
            @endauth
        </div>
        <div class="event-card-footer">
            <time datetime="{{ $event->start_at?->format('Y-m-d') ?? '' }}">
                {{ __('Held on') }}
                @if ($event->start_at)
                    {{ \App\Support\LocalizedValue::dateTime($event->start_at, 'date') }}
                @else
                    {{ __('Date TBD') }}
                @endif
            </time>
            <a href="{{ route('events.show', $event->id) }}">{{ __('View details') }} &gt;</a>
        </div>
    </div>
</article>

{{-- Cancellation modal for this card's event (current user's events only); render only this card's modal so it also works on pages without the $events list, such as community pages --}}
@if (auth()->check() && (int) $event->owner_id === (int) auth()->id())
    @php
        $modalId = 'cancelEventModal-' . $event->id;
        $reasonId = 'cancel_reason-' . $event->id;
    @endphp

    @include('events.partials.cancel-event-modal', [
        'event' => $event,
        'modalId' => $modalId,
        'reasonId' => $reasonId,
    ])
@endif
