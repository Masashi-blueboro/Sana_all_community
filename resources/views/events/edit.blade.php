@extends('layouts.app')

@section('title', __('Edit Event'))

@section('sidebar', $event->community_id ? 'community' : 'events')

@section('content')
    <style>
        .event-form-section {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 20px;
        }

        .event-form-step {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #e6f1fb;
            color: #3d8fd6;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .event-form-label {
            font-weight: 600;
            font-size: 14px;
        }

        .event-form-required {
            color: #3d8fd6;
            font-size: 11px;
        }

        .event-form-help {
            color: #888780;
            font-size: 12px;
        }

        .event-option {
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 14px 16px;
            cursor: pointer;
            display: block;
        }

        .event-option:has(input:checked) {
            background: #e6f1fb;
            border-color: #3d8fd6;
        }

        .event-page-layout {
            width: 100%;
            max-width: none;
            padding-left: 16px;
            padding-right: 0;
            background-color: #ffffff;
            box-sizing: border-box;
        }

        .event-page-row {
            display: grid;
            grid-template-columns: 16.6666667% minmax(0, 1fr);
            width: 100%;
            margin: 0;
            padding: 0;
        }

        .event-page-sidebar {
            min-width: 0;
            padding-right: 16px;
            background-color: #fff;
            box-sizing: border-box;
        }

        .event-page-content {
            min-width: 0;
            width: 100%;
            background-color: #f7f7f5;
        }

        /* Prevent route elements in the sidebar from becoming too narrow */
        .event-page-sidebar>* {
            max-width: 100%;
            box-sizing: border-box;
        }

        /* Stack vertically on narrow screens */
        @media (max-width: 991.98px) {
            .event-page-row {
                grid-template-columns: 1fr;
            }
        }
    </style>

    @php
        // Convert the database datetime to the format expected by datetime-local (2026-10-17T09:00)
        $toInput = fn($date) => $date ? \Carbon\Carbon::parse($date)->format('Y-m-d\TH:i') : '';
    @endphp

    <div class="container py-4" style="max-width: 860px;">

        {{-- list --}}
        <nav class="mb-4 small">
            @if ($event->community)
                <a href="{{ route('community.show', $event->community) }}"
                    class="text-decoration-none fw-semibold text-dark">{{ $event->community->name }}</a>
            @else
                <a href="{{ route('events.index') }}" class="text-decoration-none fw-semibold text-dark">{{ __('Events') }}</a>
            @endif
            <span class="mx-2">&gt;</span>
            <span class="text-muted">{{ __('Edit event') }}</span>
        </nav>

        {{-- title --}}
        <p class="text-primary text-uppercase fw-semibold small mb-1">{{ __('Edit Event') }}</p>
        <h1 class="fw-normal mb-1">{{ __('Edit event') }}</h1>
        <p class="event-form-help mb-4">{{ __('Update the event details below.') }}</p>

        <form action="{{ route('events.update', $event) }}" method="POST" enctype="multipart/form-data" lang="{{ app()->getLocale() }}">
                        {{-- Show validation errors together --}}
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @csrf
            @method('PUT')

            {{-- 01 Event basics --}}
            <div class="event-form-section">
                <div class="d-flex gap-3 mb-4">
                    <div class="event-form-step">01</div>
                    <div>
                        <h5 class="mb-0">{{ __('Event basics') }}</h5>
                        <p class="event-form-help mb-0">{{ __('Please give some basic information about your event.') }}</p>
                    </div>
                </div>

                {{-- Title --}}
                <div class="mb-4">
                    <div class="d-flex justify-content-between">
                        <label for="title" class="event-form-label">{{ __('Title') }}</label>
                        <span class="event-form-required">{{ __('REQUIRED') }}</span>
                    </div>
                    <input type="text" name="title" id="title"
                        class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $event->title) }}"
                        maxlength="60" placeholder="{{ __('Title') }}">
                    <small class="event-form-help">{{ __('Maximum 60 characters.') }}</small>
                    @error('title')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-4">
                    {{-- Category --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between">
                            <label for="category_id" class="event-form-label">{{ __('Category') }}</label>
                            <span class="event-form-required">{{ __('REQUIRED') }}</span>
                        </div>
                        <select name="category_id" id="category_id"
                            class="form-select @error('category_id') is-invalid @enderror">
                            <option value="" hidden>{{ __('Select category') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $selectedCategoryId) == $category->id)>
                                    {{ $category->localized_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Participation fee → price --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between">
                            <label for="price" class="event-form-label">{{ __('Participation fee (per person)') }}</label>
                            <span class="event-form-required">{{ __('REQUIRED') }}</span>
                        </div>
                        <input type="number" name="price" id="price"
                            class="form-control @error('price') is-invalid @enderror"
                            value="{{ old('price', $event->price) }}" min="0" step="1" placeholder="{{ __('e.g. 500') }}">
                        <small class="event-form-help">{{ __('If it is free, please enter 0.') }}</small>
                        @error('price')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                        {{-- Fee note --}}
                        <label for="fee_note" class="event-form-label mt-3">{{ __('Fee note') }} <span
                                class="event-form-help">({{ __('optional') }})</span></label>
                        <input type="text" name="fee_note" id="fee_note" maxlength="100"
                            class="form-control @error('fee_note') is-invalid @enderror"
                            value="{{ old('fee_note', $event->fee_note) }}"
                            placeholder="{{ __('e.g. Order individually, approx. 220 PHP~') }}">
                        <small class="event-form-help">{{ __('If the cost varies, enter 0 above and explain here.') }}</small>
                        @error('fee_note')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Start date → start_at --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between">
                            <label for="start_at" class="event-form-label">{{ __('Start date') }}</label>
                            <span class="event-form-required">{{ __('REQUIRED') }}</span>
                        </div>
                        <input type="datetime-local" name="start_at" id="start_at"
                            lang="{{ app()->getLocale() }}" class="form-control @error('start_at') is-invalid @enderror"
                            value="{{ old('start_at', $toInput($event->start_at)) }}">
                        <small class="event-form-help" data-date-preview-for="start_at"></small>
                    @error('start_at')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- End date → end_at --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between">
                            <label for="end_at" class="event-form-label">{{ __('End date') }}</label>
                            <span class="event-form-required">{{ __('REQUIRED') }}</span>
                        </div>
                        <input type="datetime-local" name="end_at" id="end_at"
                            lang="{{ app()->getLocale() }}" class="form-control @error('end_at') is-invalid @enderror"
                            value="{{ old('end_at', $toInput($event->end_at)) }}">
                        <small class="event-form-help" data-date-preview-for="end_at"></small>
                    <small class="event-form-help">{{ __('If it is one day, enter the same date as the start date.') }}</small>
                        @error('end_at')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Register closed → join_till --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between">
                            <label for="join_till" class="event-form-label">{{ __('Registration closes') }}</label>
                            <span class="event-form-required">{{ __('REQUIRED') }}</span>
                        </div>
                        <input type="datetime-local" name="join_till" id="join_till"
                            lang="{{ app()->getLocale() }}" class="form-control @error('join_till') is-invalid @enderror"
                            value="{{ old('join_till', $toInput($event->join_till)) }}">
                        <small class="event-form-help" data-date-preview-for="join_till"></small>
                    @error('join_till')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Capacity --}}
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between">
                            <label for="capacity" class="event-form-label">{{ __('Capacity') }}</label>
                            <span class="event-form-required">{{ __('REQUIRED') }}</span>
                        </div>
                        <input type="number" name="capacity" id="capacity"
                            class="form-control @error('capacity') is-invalid @enderror"
                            value="{{ old('capacity', $event->capacity) }}" min="1"
                            placeholder="{{ __('Number of people') }}">
                        @error('capacity')
                            <div class="text-danger small">{{ __($message) }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Description --}}
                <div class="mt-4">
                    <div class="d-flex justify-content-between">
                        <label for="description" class="event-form-label">{{ __('Description') }}</label>
                        <span class="event-form-required">{{ __('REQUIRED') }}</span>
                    </div>
                    <textarea name="description" id="description" rows="6"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="{{ __('What is this event? Who should join?') }}">{{ old('description', $event->description) }}</textarea>
                    <small class="event-form-help">{{ __('Help people understand what to expect.') }}</small>
                    @error('description')
                        <div class="text-danger small">{{ __($message) }}</div>
                    @enderror
                </div>
            </div>

            {{-- 02 Location --}}
            <div class="event-form-section">
                <div class="d-flex gap-3 mb-4">
                    <div class="event-form-step">02</div>
                    <div>
                        <h5 class="mb-0">{{ __('Location') }}</h5>
                        <p class="event-form-help mb-0">{{ __('Please give the event address.') }}</p>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <label for="location" class="event-form-label">{{ __('Address') }}</label>
                    <span class="event-form-required">{{ __('REQUIRED') }}</span>
                </div>
                <input type="text" name="location" id="location"
                    class="form-control @error('location') is-invalid @enderror"
                    value="{{ old('location', $event->location) }}" maxlength="60"
                    placeholder="{{ __('e.g. Apas, Cebu City, Philippines') }}">
                <small class="event-form-help">{{ __('Maximum 60 characters.') }}</small>
                @error('location')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
                {{-- Choose a location on the map --}}
                <div class="d-flex align-items-center gap-2 mt-3 mb-2">
                    <button type="button" id="location-search-btn" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-magnifying-glass"></i> {{ __('Find on map')}}
                    </button>
                    <small class="event-form-help">{{ __('Or click on the map to choose a place.')}}</small>
                </div>
                <div id="location-map" style="height: 320px; border-radius: 8px;"></div>
            </div>

            {{-- 03 Event identity --}}
            <div class="event-form-section">
                <div class="d-flex gap-3 mb-4">
                    <div class="event-form-step">03</div>
                    <div>
                        <h5 class="mb-0">{{ __('Event identity') }}</h5>
                        <p class="event-form-help mb-0">{{ __('Please add a visual that helps this event stand out.') }}</p>
                    </div>
                </div>

                <label for="image" class="event-form-label">{{ __('Cover image') }}</label>
                <input type="file" name="image" id="image" accept="image/*"
                    class="form-control @error('image') is-invalid @enderror">
                <small class="event-form-help">{{ __('JPG or PNG, up to 2MB.') }} {{ __('Leave empty to keep the current image.') }}</small>
                @error('image')
                    <div class="text-danger small">{{ __($message) }}</div>
                @enderror

                @include('events.partials.image-crop-editor', [
                    'imageUrl' => $event->image ? asset('storage/' . $event->image) : null,
                    'crop' => $event->image_crop ?? [],
                ])

                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const locale = @json(app()->getLocale());
                        const supportedLocale = Intl.DateTimeFormat.supportedLocalesOf(locale)[0] || 'en';
                        const formatter = new Intl.DateTimeFormat(supportedLocale, { dateStyle: 'long', timeStyle: 'short' });

                        document.querySelectorAll('[data-date-preview-for]').forEach(preview => {
                            const input = document.getElementById(preview.dataset.datePreviewFor);
                            if (!input) return;

                            const update = () => {
                                if (!input.value) {
                                    preview.textContent = '';
                                    return;
                                }

                                const date = new Date(input.value);
                                preview.textContent = Number.isNaN(date.getTime()) ? '' : formatter.format(date);
                            };

                            input.addEventListener('input', update);
                            input.addEventListener('change', update);
                            update();
                        });
                    });
                </script>
            </div>

            {{-- 04 Language --}}
            <div class="event-form-section">
                <div class="d-flex gap-3 mb-4">
                    <div class="event-form-step">04</div>
                    <div>
                        <h5 class="mb-0">{{ __('Language') }}</h5>
                        <p class="event-form-help mb-0">{{ __('Please select the languages used in this event. You can choose more than one.') }}</p>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    @foreach (config('app.supported_locales') as $code => $label)
                        <label class="event-option">
                            <input type="checkbox" name="language[]" value="{{ $code }}" class="form-check-input me-2" @checked(in_array($code, (array) old('language', $event->languages), true))>
                            {{ \App\Support\LocalizedValue::language($code) }}
                        </label>
                    @endforeach
                </div>
                @error('language')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            {{-- 05 Visibility --}}
            <div class="event-form-section">
                <div class="d-flex gap-3 mb-4">
                    <div class="event-form-step">05</div>
                    <div>
                        <h5 class="mb-0">{{ __('Visibility') }}</h5>
                        <p class="event-form-help mb-0">{{ __('Please select who can find and join this event.') }}</p>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <label class="event-option">
                        <input type="radio" name="visibility" value="public" class="form-check-input me-2"
                            @checked(old('visibility', $event->visibility) === 'public')>
                        <strong>{{ __('All users') }}</strong>
                        <div class="event-form-help ms-4">{{ __('Anyone can find, view and join this event.') }}</div>
                    </label>
                    <label class="event-option">
                        <input type="radio" name="visibility" value="members" class="form-check-input me-2"
                            @checked(old('visibility', $event->visibility) === 'members')>
                        <strong>{{ __('Logged-in users') }}</strong>
                        <div class="event-form-help ms-4">{{ __('Only logged-in users can find, view and join this event.') }}</div>
                    </label>
                    <label class="event-option">
                        <input type="radio" name="visibility" value="followers" class="form-check-input me-2"
                            @checked(old('visibility', $event->visibility) === 'followers')>
                        <strong>{{ __('Followers only') }}</strong>
                        <div class="event-form-help ms-4">{{ __('Only your followers can find and join this event.') }}</div>
                    </label>
                </div>
                @error('visibility')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            {{-- 06 Approval --}}
            <div class="event-form-section">
                <div class="d-flex gap-3 mb-4">
                    <div class="event-form-step">06</div>
                    <div>
                        <h5 class="mb-0">{{ __('Approval') }}</h5>
                        <p class="event-form-help mb-0">{{ __('Please select whether you approve each person who joins.') }}</p>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <label class="event-option">
                        <input type="radio" name="approval_required" value="1" class="form-check-input me-2"
                            @checked(old('approval_required', (string) (int) $event->approval_required) === '1')>
                        <strong>{{ __('Required') }}</strong>
                        <div class="event-form-help ms-4">{{ __('People can join this event after you approve them.') }}</div>
                    </label>
                    <label class="event-option">
                        <input type="radio" name="approval_required" value="0" class="form-check-input me-2"
                            @checked(old('approval_required', (string) (int) $event->approval_required) === '0')>
                        <strong>{{ __('Not required') }}</strong>
                        <div class="event-form-help ms-4">{{ __('People can join this event right away.') }}</div>
                    </label>
                </div>
                @error('approval_required')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            {{-- button --}}
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('events.show', $event) }}" class="btn btn-outline-secondary px-4">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary px-4">{{ __('Edit event') }}</button>
            </div>
        </form>
    </div>
    {{-- Map (Leaflet + OpenStreetMap) --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('location');
            const mapEl = document.getElementById('location-map');
            const searchBtn = document.getElementById('location-search-btn');
            if (!input || !mapEl || !searchBtn) return;

            // Initially show Cebu City
            const map = L.map(mapEl).setView([10.3157, 123.8854], 13);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            let marker = null;

            function placeMarker(lat, lng) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng]).addTo(map);
                }
            }

            // Shorten long addresses to "place, city, country" (up to 60 characters)
            function shortAddress(data) {
                const a = data.address || {};
                const parts = [
                    a.amenity || a.building || a.road || a.suburb || a.neighbourhood || a.village,
                    a.city || a.town || a.municipality,
                    a.country
                ].filter(Boolean);
                const text = parts.length ? parts.join(', ') : (data.display_name || '');
                return text.slice(0, 60);
            }

            // Click the map to drop a pin and fill in the address field
            map.on('click', async function(e) {
                placeMarker(e.latlng.lat, e.latlng.lng);
                try {
                    const res = await fetch(
                        `https://nominatim.openstreetmap.org/reverse?format=json&accept-language=en&lat=${e.latlng.lat}&lon=${e.latlng.lng}`
                    );
                    const data = await res.json();
                    input.value = shortAddress(data);
                } catch (err) {
                    console.error(err);
                }
            });

            // "Find on map" searches the map for the entered address
            searchBtn.addEventListener('click', async function() {
                const q = input.value.trim();
                if (!q) return;
                try {
                    const res = await fetch(
                        `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q)}`
                    );
                    const results = await res.json();
                    if (results.length) {
                        const lat = parseFloat(results[0].lat);
                        const lng = parseFloat(results[0].lon);
                        map.setView([lat, lng], 16);
                        placeMarker(lat, lng);
                    } else {
                        alert('Place not found. Try a different address.');
                    }
                } catch (err) {
                    console.error(err);
                }
            });

            // On the edit page, show the saved address on the map initially when available
            if (input.value.trim()) {
                searchBtn.click();
            }
        });
    </script>
@endsection
