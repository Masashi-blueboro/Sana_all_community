<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    @php
        // Show a sidebar when the page sets @section('sidebar', 'community', 'events', or 'profile')
        // Use the event sidebar on events.* pages without an explicit setting
        $sidebar = trim($__env->yieldContent('sidebar'));
        if ($sidebar === '') {
            if (request()->routeIs('events.*')) {
                $sidebar = 'events';
            } elseif (request()->routeIs('helps.*')) {
                $sidebar = 'helps';
            } elseif (request()->routeIs('browse.index') && request('section') === 'events') {
                $sidebar = 'events';
            }
        }
        $inCommunity = $sidebar === 'community' || request()->routeIs('community.*');
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name') }} | @yield('title')</title>

    <!-- App icon (home screen / install) -->
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#198754">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Sana">
    <link rel="apple-touch-icon" href="{{ asset('images/pwa-icon-192.png') }}">


    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/sass/account-discovery-entry.scss', 'resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">

    <!-- FAVICON -->
    <link rel="icon" type="image/jpeg" href="{{ asset('images/onlylogo.jpg') }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/mainimage.jpg') }}">

    {{-- Header styles --}}
<style>
        html[lang="ceb"] {
            font-size: 87.5%;
        }

        #global-search-modal .modal-dialog {
            width: calc(100% - 1rem);
            max-width: 500px;
            margin-right: auto;
            margin-left: auto;
        }

        .modal-backdrop {
            z-index: 1105;
        }

        .modal {
            z-index: 1110;
        }

        .site-watermark {
            position: fixed;
            inset: 64px 0 0;
            z-index: 101;
            background-image: url("{{ asset('images/onlylogo.jpg') }}");
            background-position: center;
            background-repeat: no-repeat;
            background-size: min(46vw, 420px) auto;
            opacity: 0.045;
            pointer-events: none;
        }

        .site-watermark--sidebar {
            background-position: calc(50% + 9.375vw) center;
        }

        .site-watermark--events {
            background-position: calc(50% + 9.375vw) calc(50% + 404px - 50vh);
        }

        .site-watermark--browse {
            background-position: calc(50% + 124px) center;
        }

        @media (max-width: 1199.98px) {
            .site-watermark {
                top: 72px;
            }

            .site-watermark--events {
                background-position-y: center;
            }
        }

        @media (max-width: 899.98px) {
            .site-watermark {
                top: 112px;
            }
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            .site-watermark--sidebar {
                background-position: calc(50% + 12.5vw) center;
            }
        }

        @media (max-width: 767.98px) {
            .site-watermark--sidebar,
            .site-watermark--browse {
                background-position: center;
            }
        }

        /* Highlight COMMUNITY in orange while on a community page */
        .nav-link.community-nav-active {
            color: #F58634;
            font-weight: 700;
        }

        .header-list:hover,
        .header-list:focus-visible,
        .header-list-ja:hover,
        .header-list-ja:focus-visible {
            color: #126b6b !important;
            background-color: rgba(192, 245, 245, 0.5) !important;
        }

        .nav-link.header-list-active {
            color: #F58634 !important;
            font-weight: 700;
        }

        .navbar-avatar {
            width: 36px;
            height: 36px;
            object-fit: cover;
        }

        .message-chat-panel {
            position: fixed;
            right: 16px;
            bottom: 16px;
            z-index: 1080;
            display: flex;
            width: min(360px, calc(100vw - 32px));
            height: min(480px, calc(100vh - 32px));
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #cbd8d3;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 10px 36px #102c2540;
        }

        .message-chat-panel[hidden] {
            display: none;
        }

        .message-chat-panel.message-chat-panel--fullscreen {
            top: 50%;
            left: 50%;
            right: auto;
            bottom: auto;
            width: min(var(--message-chat-fullscreen-width, 1100px), calc(100vw - 48px));
            height: min(800px, calc(100vh - 48px));
            max-width: none;
            max-height: none;
            border-radius: 12px;
            transform: translate(-50%, -50%);
        }

        @supports (height: 100dvh) {
            .message-chat-panel.message-chat-panel--fullscreen {
                height: min(800px, calc(100dvh - 48px));
            }
        }

        .message-chat-panel.message-chat-panel--fullscreen .message-chat-item,
        .message-chat-panel.message-chat-panel--fullscreen .message-chat-bubble {
            max-width: 100%;
        }

        .message-chat-panel.message-chat-panel--fullscreen .message-chat-item p {
            overflow-wrap: anywhere;
        }

        .message-chat-header {
            display: flex;
            min-height: 58px;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: #174e45;
            color: #fff;
            cursor: grab;
            touch-action: none;
            user-select: none;
        }

        .message-chat-header:active {
            cursor: grabbing;
        }

        .message-chat-panel.message-chat-panel--fullscreen .message-chat-header,
        .message-chat-panel.message-chat-panel--fullscreen .message-chat-header:active {
            cursor: default;
            touch-action: auto;
        }

        .message-chat-header h2 {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-right: 8px;
        }

        .message-chat-close {
            display: grid;
            flex: 0 0 auto;
            width: 34px;
            height: 34px;
            place-items: center;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: inherit;
            cursor: pointer;
            touch-action: manipulation;
        }

        .message-chat-close:hover,
        .message-chat-close:focus-visible {
            background: #ffffff24;
            
        }

        .message-chat-status {
            padding: 8px 14px 0;
            color: #68736f;
            font-size: 0.875rem;
        }

        .message-chat-list {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 8px;
            overflow-y: auto;
            min-height: 0;
            margin: 0;
            padding: 12px;
            list-style: none;
        }

        .message-chat-form {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            padding: 10px;
            border-top: 1px solid #dce4e0;
        }

        .message-chat-form textarea {
            min-height: 40px;
            max-height: 112px;
            resize: vertical;
        }

        .message-chat-form button {
            flex: 0 0 42px;
            height: 40px;
        }

        .message-chat-item {
            max-width: 84%;
            align-self: flex-start;
            padding: 8px 10px;
            border-radius: 8px 8px 8px 2px;
            background: #f0f3f1;
            overflow-wrap: anywhere;
        }

        .message-chat-item--mine {
            align-self: flex-end;
            border-radius: 8px 8px 2px 8px;
            background: #e1f1e9;
        }

        .message-chat-sender {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 5px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .message-chat-avatar {
            display: grid;
            width: 26px;
            height: 26px;
            flex: 0 0 26px;
            place-items: center;
            overflow: hidden;
            border-radius: 50%;
            background: #dce9e3;
            color: #174e45;
            font-size: 0.75rem;
            text-decoration: none;
        }

        .message-chat-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .message-chat-item p {
            margin: 0;
            white-space: pre-wrap;
        }

        .message-chat-translation {
            margin-top: 6px !important;
            padding-top: 6px;
            border-top: 1px solid #cbd8d3;
            color: #174e45;
            font-size: 0.9em;
        }

        .message-chat-item time {
            display: block;
            margin-top: 4px;
            color: #68736f;
            font-size: 0.72rem;
        }

        .message-call-buttons {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 4px;
        }

        .message-call-start {
            display: grid;
            width: 32px;
            height: 32px;
            place-items: center;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: #fff;
            cursor: pointer;
            touch-action: manipulation;
        }

        .message-call-start:hover,
        .message-call-start:focus-visible {
            background: #ffffff24;
        }

        .message-call-start:disabled {
            cursor: not-allowed;
            opacity: 0.45;
        }

        .message-call-overlay {
            position: fixed;
            inset: 0;
            z-index: 1100;
            display: grid;
            place-items: center;
            padding: 16px;
            background: #102c2578;
        }

        .message-call-overlay[hidden],
        .message-call-stage[hidden],
        .message-call-audio-state[hidden],
        .message-call-actions button[hidden] {
            display: none !important;
        }

        .message-call-dialog {
            width: min(1100px, 100%);
            max-height: calc(100vh - 32px);
            overflow-y: auto;
            padding: 20px;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 16px 48px #102c2540;
        }

        .message-call-dialog h2 {
            margin-bottom: 8px;
            color: #174e45;
            font-size: 1.15rem;
        }

        .message-call-stage {
            position: relative;
            display: grid;
            place-items: center;
            min-height: 180px;
            margin: 16px 0;
            overflow: hidden;
            border-radius: 8px;
            background: #14211e;
        }

        .message-call-stage video {
            display: block;
            width: 100%;
            height: min(62vh, 700px);
            object-fit: contain;
        }

        .message-call-stage .message-call-local-video {
            position: absolute;
            right: 10px;
            bottom: 10px;
            width: min(28%, 140px);
            height: auto;
            aspect-ratio: 16 / 9;
            border: 2px solid #fff;
            border-radius: 6px;
        }

        .message-call-audio {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            pointer-events: none;
        }

        .message-call-audio-state {
            display: grid;
            min-height: 120px;
            place-items: center;
            color: #174e45;
            font-size: 2.5rem;
        }

        .message-call-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 18px;
        }

        .message-call-privacy-note {
            margin: 12px 0 0;
            color: #68736f;
            font-size: 0.8rem;
        }

        .no-arrow::after {
        display: none !important;
        }

        .dropdown-icon-lg {
            font-size: 20px;
        }

        .header-search-button {
            border-radius: 0.5rem;
            transition: box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .header-search-button:hover,
        .header-search-button:focus-visible {
            background-color: rgba(192, 245, 245, 0.5) !important;
            box-shadow: 0 0.25rem 0.75rem rgba(18, 107, 107, 0.28);
        }

        .nav-icons{
            width: 100px;
            height: auto;
        }

        .category-nav .nav-link:hover,
        .category-nav .nav-link:focus-visible {
           color: #126b6b !important;
            background-color: rgba(192, 245, 245, 0.5) !important;
        }

        .dropdown-menu .dropdown-item:hover,
        .dropdown-menu .dropdown-item:focus-visible {
            color: #126b6b !important;
            background-color: rgba(192, 245, 245, 0.5) !important;
        }

        .navbar .account-dropdown-menu .dropdown-item {
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            white-space: nowrap;
            gap: 0.5rem;
        }

        .navbar .account-dropdown-menu .dropdown-item > i {
            flex: 0 0 auto;
            width: 1.25rem;
            text-align: center;
        }

        .navbar .message-dropdown-menu {
            width: 16rem;
            min-width: 16rem !important;
            max-width: calc(100vw - 1rem);
        }

        .navbar .message-dropdown-menu .js-open-message-chat {
            white-space: normal;
        }

        .navbar .message-dropdown-menu .text-break {
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .btn-create{
            width: auto;
            min-height: 30px;
            padding: 0.25rem 0.7rem;
            text-align: center !important;
            font-size: 0.9rem;
        }

        .btn-custom-outline:hover,
        .btn-custom-outline:active {
            color: #ffffff !important;
        }

        .user-menu-icon{
            width: 20px;
            height: auto;
        }

        @media (max-width: 480px) {
            .message-chat-panel {
                right: 10px;
                bottom: 10px;
                width: calc(100vw - 20px);
                height: min(60vh, 480px);
            }
        }
</style>

    <style>
        .navbar-avatar {
            width: 36px;
            height: 36px;
            object-fit: cover;
        }

        .dropdown-item--unread {
            background-color: #e3f2ec !important;
        }

        .dropdown-item--unread:hover,
        .dropdown-item--unread:focus-visible {
            background-color: #cfe8dc !important;
        }

        .auth-main {
            display: grid;
            min-height: calc(100svh - 68px);
            padding: 32px 16px;
            background: #f5f8f7;
        }

        .auth-main>.container {
            width: 100%;
            max-width: 960px;
        }

        .auth-main>.container>.row>.col-md-8 {
            width: 100%;
            max-width: 820px;
        }

        .auth-main .card,
        .category-form-panel .card {
            border-color: #d8e7e4;
            box-shadow: 0 12px 32px #173d3d12;
        }

        .auth-main .card-body,
        .category-form-panel .card-body {
            padding: clamp(1.25rem, 3vw, 2.5rem);
        }

        .category-form-main {
            display: grid;
            min-height: calc(100svh - 68px);
            padding: 32px 16px;
            background: #f5f8f7;
        }

        .category-form-panel {
            width: min(100%, 620px);
        }

      
        .message-chat-panel {
            position: fixed;
            right: 16px;
            bottom: 16px;
            z-index: 1080;
            display: flex;
            width: min(360px, calc(100vw - 32px));
            height: min(480px, calc(100vh - 32px));
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #cbd8d3;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 10px 36px #102c2540;
        }

        .message-chat-panel[hidden] {
            display: none;
        }

        .message-chat-header {
            display: flex;
            min-height: 58px;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: #174e45;
            color: #fff;
        }

        .message-chat-header h2 {
            margin: 0;
            margin-right: 8px;
            font-size: 1rem;
            font-weight: 700;
        }

        .message-chat-fullscreen,
        .message-chat-close {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: inherit;
        }

        .message-chat-fullscreen:hover,
        .message-chat-fullscreen:focus-visible,
        .message-chat-close:hover,
        .message-chat-close:focus-visible {
            background: #ffffff24;
            
        }

        .message-chat-status {
            padding: 8px 14px 0;
            color: #68736f;
            font-size: 0.875rem;
        }

        .message-chat-list {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 8px;
            overflow-y: auto;
            margin: 0;
            padding: 12px;
            list-style: none;
        }

        .message-chat-form {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            padding: 10px;
            border-top: 1px solid #dce4e0;
        }

        .message-chat-form textarea {
            min-height: 40px;
            max-height: 112px;
            resize: vertical;
        }

        .message-chat-form button {
            flex: 0 0 42px;
            height: 40px;
        }

        .message-chat-item {
            max-width: 84%;
            align-self: flex-start;
            display: flex;
            align-items: flex-end;
            gap: 4px;
            overflow-wrap: anywhere;
        }

        .message-chat-item--mine {
            align-self: flex-end;
            max-width: 100%;
        }

        .message-chat-bubble {
            max-width: 84%;
            padding: 8px 10px;
            border-radius: 8px 8px 8px 2px;
            background: #f0f3f1;
        }

        .message-chat-item--mine .message-chat-bubble {
            border-radius: 8px 8px 2px 8px;
            background: #e1f1e9;
        }

        .message-chat-sender {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 5px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .message-chat-avatar {
            display: grid;
            width: 26px;
            height: 26px;
            flex: 0 0 26px;
            place-items: center;
            overflow: hidden;
            border-radius: 50%;
            background: #dce9e3;
            color: #174e45;
            font-size: 0.75rem;
        }

        .message-chat-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .message-chat-item p {
            margin: 0;
            white-space: pre-wrap;
        }

        .message-chat-item time {
            display: block;
            margin-top: 4px;
            color: #68736f;
            font-size: 0.72rem;
        }

        .message-chat-item--call-event {
            align-self: center;
            display: block;
            max-width: 100%;
            padding: 4px 10px;
            border-radius: 999px;
            background: transparent;
            color: #68736f;
            text-align: center;
        }

        .message-chat-actions {
            display: flex;
            justify-content: flex-end;
            gap: 6px;
            margin-top: 8px;
        }

        .message-chat-actions button {
            display: grid;
            width: 28px;
            height: 28px;
            place-items: center;
            padding: 2px 6px;
            border: 0;
            background: transparent;
            color: #68736f;
            font-size: 0.8rem;
        }

        .message-chat-actions button:hover,
        .message-chat-actions button:focus-visible {
            color: #174e45;
            outline: 2px solid #174e45;
            outline-offset: 2px;
        }

        .message-chat-edit {
            width: 100%;
            min-height: 64px;
            resize: vertical;
        }

        .no-arrow::after {
        display: none !important;
        }

        .dropdown-icon-lg {
            font-size: 20px;
        }

        .navbar-icon-group {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        /* Bootstrap controls menu display; override Tailwind's collapse visibility. */
        #navbarSupportedContent {
            visibility: visible;
        }

        .navbar-icon-group .nav-link {
            padding-right: 0.35rem;
            padding-left: 0.35rem;
        }

        .language-dropdown-toggle {
            position: relative;
            top: 6px;
            font-size: 1.3rem;
            font-weight: 650;
        }
        .language-dropdown-menu { min-width: 8rem; padding-block: 0.25rem; }
        .language-dropdown-menu .dropdown-item { padding: 0.35rem 0.85rem; font-size: 0.9rem; }

        .navbar-icon-group + .navbar-icon-group {
            margin-left: -0.35rem;
        }

        .nav-icons{
            width: 150px;
            height: auto;
            top: 5px;
        }

        .category-nav .nav-link:hover,
        .category-nav .nav-link:focus-visible,
        .category-nav .nav-link.active {
           color: #126b6b !important;
            background-color: rgba(192, 245, 245, 0.5) !important;
        }

        .category-nav {
            flex-wrap: wrap;
        }

        .category-menu {
            position: static;
            display: flex;
            flex-wrap: wrap;
            gap: 0;
            margin: 0;
            padding: 0;
            border: 0;
            transform: none !important;
        }

        .category-nav .category-nav-link {
            white-space: nowrap;
        }

        .dropdown-menu .dropdown-item:hover,
        .dropdown-menu .dropdown-item:focus-visible {
            color: #126b6b !important;
            background-color: rgba(192, 245, 245, 0.5) !important;
        }

        .btn-create{
            width: auto;
            min-height: 30px;
            padding: 0.25rem 0.7rem;
            text-align: center !important;
            font-size: 0.9rem;
        }

        .btn-custom-outline:hover,
        .btn-custom-outline:active {
            color: #ffffff !important;
        }

        .user-menu-icon{
            width: 20px;
            height: auto;
        }
        .all-navbar{
            left: 1px;
            min-width: 0;
        }

        .all-navbar > .navbar-nav {
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center;
            max-width: 100%;
            overflow: visible;
            white-space: nowrap;
        }

        .all-navbar > .navbar-nav > .category-nav,
        .all-navbar > .navbar-nav > .navbar-icon-group {
            flex: 0 0 auto;
        }

        .category-position{
            margin-top: 8.5px;
        }

        .all-navbar .category-nav {
            flex-wrap: nowrap !important;
            white-space: nowrap;
        }

        .all-navbar .category-nav > ul {
            flex-wrap: nowrap !important;
            white-space: nowrap;
        }

        .all-navbar .navbar-icon-group {
            display: flex;
            align-items: center;
        }

        .all-navbar .nav-link,
        .all-navbar .btn-create {
            border-radius: 0.5rem;
            transition: box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .all-navbar .nav-link:hover,
        .all-navbar .nav-link:focus-visible,
        .all-navbar .btn-create:hover,
        .all-navbar .btn-create:focus-visible {
            border-radius: 0.5rem;
            background-color: rgba(192, 245, 245, 0.5) !important;
            box-shadow: 0 0.25rem 0.75rem rgba(18, 107, 107, 0.28);
        }

        .all-navbar .header-list:hover,
        .all-navbar .header-list-ja:hover {
            background-color: transparent !important;
        }

        .header-list,
        .header-list-ja,
        .header-list > span,
        .header-list-ja > span{
            font-size: 1rem !important;
            line-height: 1.5;
            white-space: nowrap;
        }

        .header-list,
        .header-list-ja {
            display: inline-flex;
            align-items: center;
            margin-top: 0 !important;
        }

        .position{
            vertical-align: -50px;
        }

        @media (min-width: 1200px) {
            .all-navbar > .navbar-nav > .category-nav {
                display: flex;
                align-items: center;
                flex-wrap: nowrap;
            }
        }

        @media (min-width: 1200px) {
            .all-navbar > .navbar-nav {
                flex-wrap: nowrap;
                align-items: center;
            }

            .all-navbar > .navbar-nav > .category-nav:first-child {
                flex: 1 1 auto;
                min-width: 0;
                overflow: hidden;
            }

            .all-navbar > .navbar-nav > .category-nav:first-child > .category-menu {
                display: flex !important;
                position: static !important;
                transform: translateY(2px) !important;
                flex-wrap: nowrap;
                min-width: 0;
                overflow: hidden;
            }

            .all-navbar > .navbar-nav > .category-nav:first-child > .category-menu > li {
                flex: 0 1 auto;
                min-width: 0;
            }

            .all-navbar > .navbar-nav > .navbar-icon-group,
            .all-navbar > .navbar-nav > .nav-item.dropdown {
                flex: 0 0 auto;
            }
        }

        @media (max-width: 480px) {
            .message-chat-panel {
                right: 10px;
                bottom: 10px;
                width: calc(100vw - 20px);
                height: min(60vh, 480px);
            }
        }

        @media (max-width: 767.98px) {
            .message-chat-panel,
            .message-chat-panel.message-chat-panel--fullscreen {
                top: auto;
                left: auto;
                right: max(8px, env(safe-area-inset-right));
                bottom: max(8px, env(safe-area-inset-bottom));
                width: min(320px, calc(100vw - 20px));
                height: min(360px, calc(100vh - 20px));
                max-width: calc(100vw - 16px);
                max-height: calc(100vh - 20px);
                border-radius: 12px;
                transform: none;
            }

            .message-chat-panel .message-chat-fullscreen {
                display: none;
            }
        }

        @supports (height: 100dvh) {
            @media (max-width: 767.98px) {
                .message-chat-panel,
                .message-chat-panel.message-chat-panel--fullscreen {
                    height: min(360px, calc(100dvh - 20px));
                    max-height: calc(100dvh - 20px);
                }
            }
        }

        .message-chat-panel.message-chat-panel--call-docked,
        .message-chat-panel.message-chat-panel--fullscreen.message-chat-panel--call-docked {
            position: relative !important;
            inset: auto !important;
            width: 100% !important;
            height: 100% !important;
            min-height: 0 !important;
            max-width: none !important;
            max-height: none !important;
            transform: none !important;
            z-index: 1;
            border-radius: 12px;
        }

        .message-chat-panel--call-docked .message-chat-fullscreen {
            display: none;
        }

        .message-chat-panel--call-docked .message-chat-header,
        .message-chat-panel--call-docked .message-chat-header:active {
            cursor: default;
            touch-action: auto;
        }

        .message-chat-view-tabs {
            display: flex;
            flex: 0 0 auto;
            gap: 6px;
            padding: 8px 10px 0;
        }

        .message-chat-view-tabs[hidden],
        .message-chat-list[hidden],
        .message-chat-form[hidden],
        .message-chat-files[hidden],
        .message-chat-files-empty[hidden] {
            display: none !important;
        }

        .message-chat-view-tabs button {
            flex: 1 1 0;
            padding: 6px 10px;
            border: 1px solid #cbd8d3;
            border-radius: 6px;
            background: #fff;
            color: #174e45;
        }

        .message-chat-view-tabs button[aria-pressed="true"] {
            border-color: #174e45;
            background: #174e45;
            color: #fff;
        }

        .message-chat-files {
            display: flex;
            flex: 1;
            flex-direction: column;
            overflow-y: auto;
            min-height: 0;
            padding: 12px;
        }

        .message-chat-files-list {
            display: grid;
            gap: 8px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .message-chat-files-empty {
            margin: auto;
            color: #68736f;
            text-align: center;
        }

        .message-chat-file a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border: 1px solid #dce4e0;
            border-radius: 8px;
            color: #174e45;
            text-decoration: none;
        }

        .message-chat-file a:hover,
        .message-chat-file a:focus-visible {
            border-color: #174e45;
            background: #f0f7f3;
        }

        .message-chat-file-name {
            min-width: 0;
            flex: 1;
            overflow-wrap: anywhere;
        }

        .message-chat-file-download {
            flex: 0 0 auto;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .message-chat-attachment {
            max-width: 100%;
            margin-top: 6px;
        }

        .message-chat-attachment-preview-link {
            display: block;
            width: fit-content;
            max-width: 100%;
        }

        .message-chat-attachment-preview-link img {
            display: block;
            max-width: min(100%, 260px);
            max-height: 240px;
            border-radius: 6px;
            object-fit: contain;
        }

        .message-chat-attachment-info {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 5px;
        }

        .message-chat-attachment-name {
            min-width: 0;
            overflow-wrap: anywhere;
            font-size: 0.85rem;
        }

        .message-chat-actions a.message-chat-download {
            display: grid;
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
            place-items: center;
            padding: 2px 6px;
            color: #68736f;
            font-size: 0.8rem;
            text-decoration: none;
        }

        .message-chat-actions a.message-chat-download:hover,
        .message-chat-actions a.message-chat-download:focus-visible {
            color: #174e45;
            outline: 2px solid #174e45;
            outline-offset: 2px;
        }

        .message-chat-form {
            flex-direction: column;
            align-items: stretch;
        }

        .message-chat-composer-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            width: 100%;
        }

        .message-chat-composer-row textarea {
            min-width: 0;
            flex: 1;
        }

        .message-chat-composer-row button {
            flex: 0 0 42px;
            height: 40px;
        }

        .message-chat-attachment-preview {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 8px;
            border-radius: 6px;
            background: #f0f3f1;
        }

        .message-chat-attachment-preview[hidden] {
            display: none !important;
        }

        .message-chat-attachment-preview span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .message-chat-attachment-preview button {
            display: grid;
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
            place-items: center;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: #68736f;
        }

        .message-chat-attachment-hint {
            color: #68736f;
            font-size: 0.75rem;
        }

        .message-call-overlay.message-call-overlay--sidebar-open {
            grid-template-columns: minmax(0, 1fr) minmax(280px, 360px);
            gap: 16px;
            padding: 24px;
            place-items: stretch;
            direction: ltr;
        }

        .message-call-overlay--sidebar-open .message-call-dialog {
            width: 100%;
            height: 100%;
            max-height: none;
            margin: 0 auto;
        }

        html[dir="rtl"] .message-call-overlay--sidebar-open .message-call-dialog,
        html[dir="rtl"] .message-call-overlay--sidebar-open .message-chat-panel {
            direction: rtl;
        }

        @media (max-width: 767.98px) {
            .message-call-overlay.message-call-overlay--sidebar-open {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: minmax(0, 1fr) minmax(0, 1fr);
                align-items: stretch;
                gap: 8px;
                overflow: hidden;
                padding: max(8px, env(safe-area-inset-top)) 8px max(8px, env(safe-area-inset-bottom));
            }

            .message-call-overlay--sidebar-open .message-call-dialog {
                width: 100%;
                height: 100%;
                min-height: 0;
                max-height: none;
                overflow-y: auto;
                padding: 10px;
            }

            .message-call-overlay--sidebar-open .message-call-stage {
                min-height: 100px;
                margin: 8px 0;
            }

            .message-call-overlay--sidebar-open .message-call-stage video {
                height: min(22vh, 180px);
            }

            .message-call-overlay--sidebar-open .message-call-audio-state {
                min-height: 72px;
            }

            .message-call-overlay--sidebar-open .message-call-privacy-note {
                margin-top: 4px;
                font-size: 0.72rem;
            }

            .message-call-overlay--sidebar-open .message-call-actions {
                gap: 6px;
                margin-top: 8px;
            }

            .message-call-overlay--sidebar-open .message-chat-panel.message-chat-panel--call-docked {
                min-height: 0;
            }
        }

        /* A single row is too tight at 1200–1399px, so reduce text size and spacing slightly */
        @media (min-width: 1200px) and (max-width: 1399.98px) {
            .all-navbar .header-list,
            .all-navbar .header-list-ja {
                margin-right: 0.35rem !important;
            }

            .all-navbar .header-list,
            .all-navbar .header-list-ja,
            .all-navbar .header-list > a,
            .all-navbar .category-nav .h6 {
                font-size: 0.9rem !important;
            }

            .all-navbar .nav-link {
                padding-left: 0.35rem;
                padding-right: 0.35rem;
            }
        }

        /* Cebuano category names are long, so shrink them to fit on one screen */
        .all-navbar .header-list.header-list-compact {
            font-size: 0.75rem !important;
            margin-right: 0.5rem !important;
        }

        /* Below 1200px, collapse the header navigation into a vertical layout */
        @media (max-width: 1199.98px) {
            .navbar > .container-fluid > .my-auto {
                width: 100%;
            }

            .all-navbar {
                position: relative;
                left: 0;
                margin-top: 8px;
                padding: 12px 4px 8px;
                border-top: 1px solid #e9ecef;
            }

            .all-navbar .navbar-nav {
                display: flex;
                flex-direction: column !important;
                align-items: stretch;
                gap: 2px;
            }

            .all-navbar .navbar-nav .mt-1,
            .all-navbar .navbar-nav .mt-2,
            .all-navbar .navbar-nav .mt-3,
            .all-navbar .navbar-nav.my-auto {
                margin-top: 0 !important;
            }

            .all-navbar .navbar-nav > .category-nav,
            .all-navbar .navbar-nav > .navbar-icon-group,
            .all-navbar .navbar-nav > .nav-item {
                width: 100%;
                display: flex;
                margin: 0 !important;
            }

            .all-navbar .navbar-nav > .category-nav:first-child {
                position: relative;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu {
                display: none !important;
                width: 100%;
                margin: 0.25rem 0 0 !important;
                padding: 0.25rem 0;
                border: 1px solid #e9ecef;
                border-radius: 0.5rem;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu.show {
                display: block !important;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu > li {
                width: 100%;
                margin: 0 !important;
            }

            .all-navbar .nav-link,
            .all-navbar .btn-create {
                width: 100%;
                justify-content: flex-start;
                padding: 8px 10px;
            }

            .all-navbar .navbar-icon-group {
                flex-wrap: wrap;
                gap: 4px;
            }

            .all-navbar .navbar-icon-group .nav-item,
            .all-navbar .navbar-icon-group .nav-link {
                width: auto;
            }

            .all-navbar .navbar-icon-group .nav-link {
                display: grid;
                width: 40px;
                height: 40px;
                padding: 0;
                place-items: center;
                border: 1px solid #e9ecef;
                border-radius: 10px;
            }

            .all-navbar .navbar-nav > .dropdown-sm {
                width: auto;
                align-self: stretch;
            }

            .all-navbar .navbar-nav > .dropdown-sm > .nav-link {
                width: 100%;
            }
        }

        @media (max-width: 1199.98px) {
            .navbar {
                position: sticky !important;
                top: 0;
            }

            .navbar-toggler {
                display: none;
            }

            .navbar > .container-fluid > .my-auto {
                width: auto;
            }

            .all-navbar {
                display: block !important;
                margin-top: 0;
                padding: 0;
                border-top: 0;
                overflow: visible;
            }

            .all-navbar .navbar-nav {
                flex-direction: row !important;
                flex-wrap: wrap;
                align-items: center;
                gap: 4px;
            }

            .all-navbar .navbar-nav > .category-nav,
            .all-navbar .navbar-nav > .navbar-icon-group,
            .all-navbar .navbar-nav > .nav-item {
                width: auto;
            }

            .all-navbar .navbar-nav > .category-nav:first-child {
                width: auto;
                flex: 0 0 auto;
                z-index: 3;
            }

            .all-navbar .navbar-nav > .view-all-nav-item {
                display: none !important;
            }

            .all-navbar .navbar-nav .category-menu-view-all {
                display: none !important;
            }

            .all-navbar .nav-link,
            .all-navbar .btn-create {
                width: auto;
                justify-content: center;
                padding: 8px 6px;
            }

            .all-navbar .navbar-icon-group {
                flex-wrap: nowrap;
                gap: 2px;
                position: relative;
                z-index: 2;
                flex: 0 0 auto;
            }

            .all-navbar .navbar-icon-group .nav-item,
            .all-navbar .navbar-icon-group .nav-link,
            .all-navbar .navbar-nav > .dropdown-sm > .nav-link {
                width: auto;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu {
                position: absolute;
                top: 100%;
                left: auto;
                right: 0;
                z-index: 1101;
                width: auto;
                min-width: 10rem;
                max-width: calc(100vw - 1rem);
                margin-top: 0.25rem !important;
                padding: 0.25rem 0;
                background: #fff;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu.show {
                display: block !important;
                visibility: visible;
                opacity: 1;
                pointer-events: auto;
                flex-direction: column !important;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu > li {
                display: block;
                width: 100%;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu .dropdown-item {
                display: block;
                width: 100%;
                padding: 0.5rem 0.75rem;
                white-space: nowrap;
            }

            .all-navbar .language-dropdown-menu {
                position: absolute;
                top: 100%;
                right: 0;
                z-index: 1101;
                min-width: 10rem;
                margin-top: 0.25rem !important;
                padding: 0.25rem 0;
                background: #fff;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            }

            .all-navbar .language-dropdown-menu.show {
                display: block !important;
            }

            .all-navbar .language-dropdown-menu li,
            .all-navbar .language-dropdown-menu form,
            .all-navbar .language-dropdown-menu button {
                display: block;
                width: 100%;
            }

            .all-navbar .language-dropdown-menu button {
                padding: 0.5rem 0.75rem;
                text-align: left;
                white-space: nowrap;
            }
        }
    </style>

    <style>
        .navbar {
            position: sticky;
            top: 0;
            z-index: 1100;
            min-height: 64px;
            padding-top: 0.375rem;
            padding-bottom: 0.375rem;
            background-color: #fff;
        }

        .navbar {
            min-height: clamp(52px, 5vw, 64px);
            padding-right: clamp(0.25rem, 1vw, 0.75rem);
            padding-left: clamp(0.25rem, 1vw, 0.75rem);
        }

        .navbar > .container-fluid,
        .navbar-brand,
        .navbar > .container-fluid > .my-auto,
        .all-navbar,
        .all-navbar .navbar-nav,
        .all-navbar .navbar-nav > .nav-item,
        .all-navbar .navbar-icon-group,
        .all-navbar .navbar-icon-group > .nav-item {
            align-items: center;
        }

        .all-navbar .navbar-nav .mt-1,
        .all-navbar .navbar-nav .mt-2,
        .all-navbar .navbar-nav .mt-3,
        .all-navbar .navbar-nav .navbar-icon-group .nav-item {
            margin-top: 0 !important;
        }

        .all-navbar .language-dropdown-toggle {
            top: 0;
        }

        .navbar-brand {
            flex-shrink: 1;
            min-width: 0;
            gap: clamp(0.25rem, 0.8vw, 0.5rem) !important;
        }

        .navbar-brand img {
            width: auto;
            height: clamp(30px, 3.2vw, 40px) !important;
        }

        .navbar-brand .h5 {
            font-size: clamp(0.78rem, 1.2vw, 1.25rem);
        }

        .all-navbar .header-list,
        .all-navbar .header-list-ja,
        .all-navbar .header-list > a,
        .all-navbar .category-nav .h6 {
            font-size: clamp(0.9rem, 1.2vw, 1.15rem) !important;
        }

        .all-navbar .header-list.header-list-compact {
            font-size: clamp(0.85rem, 1vw, 1rem) !important;
        }

        .all-navbar .nav-link,
        .all-navbar .btn-create {
            padding-right: clamp(0.25rem, 0.55vw, 0.7rem);
            padding-left: clamp(0.25rem, 0.55vw, 0.7rem);
        }

        .all-navbar .navbar-icon-group .nav-link {
            min-width: clamp(32px, 3vw, 40px);
            min-height: clamp(32px, 3vw, 40px);
        }

        .all-navbar .navbar-icon-group .nav-link {
            width: clamp(32px, 3vw, 40px);
            height: clamp(32px, 3vw, 40px);
        }

        .all-navbar #languageDropdown {
            max-width: clamp(100px, 12vw, 150px);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: clamp(0.7rem, 0.9vw, 1rem);
        }

        .all-navbar > .navbar-nav > .btn-primary {
            min-height: clamp(30px, 3vw, 38px);
            padding: clamp(0.2rem, 0.5vw, 0.45rem) clamp(0.45rem, 0.8vw, 0.8rem);
            font-size: clamp(0.7rem, 0.9vw, 0.95rem);
            white-space: nowrap;
        }

        .all-navbar #navbarDropdown {
            max-width: clamp(120px, 15vw, 190px);
            font-size: clamp(0.7rem, 0.9vw, 1rem);
            gap: clamp(0.2rem, 0.4vw, 0.4rem) !important;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .dropdown-icon-lg {
            font-size: clamp(16px, 1.5vw, 20px);
        }

        .navbar-avatar {
            width: clamp(28px, 2.8vw, 36px);
            height: clamp(28px, 2.8vw, 36px);
        }

    </style>

    @if ($sidebar !== '')
        <style>
            /* with sidebar layout */
            .events-layout {
                display: flex;
                flex-wrap: nowrap;
                background-color: #F7F7F5;
                align-items: flex-start;
            }

            /* left sidebar */
            .event-sidebar-col {
                position: sticky;
                top: 62px;
                height: calc(100vh - 62px);
                overflow: visible;
                background-color: #fff;
                z-index: 100;
            }

            .event-content-col {
                flex: 1;
                min-width: 0;
            }

            /* At phone widths, stack the sidebar above the content (side-by-side leaves the content with zero width) */
            @media (max-width: 767.98px) {
                .events-layout {
                    flex-wrap: wrap;
                }

                .events-layout > .event-sidebar-col,
                .events-layout > .event-content-col {
                    flex: 0 0 100%;
                    width: 100%;
                    max-width: 100%;
                }

                .events-layout > .event-sidebar-col {
                    position: static;
                    height: auto;
                    overflow: visible;
                    margin-bottom: 0 !important;
                    border-bottom: 1px solid #e9ecef;
                }

                .event-sidebar-col .event-sidebar,
                .event-sidebar-col .community-sidebar {
                    min-height: 0;
                }

                /* The event sidebar is tall because of the calendar, so place it below the content */
                .events-layout > .event-sidebar-col--events {
                    order: 2;
                    border-top: 1px solid #e9ecef;
                    border-bottom: 0;
                }

                /* Arrange community sidebar links horizontally to save space */
                .event-sidebar-col .community-sidebar .sidebar-menu {
                    flex-direction: row;
                    flex-wrap: wrap;
                    gap: 6px;
                }
            }
        </style>
    @endif

    <style>
        /* Keep the compact navigation inside a consistent header on narrow screens. */
        .navbar {
            height: 64px;
            min-height: 64px;
        }

        .navbar > .container-fluid {
            height: 100%;
            flex-wrap: nowrap;
        }

        .all-navbar .dropdown-menu {
            top: 100% !important;
            bottom: auto !important;
            transform: translateY(0.25rem) !important;
            box-sizing: border-box;
        }

        .all-navbar .category-position {
            margin-top: 0 !important;
            align-self: center;
        }

        .all-navbar .category-nav {
            align-items: center;
        }

        @media (max-width: 1199.98px) {
            .navbar {
                height: 72px;
                min-height: 72px;
            }

            .navbar-brand {
                max-width: 38vw;
            }

            .navbar-brand .h5 {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .all-navbar {
                max-height: 100%;
                overflow: visible;
            }

            .all-navbar > .navbar-nav {
                flex-wrap: nowrap !important;
                min-width: 0;
            }

            .all-navbar .dropdown-menu {
                right: 0 !important;
                left: auto !important;
                max-width: calc(100vw - 1rem) !important;
                max-height: calc(100vh - 7rem) !important;
                overflow-x: hidden;
                overflow-y: auto;
            }

            .all-navbar .message-dropdown-menu,
            .all-navbar .js-community-notification-list {
                width: min(360px, calc(100vw - 1rem)) !important;
                min-width: 0 !important;
            }

            .all-navbar .navbar-icon-group {
                position: static !important;
            }

            .all-navbar .message-dropdown-menu,
            .all-navbar [aria-labelledby="notificationDropdown"],
            .all-navbar .js-community-notification-list {
                right: 0.5rem !important;
                left: auto !important;
                width: min(360px, calc(100vw - 1rem)) !important;
                max-width: calc(100vw - 1rem) !important;
                max-height: calc(100vh - 7rem) !important;
                overflow-x: hidden;
                overflow-y: auto;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu {
                position: absolute !important;
                right: 0.5rem !important;
                left: auto !important;
                width: min(320px, calc(100vw - 1rem)) !important;
                min-width: 0 !important;
                max-width: calc(100vw - 1rem) !important;
                max-height: calc(100vh - 7rem) !important;
                overflow-x: hidden;
                overflow-y: auto;
            }

            .all-navbar .navbar-nav > .category-nav:first-child {
                position: static !important;
            }

            .all-navbar .dropdown-menu .dropdown-item,
            .all-navbar .dropdown-menu .dropdown-item-text {
                white-space: normal;
                overflow-wrap: anywhere;
            }
        }

        @media (max-width: 575.98px) {
            .navbar {
                height: 68px;
                min-height: 68px;
            }

            .navbar-brand {
                max-width: 34vw;
            }

            .navbar-brand img {
                height: 32px !important;
            }

            .navbar-brand .h5 {
                font-size: 0.75rem;
            }

            .all-navbar .nav-link,
            .all-navbar .btn-create {
                padding: 6px 4px;
                font-size: 0.8rem !important;
            }

            .all-navbar .navbar-icon-group .nav-link {
                width: 34px;
                height: 34px;
            }
        }

        /* Split the brand and navigation into two rows before either can be clipped. */
        @media (max-width: 899.98px) {
            .navbar {
                height: auto;
                min-height: 112px;
            }

            .navbar > .container-fluid {
                align-content: center;
                flex-wrap: wrap;
                height: auto;
                min-height: 112px;
            }

            .navbar-brand {
                flex: 0 0 auto;
                height: 48px;
            }

            .navbar > .container-fluid > .my-auto {
                width: 100% !important;
                flex: 0 0 100%;
                height: auto;
            }

            .all-navbar {
                width: 100%;
                overflow: visible;
            }

            .all-navbar > .navbar-nav {
                justify-content: flex-start;
                flex-wrap: wrap !important;
                width: 100%;
                min-width: 0;
            }
        }
    </style>
    <style>
        /* Slightly smaller header text so Render's larger default text fits. */
        .all-navbar .header-list,
        .all-navbar .header-list-ja,
        .all-navbar .header-list > a,
        .all-navbar .category-nav .h6 {
            font-size: clamp(0.8rem, 1vw, 1rem) !important;
        }

        .all-navbar .header-list.header-list-compact {
            font-size: clamp(0.76rem, 0.9vw, 0.9rem) !important;
        }

        .all-navbar #languageDropdown,
        .all-navbar #navbarDropdown,
        .all-navbar > .navbar-nav > .btn-primary {
            font-size: clamp(0.65rem, 0.8vw, 0.9rem);
        }

        .navbar-brand .h5 {
            font-size: clamp(0.7rem, 1vw, 1.1rem);
        }

        /* Keep every header element in one horizontal row at all widths. */
        .navbar,
        .navbar > .container-fluid {
            height: 64px !important;
            min-height: 64px !important;
            flex-wrap: nowrap !important;
        }

        .navbar > .container-fluid > .my-auto {
            width: auto !important;
            flex: 1 1 auto !important;
            min-width: 0;
            height: auto;
        }

        .all-navbar,
        .all-navbar .navbar-nav,
        .all-navbar .navbar-icon-group {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center;
            width: auto !important;
            overflow: visible;
        }

        .all-navbar .navbar-nav > .category-nav,
        .all-navbar .navbar-nav > .navbar-icon-group,
        .all-navbar .navbar-nav > .nav-item {
            width: auto !important;
            flex: 0 0 auto;
            margin: 0 !important;
        }

        .all-navbar .navbar-nav > .view-all-nav-item {
            display: flex !important;
        }

        .all-navbar .navbar-nav .category-menu-view-all {
            display: none !important;
        }

        .all-navbar .nav-link,
        .all-navbar .btn-create {
            width: auto !important;
            justify-content: center;
            padding: 6px 4px !important;
        }

        @media (max-width: 1199.98px) {
            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu {
                display: none;
                position: absolute !important;
                top: 100%;
                right: 0.5rem !important;
                left: auto !important;
                max-width: calc(100vw - 1rem) !important;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu.show {
                display: block !important;
                flex-direction: column !important;
                position: fixed !important;
                top: 4.25rem !important;
                left: 0.5rem !important;
                right: 0.5rem !important;
                max-width: none !important;
                width: auto !important;
                max-height: calc(100vh - 5rem);
                overflow-y: auto;
                z-index: 1101 !important;
            }

            .all-navbar .navbar-nav > .category-nav:first-child > .category-menu .dropdown-item {
                display: block;
                white-space: normal;
            }
        }

        .all-navbar .navbar-nav > .category-nav:first-child {
            position: static !important;
        }

        .all-navbar .language-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            left: auto;
        }

        .all-navbar .language-dropdown-menu button,
        .all-navbar .language-dropdown-menu li,
        .all-navbar .language-dropdown-menu form {
            display: block;
            width: auto;
        }

        .navbar-brand .h5 {
            overflow: visible;
            text-overflow: clip;
            white-space: nowrap;
        }

        @media (max-width: 1199.98px) {
            .navbar,
            .navbar > .container-fluid {
                height: auto !important;
                min-height: 72px !important;
            }

            .navbar > .container-fluid {
                flex-wrap: wrap !important;
            }

            .all-navbar {
                width: 100% !important;
                min-width: 0;
            }

            .all-navbar > .navbar-nav {
                width: 100% !important;
                min-width: 0;
                margin-left: 0 !important;
                flex-wrap: wrap !important;
                justify-content: flex-start;
                gap: 4px;
            }

            .all-navbar > .navbar-nav > .navbar-create-button,
            .all-navbar > .navbar-nav > .navbar-account-item {
                flex: 0 0 auto !important;
            }

            .all-navbar .navbar-icon-group + .navbar-icon-group {
                margin-left: 0;
            }

            .all-navbar .navbar-icon-group .nav-link,
            .all-navbar #navbarDropdown .navbar-avatar,
            .all-navbar #navbarDropdown [data-profile-avatar-initial] {
                flex: 0 0 auto;
            }
        }

        @media (max-width: 899.98px) {
            .navbar,
            .navbar > .container-fluid {
                min-height: 112px !important;
            }

            .navbar > .container-fluid > .my-auto {
                width: 100% !important;
                flex: 0 0 100% !important;
            }
        }

        @media (max-width: 767.98px) {
            .all-navbar #navbarDropdown {
                max-width: none;
                overflow: visible;
            }

            .all-navbar #navbarDropdown .navbar-account-label {
                display: none;
            }
        }
    </style>
</head>

<body class="{{ request()->routeIs('profile.show') ? 'profile-overview-page' : '' }}">
    
            <div id="app">
        <nav class="navbar navbar-expand-xl navbar-light bg-white text-dark">
            <div class="container-fluid px-2">
                <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
                    <img src="{{ asset('images/onlylogo.jpg') }}" alt="Sana All Community" style="height: 40px;">
                    <div class="h5 mb-0 lh-sm">
                        <strong class="fw-bold">Sana ALL</strong><br>
                        <small class="text-muted">Community</small><span class="visually-hidden">EVENTS</span>
                    </div>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                    aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="my-auto flex-grow-1">
                    <div class="navbar-collapse all-navbar" id="navbarSupportedContent">
                        <!-- Right Side Of Navbar -->
                        <ul class="navbar-nav ms-auto my-auto">

                            <!-- CATEGORIES -->
                            <li class="nav-item category-nav dropdown category-position">
                                <button class="nav-link dropdown-toggle d-xl-none text-dark"
                                    type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                    aria-controls="categoryDropdownMenu">
                                    {{ __('Categories') }}
                                </button>
                                <ul id="categoryDropdownMenu"
                                    class="category-menu list-unstyled align-items-center mb-0 dropdown-menu">
                                    @isset($categories)
                                        @foreach ($categories as $value => $label)
                                            @php
                                                $isHelpCategory = strcasecmp((string) $label, 'Help') === 0
                                                    || strcasecmp((string) $label, (string) \App\Models\Category::localizeName('Help')) === 0
                                                    || strcasecmp((string) $value, 'Help') === 0;
                                            @endphp
                                            <li class="me-3 h5 fw-bold header-list {{ app()->getLocale() === 'ceb' ? 'header-list-compact' : '' }}">
                                                <a class="dropdown-item nav-link text-dark {{ (string) request('category') === (string) $value ? 'active' : '' }}"
                                                    href="{{ $isHelpCategory ? route('helps.index') : route('events.index', ['category' => $value]) }}">
                                                    {{ $label }}
                                                </a>
                                            </li>
                                        @endforeach
                                        <li class="category-menu-view-all d-xl-none">
                                            <a class="dropdown-item nav-link text-dark {{ request()->routeIs('browse.index') && request('section') === 'events' ? 'header-list-active' : '' }}"
                                                href="{{ route('browse.index', ['section' => 'events']) }}">
                                                {{ __('View All') }}
                                            </a>
                                        </li>
                                    @endisset
                                </ul>
                            </li>
                            <li class="nav-item category-nav">
                                {{-- Remove text-dark and use orange while on a community page --}}
                                <a class="nav-link dropdown-item {{ $inCommunity ? 'community-nav-active' : 'text-dark' }}" href="{{ route('community.index', ['type' => 'community']) }}"><span class="h6 fw-bold {{ $inCommunity ? '' : 'text-dark' }}">{{ __('Community') }}</span></a>
                            </li>
                            <li class="nav-item category-nav view-all-nav-item">
                                <a class="nav-link text-dark dropdown-item {{ request()->routeIs('browse.index') && request('section', 'all') === 'all' ? 'header-list-active' : '' }}" href="{{ route('browse.index') }}"><span class="h6 fw-bold text-dark">{{ __('View All') }}</span></a>
                            </li>
                                 <li class="nav-item dropdown my-auto ms-1 category-nav">
                                    <button id="languageDropdown" class="nav-link dropdown-toggle text-dark fs-6 language-dropdown-toggle" type="button"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-language me-1 text-dark" aria-hidden="true"></i>
                                        {{ config('app.supported_locales')[app()->getLocale()] ?? config('app.supported_locales.en') }}
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end language-dropdown-menu" aria-labelledby="languageDropdown">
                                        @foreach (config('app.supported_locales') as $code => $label)
                                            <li><form method="POST" action="{{ route('language.update') }}">@csrf<input type="hidden" name="locale" value="{{ $code }}"><button type="submit" class="dropdown-item">{{ $label }}</button></form></li>
                                        @endforeach
                                    </ul>
                                </li>
                                   
                                    <ul class="navbar-icon-group">
                                        {{-- show messages --}}
                                        <li class="nav-item dropdown d-flex align-items-center category-nav">
                                            @guest
                                            <li class="nav-item">
                                                <a class="nav-link btn text-dark" href="{{ route('login') }}"><i class="fa-regular fa-envelope dropdown-icon-lg"></i></a>
                                            </li>
                                            @else
                                        <button id="messageDropdown" class="nav-link dropdown-toggle text-dark no-arrow position-relative" type="button"
                                                data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="fa-regular fa-envelope dropdown-icon-lg"></i>
                                            <span id="unread-messages-badge" class="badge rounded-pill bg-danger position-absolute bottom-0 end-0"
                                                    @if ($unreadMessagesCount < 1) hidden @endif>{{ $unreadMessagesCount }}</span>
                                            </button>
                                            {{-- show latest messages --}}
                                            <ul class="dropdown-menu message-dropdown-menu border-primary bg-primary rounded" aria-labelledby="messageDropdown"
                                                style="max-height: 24rem; overflow-y: auto;">
                                                <li class="bg-primary text-center mb-1"><span class="h5 text-white">{{ __('Messages') }}</span></li>
                                                @forelse ($chats as $chat)
                                                    <li class="dropdown-content bg-white">
                                                        <button type="button"
                                                            class="dropdown-item border-bottom text-start js-open-message-chat {{ $chat['has_unread'] ? 'dropdown-item--unread fw-semibold' : '' }}"
                                                            data-message-chat-url="{{ route('messages.conversation', $chat['participant']->id) }}"
                                                            data-message-chat-send-url="{{ route('messages.send', $chat['participant']->id) }}"
                                                            data-message-chat-name="{{ $chat['participant']->username ?: __('Unknown user') }}">
                                                            <div class="d-flex w-100 flex-nowrap align-items-baseline gap-2">
                                                                <span class="admin-avatar flex-shrink-0">
                                                                    @if ($chat['participant']->profile?->avatar)
                                                                         @php
                                                                            $avatarPath = $chat['participant']->profile->avatar;
                                                                            $avatarUrl = str_starts_with($avatarPath, 'https://') || str_starts_with($avatarPath, 'http://')
                                                                                ? $avatarPath : asset('storage/'.$avatarPath);
                                                                        @endphp
                                                                        <img src="{{ $avatarUrl }}" alt="{{ $chat['participant']->username }}" class="rounded-circle navbar-avatar" width="10" height="10">
                                                                    @else
                                                                        {{ strtoupper(substr($chat['participant']->username ?: '?', 0, 1)) }}
                                                                    @endif
                                                                </span>
                                                                <strong class="flex-grow-1 text-truncate" style="min-width: 0;">
                                                                    {{ $chat['participant']->username ?: __('Unknown user') }}
                                                                </strong>
                                                                <x-presence-status :online="in_array((int) $chat['participant']->id, $onlineUserIds, true)" class="flex-shrink-0" />
                                                                @if ($chat['last_message']->created_at)
                                                                    <time class="small text-muted text-nowrap flex-shrink-0" datetime="{{ $chat['last_message']->created_at->toIso8601String() }}">
                                                                        {{ \App\Support\LocalizedValue::dateTime($chat['last_message']->created_at) }}
                                                                    </time>
                                                                @else
                                                                    <span class="small text-muted text-nowrap flex-shrink-0">{{ __('Time unavailable') }}</span>
                                                                @endif
                                                            </div>
                                                            <div class="text-break">{{ $chat['last_message']->message }}</div>
                                                        </button>
                                                    </li>
                                                @empty
                                                    <li class="bg-white"><span class="dropdown-item-text text-muted py-3 text-center">{{ __('No messages') }}</span></li>
                                                @endforelse
                                                @foreach ($eventCommentNotifications as $eventCommentNotification)
                                                    <li class="dropdown-content bg-white">
                                                        <a href="{{ route('notifications.show', $eventCommentNotification) }}"
                                                            class="dropdown-item text-wrap border-bottom text-start {{ $eventCommentNotification->read_at ? '' : 'dropdown-item--unread fw-semibold' }}">
                                                            <span class="d-block">{{ $eventCommentNotification->title }}</span>
                                                            <span class="d-block small text-secondary">{{ \Illuminate\Support\Str::limit($eventCommentNotification->message, 100) }}</span>
                                                            @if ($eventCommentNotification->created_at)
                                                                <time class="d-block small text-muted" datetime="{{ $eventCommentNotification->created_at->toIso8601String() }}">
                                                                    {{ \App\Support\LocalizedValue::dateTime($eventCommentNotification->created_at) }}
                                                                </time>
                                                            @endif
                                                        </a>
                                                    </li>
                                                @endforeach
                                                @foreach ($adminContactNotifications as $adminContactNotification)
                                                    <li class="dropdown-content bg-white">
                                                        <a href="{{ route('notifications.show', $adminContactNotification) }}"
                                                            class="dropdown-item text-wrap border-bottom text-start {{ $adminContactNotification->read_at ? '' : 'dropdown-item--unread fw-semibold' }}">
                                                            <span class="d-block">{{ $adminContactNotification->title }}</span>
                                                            <span class="d-block small text-secondary">{{ \Illuminate\Support\Str::limit($adminContactNotification->message, 100) }}</span>
                                                            @if ($adminContactNotification->created_at)
                                                                <time class="d-block small text-muted" datetime="{{ $adminContactNotification->created_at->toIso8601String() }}">
                                                                    {{ \App\Support\LocalizedValue::dateTime($adminContactNotification->created_at) }}
                                                                </time>
                                                            @endif
                                                        </a>
                                                    </li>
                                                @endforeach
                                                {{-- go to the all show messages --}}
                                                <li><a href="{{ route('messages.index') }}" class="dropdown-item text-primary bg-white">{{ __('Show All') }}</a></li>
                                                    <li><button type="button" class="dropdown-item text-primary bg-white" data-bs-toggle="modal"
                                                        data-bs-target="#create-message-modal">{{ __('Create Message') }}</button></li>
                                            </ul>
                                            @endif
                                        </li>
                                    </ul>
                                    {{-- show the latest notifications --}}
                                    <ul class="navbar-icon-group">
                                        <li class="nav-item dropdown d-flex align-items-center category-nav">
                                            @guest
                                            <li class="nav-item">
                                                <a class="nav-link btn text-dark" href="{{ route('login') }}"><i class="fa-regular fa-bell dropdown-icon-lg" aria-hidden="true"></i></a>
                                            </li>
                                            @else
                                            <button id="notificationDropdown" class="nav-link dropdown-toggle text-dark no-arrow position-relative" type="button"
                                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Notifications') }}">
                                                <i class="fa-regular fa-bell dropdown-icon-lg" aria-hidden="true"></i>
                                                @if ($unreadNotificationCount > 0)
                                                    <span class="badge rounded-pill bg-danger position-absolute bottom-0 end-0">{{ $unreadNotificationCount }}</span>
                                                @endif
                                            </button>
                                            <ul class="dropdown-menu border-primary rounded bg-success" aria-labelledby="notificationDropdown"
                                                style="max-height: 24rem; min-width: 18rem; overflow-y: auto;">
                                                <li class="text-center bg-success mb-1"><span class="h5 text-white">{{ __('Notifications') }}</span></li>
                                                @forelse ($notifications as $notification)
                                                    <li class="dropdown-content bg-white">
                                                        <a href="{{ $notification->type === 'community_message' && $notification->related_id
                                                            ? route('community.show', $notification->related_id) . '#chat'
                                                            : route('notifications.show', $notification) }}"
                                                            class="dropdown-item text-wrap border-bottom text-start {{ $notification->read_at ? '' : 'dropdown-item--unread fw-semibold' }}">
                                                                @if ($notification->type === 'community_message')
                                                                    <span class="d-block">{{ $notification->related?->name ?? __('Community') }}</span>
                                                                @else
                                                                    <span class="d-block">{{ $notification->localized_title ?: $notification->type_label }}</span>
                                                                    @if ($notification->sender_name)
                                                                        <span class="d-block small text-muted">{{ __('From') }}: {{ $notification->sender_name }}</span>
                                                                    @endif
                                                                    @if ($notification->localized_message)
                                                                        <span class="d-block small text-secondary">{{ \Illuminate\Support\Str::limit($notification->localized_message, 100) }}</span>
                                                                    @endif
                                                                @endif
                                                                @if ($notification->created_at)
                                                                    <time class="d-block small text-muted" datetime="{{ $notification->created_at->toIso8601String() }}">
                                                                        {{ \App\Support\LocalizedValue::dateTime($notification->created_at) }}
                                                                    </time>
                                                                @endif
                                                        </a>
                                                    </li>
                                                @empty
                                                    {{-- Use the same white background as other notifications so gray text remains readable --}}
                                                    <li class="bg-white"><span class="dropdown-item-text d-block text-center text-secondary py-3">{{ __('No notifications') }}</span></li>
                                                @endforelse
                                                <li class="bg-white"><a href="{{ route('notifications.index') }}" class="dropdown-item text-primary">{{ __('Show All') }}</a></li>
                                            </ul>
                                            @endguest
                                        </li>
                                    </ul>
                                  
                                     <ul class="navbar-icon-group">
                                        @guest
                                            <li class="nav-item">
                                                <a class="nav-link btn text-dark" href="{{ route('notifications.index', ['type' => 'community']) }}"><i class="fa-solid fa-people-group dropdown-icon-lg" aria-hidden="true"></i></a>
                                            </li>
                                        @else
                                            <li class="nav-item dropdown d-flex align-items-center category-nav">
                                                <button class="nav-link text-dark link-secondary text-decoration-none position-relative dropdown-toggle no-arrow" type="button"
                                                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Community') }}">
                                                    <i class="fa-solid fa-people-group dropdown-icon-lg" aria-hidden="true"></i>
                                                    @if ($communityNotificationCount > 0)
                                                        <span class="badge rounded-pill bg-danger position-absolute bottom-0 end-0 js-community-notification-badge">{{ $communityNotificationCount }}</span>
                                                    @endif
                                                </button>
                                                
                                                <ul class="dropdown-menu dropdown-menu-end border-primary rounded js-community-notification-list"
                                                    style="max-height: 24rem; min-width: 18rem; overflow-y: auto; background-color: #F58634;">
                                                    <li class="text-center mb-1" style="background-color: #F58634;"><span class="h5 text-white">{{ __('Community') }}</span></li>
                                                    @forelse ($communityNotifications as $communityNotification)
                                                        {{-- Include the community ID so a chat notification can be cleared from the page when read in the Chat tab --}}
                                                        @php
                                                            $relatedEvent = $communityNotification->related instanceof \App\Models\Event
                                                                ? $communityNotification->related
                                                                : null;
                                                            $communityNotificationUrl = $communityNotification->type === 'community_message' && $communityNotification->related_id
                                                                ? route('community.show', $communityNotification->related_id).'#chat'
                                                                : route('notifications.show', $communityNotification);
                                                        @endphp
                                                        <li class="dropdown-content bg-white"
                                                            @if ($communityNotification->type === 'community_message') data-community-chat-notification="{{ $communityNotification->related_id }}" @endif>
                                                            <a href="{{ $communityNotificationUrl }}"
                                                                class="dropdown-item text-wrap border-bottom text-start {{ $communityNotification->read_at ? '' : 'dropdown-item--unread fw-semibold' }}">
                                                                @if (in_array($communityNotification->type, ['event_canceled', 'event_cancelled'], true))
                                                                    {{-- Event cancellation notification: community or event name, event name, and reason --}}
                                                                    <span class="d-block">{{ $communityNotification->related?->community?->name ?? __('Event') }}</span>
                                                                    <span class="d-block small text-danger">{{ __('Event cancelled') }}: {{ $communityNotification->related?->title }}</span>
                                                                    @if ($communityNotification->related?->cancel_reason)
                                                                        <span class="d-block small text-secondary">{{ __('Reason') }}: {{ \Illuminate\Support\Str::limit($communityNotification->related->cancel_reason, 80) }}</span>
                                                                    @endif
                                                                @elseif ($relatedEvent)
                                                                    <span class="d-block">{{ $relatedEvent->community?->name ?? __('Community') }}</span>
                                                                    <span class="d-block small fw-semibold">{{ $relatedEvent->title }}</span>
                                                                    <span class="d-block small text-secondary">{{ \Illuminate\Support\Str::limit($communityNotification->localized_message ?: $communityNotification->message ?: $communityNotification->localized_title ?: $communityNotification->title, 80) }}</span>
                                                                @else
                                                                    <span class="d-block">{{ $communityNotification->related?->name ?? __('Community') }}</span>
                                                                    {{-- Show the type and sender on one line to distinguish chat messages from join requests --}}
                                                                    @if ($communityNotification->type === 'community_message')
                                                                        <span class="d-block small text-primary">
                                                                            <i class="fa-regular fa-comment me-1" aria-hidden="true"></i>{{ $communityNotification->sender_name ? __('New message from :name', ['name' => $communityNotification->sender_name]) : __('New message') }}
                                                                        </span>
                                                                    @elseif ($communityNotification->type === 'community_join_request')
                                                                        <span class="d-block small text-success">
                                                                            <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>{{ $communityNotification->sender_name ? __('Join request from :name', ['name' => $communityNotification->sender_name]) : __('Join request') }}
                                                                        </span>
                                                                    @elseif ($communityNotification->type === 'community_invite')
                                                                        <span class="d-block small text-warning-emphasis">
                                                                            <i class="fa-solid fa-envelope-open-text me-1" aria-hidden="true"></i>{{ $communityNotification->sender_name ? __('Invitation from :name', ['name' => $communityNotification->sender_name]) : __('Invitation') }}
                                                                        </span>
                                                                    @elseif ($communityNotification->type === 'community_join_approved')
                                                                        <span class="d-block small text-success">
                                                                            <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>{{ __('Your join request was approved') }}
                                                                        </span>
                                                                    @elseif ($communityNotification->type === 'community_join_declined')
                                                                        <span class="d-block small text-secondary">
                                                                            <i class="fa-solid fa-circle-xmark me-1" aria-hidden="true"></i>{{ __('Your join request was declined') }}
                                                                        </span>
                                                                    @elseif ($communityNotification->type === 'community_moderator_added')
                                                                        <span class="d-block small text-primary">
                                                                            <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>{{ __('You are now a moderator') }}
                                                                        </span>
                                                                    @elseif ($communityNotification->type === 'community_ownership_transferred')
                                                                        <span class="d-block small text-warning-emphasis">
                                                                            <i class="fa-solid fa-crown me-1" aria-hidden="true"></i>{{ __('You are now the owner') }}
                                                                        </span>
                                                                    @else
                                                                        {{-- For other types, show the message body or, if absent, the title --}}
                                                                        <span class="d-block small text-secondary">{{ \Illuminate\Support\Str::limit($communityNotification->message ?: $communityNotification->title, 100) }}</span>
                                                                    @endif
                                                                @endif
                                                                @if ($communityNotification->created_at)
                                                                    <time class="d-block small text-muted" datetime="{{ $communityNotification->created_at->toIso8601String() }}">
                                                                        {{ \App\Support\LocalizedValue::dateTime($communityNotification->created_at) }}
                                                                    </time>
                                                                @endif
                                                            </a>
                                                        </li>
                                                    @empty
                                                        {{-- Use the same white background as other notifications so gray text remains readable --}}
                                                    <li class="bg-white"><span class="dropdown-item-text d-block text-center text-secondary py-3">{{ __('No new community notifications') }}</span></li>
                                                    @endforelse
                                                    <li class="bg-white"><a href="{{ route('notifications.index', ['type' => 'community']) }}" class="dropdown-item text-primary">{{ __('Show All') }}</a></li>
                                                </ul>
                                            </li>
                                        @endguest
                                    </ul>
                                      <ul class="navbar-icon-group">
                                        <li class="nav-item mt-2">
                                            <button type="button" class="nav-link btn text-dark link-secondary header-search-button"
                                                data-bs-toggle="modal" data-bs-target="#global-search-modal"
                                                aria-label="{{ __('Search') }}" title="{{ __('Search') }}">
                                                <i class="fa-solid fa-magnifying-glass dropdown-icon-lg" aria-hidden="true"></i>
                                            </button>
                                        </li>
                                    </ul>
                                <!-- Authentication Links -->
                                @guest
                                    @if (Route::has('login'))
                                        <li class="nav-item">
                                            <a class="nav-link mt-1" href="{{ route('login') }}">{{ __('Login') }}</a>
                                        </li>
                                    @endif

                                    @if (Route::has('register'))
                                        <li class="nav-item">
                                            <a class="nav-link mt-1" href="{{ route('register') }}">{{ __('Create Account') }}</a>
                                        </li>
                                    @endif
                                @else
                                    @php
                                        $greeting = now()->hour < 12
                                            ? __('Good morning')
                                            : (now()->hour < 18 ? __('Good afternoon') : __('Good evening'));
                                    @endphp
                                    <a href="#" class="btn btn-primary text-white d-inline-flex align-items-center justify-content-center mt-2 navbar-create-button" data-bs-toggle="modal" data-bs-target="#modal-post">
                                        <span class="fs-6 fw-normal">{{ __('Create') }}</span>
                                    </a>
                                    <li class="nav-item dropdown dropdown-sm category-nav mt-2 navbar-account-item">
                                        <a id="navbarDropdown" href="#"
                                            class="nav-link dropdown-toggle d-flex align-items-center gap-1 text-dark text-nowrap"
                                            role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                            aria-label="{{ __('Profile') }}">
                                            @if (Auth::user()->profile?->avatar)
                                                @php
                                                    $avatarPath = Auth::user()->profile->avatar;
                                                    $avatarUrl = str_starts_with($avatarPath, 'https://') || str_starts_with($avatarPath, 'http://')
                                                        ? $avatarPath : asset('storage/'.$avatarPath);
                                                @endphp
                                                <img src="{{ $avatarUrl }}" alt="{{ Auth::user()->username ?: __('Unknown user') }}"
                                                    class="rounded-circle navbar-avatar" width="30" height="30" data-profile-saved-avatar>
                                            @else
                                                <img src="{{ asset('images/onlylogo.jpg') }}" alt="{{ Auth::user()->username ?: __('Unknown user') }}"
                                                    class="rounded-circle navbar-avatar" width="30" height="30" data-profile-saved-avatar hidden>
                                            @endif
                                            <span data-profile-avatar-initial @if (Auth::user()->profile?->avatar) hidden @endif><i class="fa-solid fa-circle-user" aria-hidden="true"></i></span>
                                            <span class="fs-6 fw-bold navbar-account-label">{{ __($greeting) }}, <br>{{ Auth::user()->username }}</span>
                                        </a>
                                        <div class="dropdown-menu account-dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                            @if (Auth::user()->role === 'admin')
                                                <a href="{{ Route::has('admin.users') ? route('admin.users') : '#' }}"
                                                    class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                    <i class="fa-solid fa-user-gear" aria-hidden="true"></i> {{ __('Admin') }}
                                                </a>
                                            @endif
                                            <a href="{{ route('profile.show', Auth::user()->id) }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-solid fa-circle-user" aria-hidden="true"></i> {{ __('Profile') }}
                                            </a>
                                            <a href="{{ route('events.index', ['bookmark' => 1]) }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-solid fa-book-bookmark" aria-hidden="true"></i> {{ __('Bookmark') }}
                                            </a>
                                            <a href="{{ $hasMyEvents ? route('events.index', ['my_event' => 1]) : route('events.index') }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-solid fa-person-walking" aria-hidden="true"></i>
                                                {{ $hasMyEvents ? __('My Event') : __('Activity') }}
                                            </a>
                                            <a href="{{ $hasMyCommunities ? route('community.index', ['filter' => 'owned']) : route('community.index') }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                                                {{ $hasMyCommunities ? __('My Community') : __('Community') }}
                                            </a>
                                            <a href="{{ route('messages.index') }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-regular fa-message" aria-hidden="true"></i> {{ __('Message') }}
                                            </a>
                                            <a href="{{ route('people.index') }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-solid fa-user-plus" aria-hidden="true"></i> {{ __('Find or add people') }}
                                            </a>
                                            <hr class="dropdown-divider">
                                            <a href="{{ route('settings.edit') }}"
                                                class="dropdown-item d-flex align-items-center gap-2 text-nowrap">
                                                <i class="fa-solid fa-gear" aria-hidden="true"></i> {{ __('Settings') }}
                                            </a>
                                            <a href="{{ route('logout') }}" class="dropdown-item d-flex align-items-center gap-2 text-nowrap"
                                                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> {{ __('Logout') }}
                                            </a>
                                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                                        </div>
                                    </li>
                            @endguest
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        @if (!request()->routeIs('index'))
            <div class="site-watermark{{ $sidebar !== '' ? ' site-watermark--sidebar' : '' }}{{ request()->routeIs('events.index') ? ' site-watermark--events' : '' }}{{ request()->routeIs('browse.index') ? ' site-watermark--browse' : '' }}"
                aria-hidden="true"></div>
        @endif

        <main
            class="{{ (request()->routeIs('login', 'register') || request()->is('login', 'register')) ? 'auth-main' : '' }} {{ request()->routeIs('admin.categories.create', 'admin.categories.edit', 'admin.events.edit', 'admin.communities.edit', 'admin.communities.show', 'admin.messages.show') ? 'category-form-main' : '' }}">
            @if ($sidebar !== '')
                <div class="container-fluid px-0">
                    <div class="row g-0 events-layout">
                        <aside class="col-md-3 col-lg-2 mb-4 mb-md-0 event-sidebar-col event-sidebar-col--{{ $sidebar }}">
                            @include(match ($sidebar) {
                                'community' => 'community.partials.sidebar',
                                'events' => 'events.partials.sidebar',
                                'helps' => 'helps.partials.sidebar',
                                'profile' => 'profile.partials.sidebar',
                                default => 'events.partials.sidebar',
                            })
                        </aside>
                        <section class="col-md-9 col-lg-10 px-0 event-content-col">
                            @yield('content')
                        </section>
                    </div>
                </div>
            @else
                @yield('content')
            @endif
        </main>

        <div class="modal fade" id="global-search-modal" tabindex="-1"
            aria-labelledby="global-search-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="global-search-title">{{ __('Search') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form method="GET" action="{{ route('search') }}">
                        <div class="modal-body">
                            <label class="form-label" for="global-search-input">{{ __('Search events, communities, users, and categories') }}</label>
                            <input id="global-search-input" class="form-control" type="search" name="search"
                                value="{{ request('search') }}" placeholder="{{ __('Search') }}" required autofocus @include('partials.search-suggest-attributes', ['type' => 'all'])>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>{{ __('Search') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="action-confirmation-modal" tabindex="-1"
            aria-labelledby="action-confirmation-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="action-confirmation-title">{{ __('Confirm action') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body" id="action-confirmation-message"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-warning" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="button" class="btn btn-primary" id="action-confirmation-submit"
                            data-delete-label="{{ __('Delete') }}"
                            data-continue-label="{{ __('Continue') }}">{{ __('Continue') }}</button>
                    </div>
                </div>
            </div>
        </div>

        @auth
            <div class="modal fade" id="create-message-modal" tabindex="-1"
                aria-labelledby="create-message-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="create-message-title">{{ __('Create Message') }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body p-0">
                            @foreach ([['title' => 'Following', 'users' => $followedMessageRecipients], ['title' => 'Others', 'users' => $otherMessageRecipients]] as $recipientGroup)
                                <section class="border-bottom last:border-bottom-0">
                                    <h3 class="px-3 py-2 mb-0 bg-light text-uppercase small fw-bold text-secondary">{{ __($recipientGroup['title']) }}</h3>
                                    <div class="list-group list-group-flush">
                                        @forelse ($recipientGroup['users'] as $recipient)
                                            <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-3"
                                                data-bs-dismiss="modal"
                                                data-message-chat-url="{{ route('messages.conversation', $recipient->id) }}"
                                                data-message-chat-send-url="{{ route('messages.send', $recipient->id) }}"
                                                data-message-chat-name="{{ $recipient->username }}">
                                                <span class="message-chat-avatar">
                                                    @if ($recipient->profile?->avatar)
                                                         @php
                                                    $avatarPath = $recipient->profile->avatar;
                                                    $avatarUrl = str_starts_with($avatarPath, 'https://') || str_starts_with($avatarPath, 'http://')
                                                        ? $avatarPath : asset('storage/'.$avatarPath);
                                                        @endphp
                                                        <img src="{{ $avatarUrl }}" alt="{{ $recipient->username ?: __('Unknown user') }}" class="rounded-circle navbar-avatar" width="36" height="36">
                                                    @else
                                                        {{ strtoupper(substr($recipient->username ?: '?', 0, 1)) }}
                                                    @endif
                                                </span>
                                                <span class="text-start">
                                                    <strong class="d-block">{{ $recipient->username ?: __('Unknown user') }}</strong>
                                                    <x-presence-status :online="in_array((int) $recipient->id, $onlineUserIds, true)" />
                                                </span>
                                            </button>
                                        @empty
                                            <p class="text-muted text-center my-3">{{ __('No users in this group.') }}</p>
                                        @endforelse
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <aside id="message-chat-panel" class="message-chat-panel" role="dialog" aria-labelledby="message-chat-title"
                data-user-id="{{ auth()->id() }}"
                data-translate-label="{{ __('Translate') }}"
                data-translation-loading="{{ __('Searching...') }}"
                data-translation-error="{{ __('Translation is unavailable right now.') }}"
                data-call-started-label="{{ __('Call started') }}"
                data-call-ended-label="{{ __('Call ended') }}"
                data-call-failed-label="{{ __('Unable to connect the call.') }}"
                data-voice-call-label="{{ __('Voice call') }}"
                data-video-call-label="{{ __('Video call') }}"
                data-profile-label="{{ __('View profile') }}"
                data-download-label="{{ __('Download') }}"
                data-file-too-large-label="{{ __('The file must be 5 MB or smaller.') }}"
                data-message-or-file-required-label="{{ __('A message or file is required.') }}" hidden>
                <header class="message-chat-header">
                    <h2 id="message-chat-title">{{ __('Conversation') }}</h2>
                    <div class="message-call-buttons">
                        <button type="button" class="message-call-start" data-message-call-start="audio"
                            aria-label="{{ __('Start voice call') }}" title="{{ __('Start voice call') }}" disabled>
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="message-call-start" data-message-call-start="video"
                            aria-label="{{ __('Start video call') }}" title="{{ __('Start video call') }}" disabled>
                            <i class="fa-solid fa-video" aria-hidden="true"></i>
                        </button>
                    </div>
                    <button type="button" class="message-chat-fullscreen" data-message-chat-fullscreen
                        data-enter-label="{{ __('Expand conversation') }}"
                        data-exit-label="{{ __('Restore conversation size') }}"
                        aria-label="{{ __('Expand conversation') }}" title="{{ __('Expand conversation') }}"
                        aria-pressed="false">
                        <i class="fa-solid fa-expand" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="message-chat-close" data-close-message-chat aria-label="{{ __('Close conversation') }}">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </header>
                <nav class="message-chat-view-tabs" data-message-chat-view-tabs aria-label="{{ __('Chat and shared files') }}" hidden>
                    <button type="button" data-message-chat-view="chat" aria-pressed="true">{{ __('Chat') }}</button>
                    <button type="button" data-message-chat-view="files" aria-pressed="false">{{ __('Files') }}</button>
                </nav>
                <div id="message-call-permission-status" class="alert alert-warning m-2 py-2" role="alert" hidden></div>
                <div id="message-chat-status" class="message-chat-status" role="status" aria-live="polite"></div>
                <ol id="message-chat-list" class="message-chat-list" aria-live="polite"></ol>
                <section id="message-chat-files" class="message-chat-files" aria-label="{{ __('Files') }}" hidden>
                    <ul id="message-chat-files-list" class="message-chat-files-list"></ul>
                    <p class="message-chat-files-empty" data-message-chat-files-empty>{{ __('No shared files yet.') }}</p>
                </section>
                <form id="message-chat-form" class="message-chat-form">
                    <div class="message-chat-attachment-preview" data-message-attachment-preview hidden>
                        <span data-message-attachment-name></span>
                        <button type="button" data-message-attachment-remove aria-label="{{ __('Remove attachment') }}"
                            title="{{ __('Remove attachment') }}">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="message-chat-composer-row">
                    <textarea id="message-chat-input" class="form-control" rows="1" maxlength="5000"
                        placeholder="{{ __('Write a message') }}" aria-label="{{ __('Write a message') }}"></textarea>
                    <button type="button" class="btn btn-outline-secondary message-chat-attach"
                        data-message-attachment-trigger aria-label="{{ __('Attach a file') }}" title="{{ __('Attach a file') }}">
                        <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                    </button>
                    <input id="message-chat-attachment-input" type="file" hidden
                        accept="image/jpeg,image/png,image/gif,image/webp,application/pdf,text/plain,text/csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                    <button type="submit" class="btn btn-success" aria-label="{{ __('Send message') }}">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    </button>
                    </div>
                    <small class="message-chat-attachment-hint">{{ __('Share a file or photo. Maximum size: 5 MB.') }}</small>
                </form>
            </aside>
            <section id="message-call-overlay" class="message-call-overlay" role="dialog" aria-modal="true"
                aria-labelledby="message-call-title"
                data-incoming-url="{{ route('messages.calls.incoming') }}"
                data-start-url-template="{{ route('messages.calls.store', '__USER__') }}"
                data-failure-url-template="{{ route('messages.calls.failure', '__USER__') }}"
                data-message-conversation-url-template="{{ route('messages.conversation', '__USER__') }}"
                data-message-send-url-template="{{ route('messages.send', '__USER__') }}"
                data-answer-url-template="{{ route('messages.calls.answer', '__CALL__') }}"
                data-candidates-url-template="{{ route('messages.calls.candidates', '__CALL__') }}"
                data-poll-url-template="{{ route('messages.calls.poll', '__CALL__') }}"
                data-status-url-template="{{ route('messages.calls.update', '__CALL__') }}"
                data-label-voice-call="{{ __('Voice call') }}"
                data-label-video-call="{{ __('Video call') }}"
                data-label-incoming-call="{{ __('Incoming call') }}"
                data-label-calling="{{ __('Calling...') }}"
                data-label-connecting="{{ __('Connecting...') }}"
                data-label-connected="{{ __('Connected') }}"
                data-label-call-ended="{{ __('Call ended') }}"
                data-label-call-failed="{{ __('Unable to connect the call.') }}"
                data-label-permission-error="{{ __('Allow microphone or camera access to make a call.') }}"
                data-label-mute-microphone="{{ __('Mute microphone') }}"
                data-label-unmute-microphone="{{ __('Unmute microphone') }}"
                hidden>
                <div class="message-call-dialog">
                    <h2 id="message-call-title"></h2>
                    <p id="message-call-status" role="status" aria-live="polite"></p>
                    <div id="message-call-audio-state" class="message-call-audio-state" aria-hidden="true">
                        <i class="fa-solid fa-phone-volume"></i>
                    </div>
                    <div id="message-call-stage" class="message-call-stage" hidden>
                        <video id="message-call-remote-video" autoplay playsinline></video>
                        <video id="message-call-local-video" class="message-call-local-video" autoplay playsinline muted></video>
                    </div>
                    <audio id="message-call-remote-audio" class="message-call-audio" autoplay></audio>
                    <p class="message-call-privacy-note">{{ __('Peer-to-peer calls may not connect on some networks, and your IP address may be visible to the other participant.') }}</p>
                    <div class="message-call-actions">
                        <button type="button" class="btn btn-success" data-call-action="answer">
                            <i class="fa-solid fa-phone" aria-hidden="true"></i>
                            {{ __('Answer') }}
                        </button>
                        <button type="button" class="btn btn-outline-danger" data-call-action="decline">
                            <i class="fa-solid fa-phone-slash" aria-hidden="true"></i>
                            {{ __('Decline') }}
                        </button>
                        <button type="button" class="btn btn-outline-danger" data-call-action="cancel">
                            <i class="fa-solid fa-phone-slash" aria-hidden="true"></i>
                            {{ __('Cancel call') }}
                        </button>
                        <button type="button" class="btn btn-danger" data-call-action="hangup">
                            <i class="fa-solid fa-phone-slash" aria-hidden="true"></i>
                            {{ __('End call') }}
                        </button>
                        <button type="button" class="btn btn-outline-secondary" data-call-action="toggle-microphone"
                            aria-pressed="false" aria-label="{{ __('Mute microphone') }}" title="{{ __('Mute microphone') }}">
                            <i class="fa-solid fa-microphone" data-call-microphone-icon aria-hidden="true"></i>
                            <span data-call-microphone-label>{{ __('Mute microphone') }}</span>
                        </button>
                        <button type="button" class="btn btn-outline-success" data-call-sidebar-toggle
                            aria-controls="message-chat-panel" aria-expanded="false">
                            <i class="fa-regular fa-comments" aria-hidden="true"></i>
                            {{ __('Chat and shared files') }}
                        </button>
                    </div>
                </div>
            </section>
        @endauth
    </div>
    @auth
        <script>
            (() => {
                if (!('serviceWorker' in navigator)) {
                    return;
                }

                const alertsUrl = @json(route('notifications.alerts'));
                const seenKey = 'sana-alerts-seen';
                const firstRun = localStorage.getItem(seenKey) === null;
                const seen = new Set(JSON.parse(localStorage.getItem(seenKey) || '[]'));
                const canNotify = 'Notification' in window;
                const pushPublicKey = @json(config('webpush.public_key'));
                const pushPrivateKeyConfigured = @json((bool) config('webpush.private_key'));
                const pushSubscribeUrl = @json(route('push.subscribe'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const pushRetryKey = 'sana-push-csrf-retry';

                const urlBase64ToUint8Array = (base64) => {
                    const padded = base64 + '='.repeat((4 - (base64.length % 4)) % 4);
                    const raw = atob(padded.replace(/-/g, '+').replace(/_/g, '/'));
                    return Uint8Array.from(raw, (char) => char.charCodeAt(0));
                };

                // Stores this browser's push subscription so alerts arrive even when the page is closed.
                const ensurePushSubscription = async () => {
                    if (!pushPublicKey || !pushPrivateKeyConfigured || !('PushManager' in window) || !canNotify || Notification.permission !== 'granted') {
                        return;
                    }

                    const registeredServiceWorker = await serviceWorkerRegistration;
                    if (!registeredServiceWorker) {
                        return;
                    }

                    const registration = await navigator.serviceWorker.ready;
                    let subscription = await registration.pushManager.getSubscription();
                    if (!subscription) {
                        subscription = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(pushPublicKey),
                        });
                    }

                    const response = await fetch(pushSubscribeUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(subscription.toJSON()),
                    });

                    // 419 means this page's token is stale (session expired). Reload once to get a fresh token.
                    if (response.status === 419) {
                        if (!sessionStorage.getItem(pushRetryKey)) {
                            sessionStorage.setItem(pushRetryKey, '1');
                            window.location.reload();
                        }
                        return;
                    }

                    if (response.ok) {
                        sessionStorage.removeItem(pushRetryKey);
                    } else {
                        throw new Error('Unable to save the push subscription.');
                    }
                };

                const serviceWorkerRegistration = navigator.serviceWorker.register('/sw.js')
                    .catch((error) => {
                        console.error('Failed to register the notification service worker:', error);
                        return null;
                    });

                if (canNotify && Notification.permission === 'default') {
                    document.addEventListener('click', () => {
                        Notification.requestPermission()
                            .then(() => ensurePushSubscription())
                            .catch((error) => console.error('Failed to enable push notifications:', error));
                    }, { once: true });
                }

                const showToast = (item) => {
                    let stack = document.getElementById('sana-alert-stack');
                    if (!stack) {
                        stack = document.createElement('div');
                        stack.id = 'sana-alert-stack';
                        stack.style.cssText = 'position:fixed;top:72px;right:12px;z-index:1200;display:flex;flex-direction:column;gap:8px;max-width:min(320px,calc(100vw - 24px));';
                        document.body.appendChild(stack);
                    }

                    const toast = document.createElement('a');
                    toast.href = item.url;
                    toast.className = 'card shadow text-dark text-decoration-none p-2';

                    const title = document.createElement('strong');
                    title.className = 'd-block';
                    title.textContent = item.title;
                    toast.appendChild(title);

                    const body = document.createElement('small');
                    body.className = 'd-block text-secondary';
                    body.textContent = item.body;
                    toast.appendChild(body);

                    stack.appendChild(toast);
                    setTimeout(() => toast.remove(), 8000);
                };

                const notify = async (item) => {
                    if (canNotify && Notification.permission === 'granted') {
                        const registration = await navigator.serviceWorker.ready;
                        registration.showNotification(item.title, {
                            body: item.body,
                            icon: @json(asset('images/pwa-icon-192.png')),
                            tag: item.key,
                            data: { url: item.url },
                        });
                        return;
                    }

                    showToast(item);
                };

                // Closes tray notifications that are no longer unread, so the Android notification count stays accurate.
                const syncTrayNotifications = async (items, count) => {
                    if (!canNotify || Notification.permission !== 'granted' || count > items.length) {
                        return;
                    }

                    const registration = await navigator.serviceWorker.ready;
                    const unreadKeys = new Set(items.map((item) => item.key));
                    const trayItems = await registration.getNotifications();
                    trayItems.forEach((trayItem) => {
                        if (/^(notification|message)-/.test(trayItem.tag) && !unreadKeys.has(trayItem.tag)) {
                            trayItem.close();
                        }
                    });
                };

                let pollTimer = null;
                const schedulePoll = () => {
                    window.clearTimeout(pollTimer);
                    pollTimer = window.setTimeout(poll, 120000);
                };

                const poll = async () => {
                    if (document.visibilityState === 'hidden') {
                        schedulePoll();
                        return;
                    }

                    try {
                        const response = await fetch(alertsUrl, {
                            headers: { Accept: 'application/json' },
                            credentials: 'same-origin',
                        });

                        if (response.ok) {
                            const { items, count } = await response.json();
                            const fresh = items.filter((item) => !seen.has(item.key));

                            if (canNotify && Notification.permission === 'granted' && 'setAppBadge' in navigator) {
                                count > 0 ? navigator.setAppBadge(count) : navigator.clearAppBadge();
                            }

                            syncTrayNotifications(items, count).catch(() => {});

                            items.forEach((item) => seen.add(item.key));
                            localStorage.setItem(seenKey, JSON.stringify([...seen].slice(-200)));

                            if (!firstRun) {
                                fresh.forEach(notify);
                            }
                        }
                    } catch (error) {
                        // Network errors are retried on the next poll.
                    }

                    schedulePoll();
                };

                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState !== 'hidden') {
                        window.clearTimeout(pollTimer);
                        poll();
                    }
                });

                ensurePushSubscription().catch((error) => console.error('Failed to enable push notifications:', error));
                poll();
            })();
        </script>
    @endauth
</body>
<footer class="bg-body-tertiary border-top mt-auto py-2 position-relative">
  <a href="#top" class="btn btn-primary position-absolute top-0 start-50 translate-middle rounded-circle shadow d-flex align-items-center justify-content-center" style="width:36px;height:36px" aria-label="Back to top">
    <i class="fa-solid fa-angles-up text-white"></i>
  </a>
  <div class="container text-center pt-1">
    <ul class="list-inline small mb-1">
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" href="{{ route('index') }}">{{ __('Home') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-term" href="#">{{ __('Terms and Privacy') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-guide" href="#">{{ __('Community Guidelines') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-report" href="#">{{ __('Report & Content Removal Policy') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-event" href="#">{{ __('Event organizer term') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-job" href="#">{{ __('Job posting policy') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-adv" href="#">{{ __('Business Advertising Policy') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-ptop" href="#">{{ __('Peer-to-Peer Transaction Policy') }}</a></li>
    <li class="list-inline-item mx-2"><a class="link-secondary text-decoration-none" data-bs-toggle="modal" data-bs-target="#modal-contact" href="#">{{ __('Contact Us') }}</a></li>



    </ul>
    <span class="small text-body-secondary">&copy; 2026 Sana All Community</span>
    @include('layouts.modals.contact')
    @include('layouts.modals.guide')
    @include('layouts.modals.terms')
    @include('layouts.modals.post')
    @include('layouts.modals.report')
    @include('layouts.modals.event')
    @include('layouts.modals.job')
    @include('layouts.modals.adv')
    @include('layouts.modals.p2p')
    {{-- @include('layouts.modals.calendar') --}}
  </div>
</footer>
            {{-- @break
    @endswitch
     --}}
</html>
