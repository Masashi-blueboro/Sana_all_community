@extends('layouts.app')

@section('sidebar', 'community')

@section('title', $title ?? __('Create Community'))

@section('content')
@php
    $editing = $editing ?? false;
@endphp
<style>
    /* Match the event creation page (events/create.blade.php); use the community orange instead of blue except for buttons */
    .community-accent {
        color: #F58634;
    }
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
        background: #fdebdc;
        color: #F58634;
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
        color: #F58634;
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
        background: #fdebdc;
        border-color: #F58634;
    }
    /* Use orange for selected radio/checkbox states and input focus as well */
    .event-form-section .form-check-input:checked,
    .form-check-input#terms:checked {
        background-color: #F58634;
        border-color: #F58634;
    }
    .event-form-section .form-control:focus,
    .event-form-section .form-select:focus,
    .form-check-input:focus {
        border-color: #f9b27c;
        box-shadow: 0 0 0 0.25rem rgba(245, 134, 52, 0.25);
    }
</style>

<div class="container py-4" style="max-width: 860px;">

    {{-- list --}}
    <nav class="mb-4 small">
        <a href="{{ route('community.index') }}" class="text-decoration-none fw-semibold text-dark">{{ __('Communities') }}</a>
        <span class="mx-2">&gt;</span>
        {{-- Highlight the current page in orange --}}
        <span class="community-accent fw-semibold" aria-current="page">{{ $editing ? __('Edit community') : __('Create Community') }}</span>
    </nav>

    {{-- title --}}
    <p class="community-accent fw-semibold small mb-1">{{ $editing ? __('Community settings') : __('New community') }}</p>
    <h1 class="fw-normal mb-1">{{ $editing ? __('Edit').' '.__('Community') : __('Create Community') }}</h1>
    <p class="event-form-help mb-4">
        {{ $editing ? __('Update the details below. Changes are visible to all members immediately.') : __('Fill in the details below to start your community. You will become the organizer.') }}
    </p>

    <form action="{{ $editing ? route('community.update', $community->id) : route('community.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        {{-- 01 Community basics --}}
        <div class="event-form-section">
            <div class="d-flex gap-3 mb-4">
                <div class="event-form-step">01</div>
                <div>
                    <h5 class="mb-0">{{ __('Community Basics') }}</h5>
                    <p class="event-form-help mb-0">{{ __('Please give a clear name and description.') }}</p>
                </div>
            </div>

            {{-- Name --}}
            <div class="mb-4">
                <div class="d-flex justify-content-between">
                    <label for="name" class="event-form-label">{{ __('Community name') }}</label>
                    <span class="event-form-required">{{ __('REQUIRED') }}</span>
                </div>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $community->name ?? '') }}" maxlength="60" placeholder="{{ __('e.g. Tokyo Creators') }}" required>
                <small class="event-form-help">{{ __('Maximum 60 characters.') }}</small>
                @error('name') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="row g-4">
                {{-- Category --}}
                <div class="col-md-6">
                    <div class="d-flex justify-content-between">
                        <label for="category" class="event-form-label">{{ __('Categories') }}</label>
                        <span class="event-form-required">{{ __('REQUIRED') }}</span>
                    </div>
                    {{-- Only categories created in the admin panel can be selected --}}
                    <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required
                        @disabled($categoryOptions->isEmpty())>
                        <option value="" hidden>{{ $categoryOptions->isEmpty() ? 'No categories yet' : __('Select category') }}</option>
                        @foreach ($categoryOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $community->category ?? '') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @if ($categoryOptions->isEmpty())
                        <div class="event-form-help mt-1">{{ __('There are no categories yet. An admin needs to add categories first.') }}</div>
                    @endif
                    @error('category') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                {{-- Location --}}
                <div class="col-md-6">
                    <label for="location" class="event-form-label">{{ __('Location') }}</label>
                    <input type="text" name="location" id="location" class="form-control @error('location') is-invalid @enderror"
                           value="{{ old('location', $community->location ?? '') }}" maxlength="255" placeholder="{{ __('e.g. Cebu City or Online') }}">
                    @error('location') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Description --}}
            <div class="mt-4">
                <div class="d-flex justify-content-between">
                    <label for="description" class="event-form-label">{{ __('Description') }}</label>
                    <span class="event-form-required">{{ __('REQUIRED') }}</span>
                </div>
                <textarea name="description" id="description" rows="4" maxlength="500"
                          class="form-control @error('description') is-invalid @enderror"
                          placeholder="{{ __('What is this community about? Who should join?') }}" required>{{ old('description', $community->description ?? '') }}</textarea>
                <small class="event-form-help">{{ __('Help people understand what to expect. Maximum 500 characters.') }}</small>
                @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- 02 Community identity --}}
        <div class="event-form-section">
            <div class="d-flex gap-3 mb-4">
                <div class="event-form-step">02</div>
                <div>
                    <h5 class="mb-0">{{ __('Community identity') }}</h5>
                    <p class="event-form-help mb-0">{{ __('Please add visuals that help this community stand out.') }}</p>
                </div>
            </div>

            <div class="row g-4">
                {{-- Icon --}}
                {{-- Set the display position and zoom with the same crop editor as the cover image; use a square preview --}}
                <div class="col-12">
                    <label for="community-icon" class="event-form-label">{{ __('Community icon') }}</label>
                    <input id="community-icon" name="icon" type="file" accept="image/png,image/jpeg" class="form-control @error('icon') is-invalid @enderror">
                    <small class="event-form-help">{{ __('Square JPG or PNG, up to 5MB.') }}</small>
                    @error('icon') <div class="text-danger small">{{ $message }}</div> @enderror
                    @include('events.partials.image-crop-editor', [
                        'imageUrl' => $editing && ($community->icon ?? null) ? asset('storage/' . $community->icon) : null,
                        'crop' => $editing ? ($community->icon_crop ?? []) : [],
                        'fileInputId' => 'community-icon',
                        'frameRatio' => '1 / 1',
                        'keepWholeWhenUnset' => true,
                        'prefix' => 'icon-crop',
                        'field' => 'icon_crop',
                        'title' => __('Adjust icon position'),
                        'frameWidth' => '200px',
                    ])
                </div>

                {{-- Cover image (use the same crop editor as events; the preview matches the top of the community page) --}}
                <div class="col-12">
                    <label for="community-cover-image" class="event-form-label">{{ __('Cover image') }}</label>
                    <input id="community-cover-image" name="cover_image" type="file" accept="image/png,image/jpeg" class="form-control @error('cover_image') is-invalid @enderror">
                    <small class="event-form-help">{{ __('JPG or PNG, up to 5MB. Recommended size: 1600 × 600 px.') }}</small>
                    @error('cover_image') <div class="text-danger small">{{ $message }}</div> @enderror
                    @include('events.partials.image-crop-editor', [
                        'imageUrl' => $editing && ($community->image ?? null) ? asset('storage/' . $community->image) : null,
                        'crop' => $editing ? ($community->image_crop ?? []) : [],
                        'fileInputId' => 'community-cover-image',
                        'frameRatio' => '1100 / 260',
                        'keepWholeWhenUnset' => true,
                    ])
                </div>
            </div>
        </div>

        {{-- 03 Visibility --}}
        <div class="event-form-section">
            <div class="d-flex gap-3 mb-4">
                <div class="event-form-step">03</div>
                <div>
                    <h5 class="mb-0">{{ __('Visibility') }}</h5>
                    <p class="event-form-help mb-0">{{ __('Please select who can find and join this community.') }}</p>
                </div>
            </div>

            <div class="d-grid gap-2">
                @foreach ([
                    'public' => ['Public', 'Anyone can find, view and join this community.'],
                    'approval' => ['Approval required', 'Anyone can find this community, but you approve new members.'],
                    'private' => ['Private', 'Only invited people can find and join this community.'],
                ] as $value => [$label, $help])
                    <label class="event-option">
                        <input type="radio" name="visibility" value="{{ $value }}" class="form-check-input me-2" @checked(old('visibility', $community->visibility ?? 'public') === $value)>
                        <strong>{{ __($label) }}</strong>
                        <div class="event-form-help ms-4">{{ __($help) }}</div>
                    </label>
                @endforeach
            </div>
            @error('visibility') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>

        {{-- 04 Guidelines --}}
        <div class="event-form-section">
            <div class="d-flex gap-3 mb-4">
                <div class="event-form-step">04</div>
                <div>
                    <h5 class="mb-0">{{ __('Guidelines') }}</h5>
                    <p class="event-form-help mb-0">{{ __('Please set expectations for positive and respectful participation.') }}</p>
                </div>
            </div>

            <label for="guidelines" class="event-form-label">{{ __('Welcome message and guidelines') }}</label>
            <textarea name="guidelines" id="guidelines" rows="5" maxlength="5000"
                      class="form-control @error('guidelines') is-invalid @enderror"
                      placeholder="{{ __('Share a welcome note, community values or important rules') }}">{{ old('guidelines', $community->guidelines ?? '') }}</textarea>
            @error('guidelines') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>

        @unless ($editing)
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label event-form-help" for="terms">
                    {{ __('I agree to the') }}
                    <a href="#" class="community-accent" data-bs-toggle="modal" data-bs-target="#modal-guide">{{ __('Community Guidelines') }}</a>
                    {{ __('and') }}
                    <a href="#" class="community-accent" data-bs-toggle="modal" data-bs-target="#modal-term">{{ __('Terms of Service') }}</a>.
                </label>
            </div>
        @endunless

        {{-- button --}}
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ $editing ? route('community.show', $community->id) : route('community.index') }}" class="btn btn-outline-secondary px-4">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary px-4">{{ $editing ? __('Save') : __('Create Community') }}</button>
        </div>
    </form>

    @if ($editing)
        {{-- Delete action (outside the form) --}}
        <div class="event-form-section mt-4 d-flex justify-content-between align-items-center gap-3">
            <div>
                <h5 class="mb-0 text-danger">{{ __('Delete community') }}</h5>
                <p class="event-form-help mb-0">{{ __('This action cannot be undone.') }}</p>
            </div>
            <form action="{{ route('community.destroy', $community->id) }}" method="POST"
                onsubmit="return confirm(@json(__('Delete this community? This action cannot be undone.')));">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger px-4">{{ __('Delete community') }}</button>
            </form>
        </div>
    @endif
</div>

@endsection
