@extends('layouts.app')

@section('title', __('Settings'))
@section('sidebar', 'profile')

@section('content')
    <div class="container py-4" style="max-width: 760px;">
        <h1 class="h3 mb-4">{{ __('Settings') }}</h1>

        @if (session('email_status'))
            <div class="alert alert-success" role="status">{{ session('email_status') }}</div>
        @endif
        @if (session('password_status'))
            <div class="alert alert-success" role="status">{{ session('password_status') }}</div>
        @endif

        <section class="card mb-4">
            <div class="card-body">
                <h2 class="h5">{{ __('Email') }}</h2>
                <form action="{{ route('settings.email.update') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="settings-email">{{ __('Email') }}</label>
                    <input id="settings-email" name="email" type="email" class="form-control"
                        value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
                    @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <input type="hidden" name="allow_email_lookup" value="0">
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="settings-email-lookup"
                            name="allow_email_lookup" value="1"
                            @checked((bool) old('allow_email_lookup', $user->allow_email_lookup))>
                        <label class="form-check-label" for="settings-email-lookup">
                            {{ __('Allow people to find me by registered email') }}
                        </label>
                    </div>
                    <button class="btn btn-primary mt-3" type="submit">{{ __('Save Changes') }}</button>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="card-body">
                <h2 class="h5">{{ __('Change Password') }}</h2>
                <form action="{{ route('settings.password.update') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="settings-current-password">{{ __('Current Password') }}</label>
                    <input id="settings-current-password" name="current_password" type="password" class="form-control" required autocomplete="current-password">
                    <label class="form-label mt-3" for="settings-password">{{ __('New Password') }}</label>
                    <input id="settings-password" name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                    <label class="form-label mt-3" for="settings-password-confirmation">{{ __('Confirm Password') }}</label>
                    <input id="settings-password-confirmation" name="password_confirmation" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                    @error('current_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <button class="btn btn-primary mt-3" type="submit">{{ __('Change Password') }}</button>
                </form>
            </div>
        </section>
    </div>
@endsection
