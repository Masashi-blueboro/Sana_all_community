@extends('layouts.app')

@section('title', __('Find or add people'))
@section('sidebar', 'profile')

@section('content')
<div class="container py-4 account-discovery-page">
    <header class="mb-4">
        <h1 class="h3">{{ __('Find or add people') }}</h1>
        <p class="text-muted mb-0">{{ __('Search people by name, username, registered email, or phone number.') }}</p>
    </header>

    <section class="card border-0 shadow-sm p-3 p-md-4 mb-4">
        <form action="{{ route('people.search') }}" method="POST" class="d-flex flex-column flex-sm-row gap-2">
            @csrf
            <label class="visually-hidden" for="people-search">{{ __('Search people') }}</label>
            <input id="people-search" type="search" name="query" value="{{ old('query', $query) }}"
                class="form-control @error('query') is-invalid @enderror" maxlength="255"
                placeholder="{{ __('Enter a name, username, registered email, or phone number.') }}" required>
            <button type="submit" class="btn btn-primary text-nowrap">{{ __('Search') }}</button>
            @error('query')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </form>
        <p class="small text-muted mt-3 mb-2">
            {{ __('Contact details are never shown. Email and phone searches only find accounts whose owners allow them.') }}
        </p>
        <button type="button" class="btn btn-outline-secondary align-self-start" data-account-qr-open>
            <i class="fa-solid fa-qrcode me-1" aria-hidden="true"></i>{{ __('Scan QR code') }}
        </button>
    </section>

    @if ($searched)
        <section aria-labelledby="people-results-heading">
            <h2 id="people-results-heading" class="h5 mb-3">{{ __('Search results') }}</h2>
            @forelse ($people as $person)
                <article class="card border-0 shadow-sm p-3 mb-2 account-discovery-result">
                    <a href="{{ route('profile.show', $person->id) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <x-avatar :user="$person" />
                        <span class="flex-grow-1 min-w-0">
                            <strong class="d-block text-truncate">{{ $person->name }}</strong>
                            <span class="text-muted">{{ '@'.($person->username ?: 'user'.$person->id) }}</span>
                        </span>
                    </a>
                    <div class="d-flex gap-2 mt-3 mt-sm-0">
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('profile.show', $person->id) }}">
                            {{ __('View profile') }}
                        </a>
                        <form method="POST" action="{{ route($person->is_followed_by_viewer ? 'profile.unfollow' : 'profile.follow', $person) }}">
                            @csrf
                            @if ($person->is_followed_by_viewer) @method('DELETE') @endif
                            <button type="submit" class="btn btn-primary btn-sm">
                                {{ __($person->is_followed_by_viewer ? 'Unfollow' : 'Follow') }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="alert alert-light border">{{ __('No users found.') }}</p>
            @endforelse
        </section>
    @endif
</div>

<dialog class="account-qr-dialog p-4 border-0 rounded-3 shadow" id="account-qr-scanner" aria-labelledby="account-qr-title"
    data-invalid-qr-message="{{ __('This QR code is not a Sana All Community profile.') }}"
    data-camera-error="{{ __('Camera access is unavailable. Try searching by name or username.') }}">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
        <h2 id="account-qr-title" class="h5 mb-0">{{ __('Scan QR code') }}</h2>
        <form method="dialog"><button type="submit" class="btn-close" aria-label="{{ __('Close') }}"></button></form>
    </div>
    <p class="small text-muted">{{ __('Scan a profile QR code to open that account.') }}</p>
    <video class="account-qr-video" data-qr-video playsinline muted></video>
    <p class="small mt-3 mb-3" data-qr-status role="status" aria-live="polite"></p>
    <button type="button" class="btn btn-primary" data-qr-start>{{ __('Start camera') }}</button>
</dialog>
@endsection
