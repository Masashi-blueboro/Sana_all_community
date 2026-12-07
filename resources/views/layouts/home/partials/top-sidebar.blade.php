<style>
    .communication-sidebar {
        position: fixed;
        top: 74px;
        left: 0;
        z-index: 100;
        width: 210px;
        height: calc(100vh - 70px);
        min-height: calc(100vh - 70px);
        box-sizing: border-box;
        border-right: 1px solid #d8e7e4;
        background: #fff;
        overflow: visible;
    }

    footer {
        position: relative;
        z-index: 101;
    }

    .communication-sidebar .contact-sidebar{
        padding: 24px 14px;
        border-right: 1px solid #d8e7e4;
        background: #fff;
    }

    .communication-sidebar-title .contact-sidebar-title{
        margin: 0 10px 16px;
        color: #647b79;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .communication-sidebar-nav  .contact-sidebar-nav{
        display: grid;
        gap: 4px;
    }

    .communication-sidebar-link   .contact-sidebar-link{
        display: flex;
        min-height: 40px;
        align-items: center;
        gap: 11px;
        padding: 0 11px;
        border-radius: 5px;
        color: #173d3d;
        font-size: 14px;
        text-decoration: none;
    }

    .communication-sidebar-link i {
        width: 17px;
        color: #668380;
        text-align: center;
    }

    .contact-sidebar-link i {
        width: 17px;
        color: #668380;
        text-align: center;
    }

    .communication-sidebar-link:hover {
        color: #126b6b;
        background: #d9f2ef;
    }

     .contact-sidebar-link:hover {
        color: #126b6b;
        background: #d9f2ef;
    }

    @media (max-width: 760px) {
        .communication-sidebar {
            position: static;
            width: auto;
            height: auto;
            min-height: 0;
            border-right: 0;
            overflow: visible;
        }

        .communication-sidebar .contact-sidebar{
            padding: 10px 12px;
            border-right: 0;
            border-bottom: 1px solid #d8e7e4;
        }

        .communication-sidebar-title .contact-sidebar-title{
            margin-bottom: 8px;
        }

        .communication-sidebar-nav .contact-sidebar-nav{
            display: flex;
            overflow-x: auto;
        }

        .communication-sidebar-link .contact-sidebar-link{
            flex: 0 0 auto;
        }
    }
</style>
@switch('__translation_driven_sidebar__')
        @case('ja')
            <aside class="communication-sidebar">
                <p class="communication-sidebar-title">ユーザーへのお知らせ</p>
                <nav class="communication-sidebar-nav" aria-label="Community navigation">
                    <a class="communication-sidebar-link {{ request()->routeIs('notifications.index') ? 'active' : '' }}"
                        href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif>
                        <i class="fa-solid fa-bell" aria-hidden="true"></i>
                        <span>お知らせ</span>
                    </a>
                    <a class="communication-sidebar-link {{ request()->routeIs('messages.index') ? 'active' : '' }}"
                        href="{{ route('messages.index') }}" @if (request()->routeIs('messages.index')) aria-current="page" @endif>
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <span>メッセージ</span>
                    </a>
                    <a class="communication-sidebar-link {{ request()->routeIs('people.*') ? 'active' : '' }}"
                        href="{{ route('people.index') }}" @if (request()->routeIs('people.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        <span>{{ __('Find or add people') }}</span>
                    </a>
                    <a class="communication-sidebar-link {{ request()->routeIs('notifications.index') && request('type') === 'community' ? 'active' : '' }}"
                        href="{{ route('notifications.index', ['type' => 'community']) }}"
                        @if (request()->routeIs('notifications.index') && request('type') === 'community') aria-current="page" @endif>
                        <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                        <span>コミュニティ</span>
                    </a>
                    {{-- @if (Auth::user()->role === 'admin')
                        <a class="communication-sidebar-link {{ request()->routeIs('admin.contacts*') ? 'active' : '' }}"
                        href="{{ route('admin.contacts') }}" @if (request()->routeIs('admin.contacts*')) aria-current="page" @endif>
                        <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                        <span>Contact From User</span>
                    </a>
                    @endif --}}
                </nav>
            </aside>
        
        @break
    @default
        <aside class="communication-sidebar">
                <p class="communication-sidebar-title">{{ __('User Notification') }}</p>
            <nav class="communication-sidebar-nav" aria-label="Community navigation">
                <a class="communication-sidebar-link {{ request()->routeIs('notifications.index') ? 'active' : '' }}"
                    href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif>
                    <i class="fa-solid fa-bell" aria-hidden="true"></i>
                        <span>{{ __('Notifications') }}</span>
                </a>
                <a class="communication-sidebar-link {{ request()->routeIs('messages.index') ? 'active' : '' }}"
                    href="{{ route('messages.index') }}" @if (request()->routeIs('messages.index')) aria-current="page" @endif>
                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <span>{{ __('Messages') }}</span>
                </a>
                <a class="communication-sidebar-link {{ request()->routeIs('people.*') ? 'active' : '' }}"
                    href="{{ route('people.index') }}" @if (request()->routeIs('people.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    <span>{{ __('Find or add people') }}</span>
                </a>
                <a class="communication-sidebar-link {{ request()->routeIs('notifications.index') && request('type') === 'community' ? 'active' : '' }}"
                    href="{{ route('notifications.index', ['type' => 'community']) }}"
                    @if (request()->routeIs('notifications.index') && request('type') === 'community') aria-current="page" @endif>
                    <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                        <span>{{ __('Communities') }}</span>
                </a>
                {{-- @if (Auth::user()->role === 'admin')
                    <a class="communication-sidebar-link {{ request()->routeIs('admin.contacts*') ? 'active' : '' }}"
                    href="{{ route('admin.contacts') }}" @if (request()->routeIs('admin.contacts*')) aria-current="page" @endif>
                    <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                    <span>Contact From User</span>
                </a>
                @endif --}}
            </nav>
        </aside>
        @break
@endswitch
