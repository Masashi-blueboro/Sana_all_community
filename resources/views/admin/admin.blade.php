@extends('layouts.app')

@section('title', __('Admin Users'))

@section('content')
    <style>
        .admin-dashboard {
            --admin-ink: #173d3d;
            --admin-muted: #647b79;
            --admin-line: #d8e7e4;
            --admin-teal: #35c6c5;
            display: grid;
            grid-template-columns: 210px minmax(0, 1fr);
            min-height: calc(100vh - 70px);
            color: var(--admin-ink);
            background: #f5f8f7;
        }

        .admin-sidebar {
            position: fixed;
            inset-inline-start: 0;
            top: 70px;
            z-index: 100;
            width: 210px;
            height: calc(100vh - 70px);
            overflow-y: auto;
            padding: 24px 14px;
            border-inline-end: 1px solid var(--admin-line);
            background: #fff;
        }

        .admin-sidebar-title {
            margin: 0 10px 16px;
            color: var(--admin-muted);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .admin-nav {
            display: grid;
            gap: 4px;
        }

        .admin-nav-link,
        .admin-nav-disabled {
            display: flex;
            align-items: center;
            gap: 11px;
            min-height: 40px;
            padding: 0 11px;
            border-radius: 5px;
            color: var(--admin-ink);
            font-size: 14px;
            text-decoration: none;
        }

        .admin-nav-link i,
        .admin-nav-disabled i {
            width: 17px;
            color: #668380;
            text-align: center;
        }

        .admin-nav-link:hover,
        .admin-nav-link.active {
            color: #126b6b;
            background: #d9f2ef;
        }

        .admin-nav-link.active {
            font-weight: 700;
        }

        .admin-nav-disabled {
            color: #98a9a7;
        }

        .admin-main {
            grid-column: 2;
            min-width: 0;
            padding: 28px clamp(16px, 3vw, 42px) 36px;
        }

        footer {
            position: relative;
            z-index: 101;
        }

        .admin-heading {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
            margin-bottom: 20px;
        }

        .admin-eyebrow {
            margin: 0 0 5px;
            /* color: #348c89; */
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .admin-heading h1 {
            margin: 0;
            font-size: 25px;
            font-weight: 700;
        }

        .admin-count {
            color: var(--admin-muted);
            font-size: 13px;
        }

        .admin-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 14px;
            padding: 12px;
            border: 1px solid var(--admin-line);
            border-radius: 6px;
            background: #fff;
        }

        .admin-search {
            display: flex;
            flex: 1 1 340px;
            max-width: 540px;
        }

        .admin-search input,
        .admin-sort select {
            min-height: 40px;
            border: 1px solid #cbdedb;
            color: var(--admin-ink);
            background: #fff;
        }

        .admin-search input {
            min-width: 0;
            flex: 1;
            padding: 0 12px;
            border-radius: 4px 0 0 4px;
        }

        .admin-search button {
            width: 44px;
            border: 0;
            border-radius: 0 4px 4px 0;
            color: #fff;
            /* background: #238f91; */
        }

        .admin-sort {
            display: flex;
            align-items: center;
            gap: 9px;
            color: var(--admin-muted);
            font-size: 13px;
        }

        .admin-sort select {
            min-width: 150px;
            padding: 0 30px 0 10px;
            border-radius: 4px;
        }

        .admin-table-wrap {
            overflow-x: auto;
            border: 1px solid #badbd5;
            border-radius: 5px;
            background: #fff;
        }

        .admin-table {
            width: 100%;
            min-width: 0;
            table-layout: fixed;
            margin: 0;
            color: var(--admin-ink);
            font-size: 12px;
            border-collapse: separate;
            border-spacing: 0;
        }

        .admin-table thead th:nth-child(1) { width: 14%; }
        .admin-table thead th:nth-child(2) { width: 6%; }
        .admin-table thead th:nth-child(3) { width: 6%; }
        .admin-table thead th:nth-child(4) { width: 20%; }
        .admin-table thead th:nth-child(5) { width: 15%; }
        .admin-table thead th:nth-child(6) { width: 10%; }
        .admin-table thead th:nth-child(7) { width: 9%; }
        .admin-table thead th:nth-child(8) { width: 9%; }
        .admin-table thead th:nth-child(9) { width: 11%; }

        .admin-table thead th {
            padding: 12px 16px;
            /* border-bottom: 1px solid #24aaa9;
            color: #103f40; */
            background: var(--admin-teal);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .admin-table tbody td {
            padding: 10px 16px;
            border-color: #c9e8df;
            vertical-align: middle;
            overflow-wrap: anywhere;
            background-color: transparent !important;
        }

        .admin-table .admin-sticky-col {
            position: sticky;
            left: 0;
            z-index: 2;
            min-width: 0;
            box-shadow: 1px 0 0 #c9e8df, 4px 0 6px -4px rgba(0, 0, 0, .18);
            background-clip: padding-box;
        }

        .admin-table thead th.admin-sticky-col {
            z-index: 4;
            background: var(--admin-teal) !important;
        }

        .admin-table tbody td.admin-sticky-col {
            background-color: #fff !important;
        }

        .admin-table.table-hover tbody tr:hover td.admin-sticky-col {
            background-color: #eaf6f6 !important;
        }

        .admin-avatar {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            overflow: hidden;
            border: 1px solid #badbd5;
            border-radius: 50%;
            color: #126b6b;
            background: #fff;
            font-weight: 700;
        }

        .admin-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .admin-action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .admin-action-button {
            display: grid;
            width: 34px;
            height: 34px;
            padding: 0;
            place-items: center;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 0 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        .admin-badge.active {
            color: #176a42;
            background: #d1f0dc;
        }

        .admin-badge.inactive {
            color: #735f21;
            background: #f8e8b1;
        }

        .admin-badge.role-admin {
            color: #125f70;
            background: #d0eef3;
        }

        .admin-badge.role-user {
            color: #4e5f5c;
            background: #e6ece9;
        }

        .admin-empty {
            padding: 34px 12px !important;
            color: var(--admin-muted);
            text-align: center;
        }

        .admin-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 16px;
            color: var(--admin-muted);
            font-size: 13px;
        }

        .admin-pagination nav p {
            margin: 0;
        }

        .table-hover tbody tr:hover td, .table-hover tbody tr:hover th {
            color: #126b6b !important;
            background-color: rgba(192, 245, 245, 0.5) !important;
        }

        @media (max-width: 1100px) {
            .admin-table {
                font-size: 11px;
            }

            .admin-table thead th,
            .admin-table tbody td {
                padding-inline: 6px;
            }

            .admin-avatar {
                width: 26px;
                height: 26px;
            }

            .admin-badge {
                padding-inline: 5px;
                font-size: 10px;
            }

            .admin-action-buttons {
                flex-wrap: wrap;
                justify-content: center;
                gap: 4px;
            }

            .admin-action-button {
                width: 28px;
                height: 28px;
            }
        }

        @media (max-width: 1000px) {
            .admin-toolbar,
            .admin-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .admin-search {
                max-width: none;
                flex-basis: auto;
            }

            .admin-sort {
                justify-content: space-between;
            }

            .admin-table-wrap {
                overflow: visible;
                border: 0;
                background: transparent;
            }

            .admin-table {
                display: block;
                table-layout: auto;
                border-spacing: 0;
            }

            .admin-table thead {
                position: absolute;
                width: 1px;
                height: 1px;
                padding: 0;
                margin: -1px;
                overflow: hidden;
                clip-path: inset(50%);
                white-space: nowrap;
                border: 0;
            }

            .admin-table tbody {
                display: grid;
                gap: 12px;
                width: 100%;
            }

            .admin-table tbody tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                border: 1px solid #badbd5;
                border-radius: 5px;
                background: #fff;
            }

            .admin-table tbody td {
                display: flex;
                flex-direction: column;
                width: auto;
                min-width: 0;
                padding: 8px;
                border: 0;
                white-space: normal;
                overflow-wrap: anywhere;
                background-color: transparent !important;
            }

            .admin-table tbody td::before {
                content: attr(data-label);
                margin-bottom: 4px;
                color: var(--admin-muted);
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
            }

            .admin-table tbody td:nth-child(1),
            .admin-table tbody td:nth-child(4),
            .admin-table tbody td:nth-child(9) {
                grid-column: 1 / -1;
            }

            .admin-table .admin-sticky-col {
                position: static;
                left: auto;
                z-index: auto;
                box-shadow: none;
            }

            .admin-table tbody td.admin-sticky-col,
            .admin-table tbody td.admin-actions-empty {
                background-color: transparent !important;
            }

            .admin-table tbody td.admin-actions-empty {
                display: none;
            }

            .admin-table tbody td.admin-empty {
                display: block;
                grid-column: 1 / -1;
            }

            .admin-table tbody td.admin-empty::before {
                content: none;
            }
        }

        @media (max-width: 760px) {
            .admin-dashboard {
                grid-template-columns: minmax(0, 1fr);
            }

            .admin-sidebar {
                position: static;
                width: auto;
                height: auto;
                overflow: visible;
                padding: 10px 12px;
                border-inline-end: 0;
                border-block-end: 1px solid var(--admin-line);
            }

            .admin-sidebar-title {
                margin-bottom: 8px;
            }

            .admin-nav {
                display: flex;
                overflow-x: auto;
            }

            .admin-nav-link,
            .admin-nav-disabled {
                flex: 0 0 auto;
            }

            .admin-main {
                grid-column: 1;
                padding: 22px 12px;
            }

            .admin-toolbar,
            .admin-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .admin-search {
                max-width: none;
                flex-basis: auto;
            }

            .admin-sort {
                justify-content: space-between;
            }

            .admin-avatar {
                width: 26px;
                height: 26px;
            }

            .admin-badge {
                min-height: 20px;
                padding: 0 6px;
                font-size: 10px;
            }

            .admin-action-buttons {
                flex-wrap: wrap;
                gap: 4px;
            }

            .admin-action-button {
                width: 28px;
                height: 28px;
            }
        }
    </style>

    <div class="admin-dashboard">
        @include('admin.partials.sidebar')

        <section class="admin-main">
            <header class="admin-heading">
                <p class="text-uppercase small fw-bold text-success mb-1">{{ __('Admin console') }}</p>
                <h1 class="h3 mb-0 fw-medium">{{ __('User Management') }}</h1>
                <span class="admin-count">{{ $all_users->total() }} {{ __('Users') }}</span>
            </header>

            @if (session('status'))
                <div class="alert alert-success py-2 mt-3" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2 mt-3" role="alert">{{ session('error') }}</div>
            @endif

            <div class="container-fluid mt-4">
            <form class="admin-toolbar" method="GET" action="{{ route('admin.users') }}">
                <div class="admin-search">
                    <label class="visually-hidden" for="user-search">{{ __('Search users') }}</label>
                    <input id="user-search" type="search" name="search" value="{{ request('search') }}"
                        placeholder="{{ __('Search by name or email') }}">
                    <button type="submit" aria-label="{{ __('Search users') }}" title="{{ __('Search') }}" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass text-white bg-primary"></i>
                    </button>
                </div>
                <div class="admin-sort">
                    <label for="user-sort">{{ __('Sort by') }}</label>
                    <select id="user-sort" name="sort" onchange="this.form.submit()">
                        <option value="latest" @selected(request('sort', 'latest') === 'latest')>{{ __('Newest') }}</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('Oldest') }}</option>
                        <option value="name_asc" @selected(request('sort') === 'name_asc')>{{ __('Name A to Z') }}</option>
                        <option value="name_desc" @selected(request('sort') === 'name_desc')>{{ __('Name Z to A') }}</option>
                    </select>
                </div>
            </form>

            <div class="admin-table-wrap">
                <table class="table admin-table table-hover admin-themed-table">
                    <thead>
                        <tr>
                            <th class="admin-sticky-col">{{ __('Name') }}</th>
                            <th>ID</th>
                            <th aria-label="{{ __('Avatar') }}"></th>
                            <th>{{ __('Email Address') }}</th>
                            <th>{{ __('Registered') }}</th>
                            <th>{{ __('Language') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Role') }}</th>
                            <th aria-label="{{ __('Actions') }}"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($all_users as $user)
                            @php
                                $profileUrl = Route::has('profile.show') ? route('profile.show', $user->id) : null;
                            @endphp
                            <tr @if ($profileUrl) style="cursor: pointer;" onclick="if (event.target.closest('a, button, form, input, select')) return; window.location.href = '{{ $profileUrl }}';" @endif>
                                <td class="fw-semibold admin-sticky-col" data-label="{{ __('Name') }}">
                                    @if (Route::has('profile.show'))
                                        <a href="{{ route('profile.show', $user->id) }}"
                                            class="text-decoration-none text-dark fw-bold">{{ $user->username ?: __('Unknown user') }}</a>
                                    @else
                                        <span class="text-dark fw-bold">{{ $user->username ?: __('Unknown user') }}</span>
                                    @endif
                                </td>
                                <td data-label="ID">{{ $user->id }}</td>
                                <td data-label="{{ __('Avatar') }}">
                                    <span class="admin-avatar">
                                        @if ($user->profile?->avatar)
                                                @php
                                                    $avatarPath = $user->profile->avatar;
                                                    $avatarUrl = str_starts_with($avatarPath, 'https://') || str_starts_with($avatarPath, 'http://')
                                                        ? $avatarPath : asset('storage/'.$avatarPath);
                                                @endphp
                                                <img src="{{ $avatarUrl }}" alt="{{ $user->username }}" class="rounded-circle navbar-avatar" width="36" height="36">
                                            @else
                                                {{ strtoupper(substr($user->username ?: '?', 0, 1)) }}
                                            @endif
                                    </span>
                                </td>
                                <td data-label="{{ __('Email Address') }}">{{ $user->email }}</td>
                                <td data-label="{{ __('Registered') }}">{{ \App\Support\LocalizedValue::dateTime($user->created_at, 'date') }}</td>
                                <td data-label="{{ __('Language') }}">{{ $user->preferred_language_label }}</td>
                                <td data-label="{{ __('Status') }}">
                                    <span class="admin-badge {{ $user->trashed() ? 'inactive' : 'active' }}">
                                        {{ $user->trashed() ? __('Inactive') : __('Active') }}
                                    </span>
                                </td>
                                <td data-label="{{ __('Role') }}">
                                    <span class="admin-badge {{ $user->role === 'admin' ? 'role-admin' : 'role-user' }}">
                                        {{ \App\Support\LocalizedValue::role($user->role) }}
                                    </span>
                                </td>
                                <td @if (Auth::id() === $user->id) class="admin-actions-empty" @else data-label="{{ __('Actions') }}" @endif>
                                    @if (Auth::id() !== $user->id)
                                        <div class="admin-action-buttons">
                                            @if ($user->trashed())
                                                <button type="button" class="btn btn-outline-success btn-sm admin-action-button"
                                                    data-bs-toggle="modal" data-bs-target="#activate-user-{{ $user->id }}"
                                                    aria-label="{{ __('Activate') }} {{ $user->username ?: __('Unknown user') }}" title="{{ __('Activate user') }}">
                                                    <i class="fa-solid fa-user-check"></i>
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-outline-danger btn-sm admin-action-button"
                                                    data-bs-toggle="modal" data-bs-target="#deactivate-user-{{ $user->id }}"
                                                    aria-label="{{ __('Deactivate') }} {{ $user->username ?: __('Unknown user') }}" title="{{ __('Deactivate user') }}">
                                                    <i class="fa-solid fa-user-slash"></i>
                                                </button>
                                            @endif
                                            <button type="button" class="btn btn-outline-primary btn-sm admin-action-button"
                                                data-bs-toggle="modal" data-bs-target="#change-role-user-{{ $user->id }}"
                                                aria-label="{{ $user->role === 'user' ? __('Make admin') : __('Change role') }} {{ $user->username ?: __('Unknown user') }}"
                                                title="{{ $user->role === 'user' ? __('Make admin') : __('Change role') }}">
                                                <i class="fa-solid fa-user-gear"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm admin-action-button"
                                                data-bs-toggle="modal" data-bs-target="#delete-user-{{ $user->id }}"
                                                aria-label="{{ __('Delete') }} {{ $user->username ?: __('Unknown user') }}"
                                                title="{{ __('Delete') }}">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="admin-empty" colspan="9">{{ __('No users match this search.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="admin-pagination d-flex justify-content-center">
                {{ $all_users->withQueryString()->links() }}
            </div>
            </div>
        </section>
    </div>

    @foreach ($all_users as $user)
        @if (Auth::id() !== $user->id)
            @include('admin.users.modals.status')
            @include('admin.users.modals.role')
            @include('admin.users.modals.delete')
        @endif
    @endforeach
@endsection
