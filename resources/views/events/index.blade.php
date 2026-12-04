@extends('layouts.app')

@section('sidebar', 'events')

@section('title', 'Event top')

@section('content')
    <style>
        /* Compact layout that fills the page without leaving an empty area on the right */
        .events-main-wrapper {
            width: 100%;
            max-width: 1240px;
            margin: 0 auto;
            min-width: 0;
        }

        /* Three-column event card grid with balanced spacing */
        .event-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            width: 100%;
            box-sizing: border-box;
            margin-top: 24px;
        }

        /* Card styling with refined proportions from the intended design */
        .event-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            width: 100%;
            min-width: 0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
        }

        .event-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        /* Image area height with a golden ratio close to the intended design */
        .event-card-image-wrapper {
            position: relative;
            width: 100%;
            height: 155px;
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
            border-radius: 50%;
            border: none;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #9ca3af;
            transition: color 0.2s, background 0.2s;
        }

        .favorite-button:hover,
        .favorite-button.active {
            color: #ef5380;
            background: #ffffff;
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
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 11px;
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

        /* Title and description */
        .event-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 8px 0;
            line-height: 1.4;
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
            min-height: 38px;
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

        .event-actions {
            position: absolute;
            top: 16px;
            right: 16px;
            z-index: 10;

            display: flex;
            gap: 8px;
        }

        .event-actions .btn {
            white-space: nowrap;
        }

        .no-events-container {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 0;
            width: 100%;
        }

        /* Responsive layout */
        @media (max-width: 1100px) {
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


    <div class="events-main-wrapper px-3 py-3 mx-0">
        {{-- Search and filter section --}}
        @include('events.partials.filter')

        {{-- Event list grid --}}
        <div class="event-grid">
            @forelse ($events as $event)
                @include('events.partials.card', ['event' => $event])
            @empty
                <div class="no-events-container">
                    <h3 class="text-muted text-center mb-0">{{ __('No events shared yet.') }}</h3>
                </div>
            @endforelse
            <div class="modal fade" id="deleteEventModal" tabindex="-1" aria-labelledby="deleteEventModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteEventModalLabel">
                                {{ __('Are you sure you want to delete this event?') }}
                            </h5>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
                        </div>

                        <div class="modal-body">
                            <p>
                                {{ __('Delete') }} "<span id="deleteEventName"></span>".
                            </p>

                            <p class="text-danger mb-0">
                                {{ __('This action cannot be undone.') }}
                            </p>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                {{ __('Cancel') }}
                            </button>

                            <form id="deleteEventForm" method="POST">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-danger">
                                    {{ __('Delete') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($events instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="mt-4">
                {{ $events->withQueryString()->links() }}
            </div>
        @endif
    </div>
@endsection
