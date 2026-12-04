@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <style>
        .browse-page {
            min-height: calc(100vh - 64px);
            padding: 28px 20px 48px;
            background: #F7F7F5;
        }

        .browse-layout {
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr);
            gap: 28px;
            max-width: 1440px;
            margin: 0 auto;
        }

        .browse-sidebar {
            align-self: start;
            min-height: 700px;
            padding: 16px 12px;
            background: #fff;
        }

        .browse-sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .browse-sidebar-link {
            display: block;
            padding: 14px 20px;
            border-radius: 8px;
            color: #111;
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
        }

        .browse-sidebar-link--event:hover,
        .browse-sidebar-link--event.active {
            background: #d5eba1;
        }

        .browse-sidebar-link--community:hover,
        .browse-sidebar-link--community.active {
            background: #fdd9bd;
        }

        .browse-main {
            min-width: 0;
        }

        .browse-header {
            margin-bottom: 18px;
            padding: 16px 20px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
        }

        .browse-header h1 {
            margin: 0;
            font-size: clamp(1.6rem, 3vw, 2.2rem);
        }

        .browse-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
            margin-bottom: 32px;
            padding: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
        }

        .browse-search {
            display: flex;
            flex: 1 1 320px;
            gap: 8px;
            min-width: 0;
        }

        .browse-search input {
            min-width: 0;
        }

        .browse-search button {
            display: inline-flex;
            flex: 0 0 auto;
            min-width: 4.5rem;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            writing-mode: horizontal-tb;
        }

        .browse-sort {
            display: grid;
            gap: 4px;
            width: min(220px, 100%);
        }

        .browse-sort label {
            color: #475569;
            font-size: 12px;
            font-weight: 600;
        }

        .browse-section + .browse-section {
            margin-top: 36px;
        }

        .browse-section-heading {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .browse-section-heading h2 {
            margin: 0;
            font-size: 1.35rem;
        }

        .browse-count {
            color: #64748b;
            font-size: 0.9rem;
        }

        .browse-card-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            align-items: stretch;
            gap: 20px;
        }

        .browse-card-grid > * {
            min-width: 0;
        }

        .browse-empty {
            margin: 0;
            padding: 28px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            color: #64748b;
            text-align: center;
        }

        .browse-page .event-card {
            min-width: 0;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .browse-page .event-card-image-wrapper {
            position: relative;
            height: 160px;
            background: #f3f4f6;
        }

        .browse-page .event-card-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .browse-page .community-card-image {
            object-fit: contain;
        }

        .browse-page .community-card-placeholder {
            display: flex;
            height: 100%;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 40px;
            font-weight: 700;
        }

        .browse-page .event-card-body {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            padding: 16px 20px;
        }

        .browse-page .event-card-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 12px;
        }

        .browse-page .event-card-title {
            margin: 0 0 8px;
            color: #111827;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.4;
        }

        .browse-page .event-card-description {
            min-height: 38px;
            margin: 0 0 16px;
            overflow: hidden;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.5;
        }

        .browse-page .event-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #f3f4f6;
            color: #6b7280;
            font-size: 12px;
        }

        @media (max-width: 1050px) {
            .browse-card-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .browse-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 20px;
            }

            .browse-sidebar {
                min-height: 0;
                padding: 10px 12px;
            }

            .browse-sidebar-nav {
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 6px;
            }

            .browse-sidebar-link {
                flex: 0 0 auto;
            }
        }

        @media (max-width: 640px) {
            .browse-page {
                padding: 20px 12px 36px;
            }

            .browse-card-grid {
                grid-template-columns: minmax(0, 1fr);
            }

            .browse-sort {
                flex: 1 1 160px;
            }
        }
    </style>

    <div class="browse-page">
        <div class="browse-layout">
            <aside class="browse-sidebar">
                <nav class="browse-sidebar-nav" aria-label="{{ __('View All') }}">
                    <a class="browse-sidebar-link browse-sidebar-link--event {{ in_array($section, ['all', 'events'], true) ? 'active' : '' }}"
                        href="{{ route('browse.index', ['section' => 'events', 'search' => $keyword, 'sort' => $sort]) }}">
                        {{ __('Events') }}
                    </a>
                    <a class="browse-sidebar-link browse-sidebar-link--community {{ $section === 'communities' ? 'active' : '' }}"
                        href="{{ route('browse.index', ['section' => 'communities', 'search' => $keyword, 'sort' => $sort]) }}">
                        {{ __('Communities') }}
                    </a>
                    <a class="browse-sidebar-link browse-sidebar-link--event {{ $section === 'organizer-events' ? 'active' : '' }}"
                        href="{{ route('browse.index', ['section' => 'organizer-events', 'search' => $keyword, 'sort' => $sort]) }}">
                        {{ __('My Event') }}
                    </a>
                    <a class="browse-sidebar-link browse-sidebar-link--community {{ $section === 'organizer-communities' ? 'active' : '' }}"
                        href="{{ route('browse.index', ['section' => 'organizer-communities', 'search' => $keyword, 'sort' => $sort]) }}">
                        {{ __('My Communities') }}
                    </a>
                </nav>
            </aside>

            <div class="browse-main">
                <header class="browse-header">
                    <h1>{{ $pageTitle }}</h1>
                </header>

                <form class="browse-toolbar" method="GET" action="{{ route('browse.index') }}">
                    <input type="hidden" name="section" value="{{ $section }}">
                    <div class="browse-search">
                        <label class="visually-hidden" for="browse-search">{{ __('Search') }}</label>
                        <input id="browse-search" class="form-control" type="search" name="search"
                            value="{{ $keyword }}" placeholder="{{ __('Search') }}">
                        <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
                    </div>
                    <div class="browse-sort">
                        <label for="browse-sort">{{ __('Sort by') }}</label>
                        <select id="browse-sort" class="form-select" name="sort" onchange="this.form.submit()">
                            <option value="upcoming" @selected($sort === 'upcoming')>{{ __('Upcoming') }}</option>
                            <option value="newest" @selected($sort === 'newest')>{{ __('Newest') }}</option>
                            <option value="oldest" @selected($sort === 'oldest')>{{ __('Oldest') }}</option>
                            <option value="name" @selected($sort === 'name')>{{ __('Name') }}</option>
                        </select>
                    </div>
                </form>

                @if ($showEventsAndHelp)
                    <section class="browse-section" aria-labelledby="browse-activity-heading">
                        <div class="browse-section-heading">
                            <h2 id="browse-activity-heading">{{ __('Events') }} &amp; {{ __('Help') }}</h2>
                            <span class="browse-count">{{ $activityItems->count() }}</span>
                        </div>
                        @if ($activityItems->isNotEmpty())
                            <div class="browse-card-grid">
                                @foreach ($activityItems as $activity)
                                    @if ($activity['type'] === 'event')
                                        @include('events.partials.card', ['event' => $activity['item']])
                                    @else
                                        @include('helps.partials.card', ['help' => $activity['item']])
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="browse-empty">
                                {{ __('No :title to display.', ['title' => __('Events').' & '.__('Help')]) }}
                            </p>
                        @endif
                    </section>
                @endif

                @if ($showCommunities)
                    <section class="browse-section" aria-labelledby="browse-communities-heading">
                        <div class="browse-section-heading">
                            <h2 id="browse-communities-heading">{{ __('Communities') }}</h2>
                            <span class="browse-count">{{ $communities->count() }}</span>
                        </div>
                        @if ($communities->isNotEmpty())
                            <div class="browse-card-grid">
                                @foreach ($communities as $community)
                                    @include('community.partials.card', ['community' => $community])
                                @endforeach
                            </div>
                        @else
                            <p class="browse-empty">{{ __('No communities found.') }}</p>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
