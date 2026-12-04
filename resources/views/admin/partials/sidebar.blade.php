<style>
    /* Mobile layout: sidebar sits under the header in wrapped rows; sort bars fit the screen. */
    @media (max-width: 760px) {
        .admin-sidebar {
            position: static !important;
            width: auto !important;
            height: auto !important;
            overflow: visible !important;
            padding: 10px 12px !important;
            border-inline-end: 0 !important;
            border-block-end: 1px solid #d8e7e4 !important;
        }
        .admin-nav {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 6px !important;
            overflow: visible !important;
        }
        .admin-nav-link {
            flex: 0 0 auto;
            width: auto;
            min-height: 34px;
            padding: 0 10px;
        }
        .admin-sort {
            flex-wrap: wrap;
            min-width: 0;
        }
        .admin-sort select {
            flex: 1 1 150px;
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
        }
    }
</style>
<aside class="admin-sidebar">
    <p class="admin-sidebar-title">{{ __('Administration') }}</p>
    <nav class="admin-nav" aria-label="{{ __('Admin sections') }}">
        <a class="admin-nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}"
            href="{{ route('admin.users') }}" @if (request()->routeIs('admin.users')) aria-current="page" @endif>
            <i class="fa-solid fa-users"></i><span>{{ __('Users') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"
            href="{{ route('admin.categories.index') }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
            <i class="fa-solid fa-tags"></i><span>{{ __('Categories') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.languages.*') ? 'active' : '' }}"
            href="{{ route('admin.languages.index') }}" @if (request()->routeIs('admin.languages.*')) aria-current="page" @endif>
            <i class="fa-solid fa-language"></i><span>{{ __('Languages') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.events') ? 'active' : '' }}"
            href="{{ route('admin.events') }}" @if (request()->routeIs('admin.events')) aria-current="page" @endif>
            <i class="fa-solid fa-calendar-days"></i><span>{{ __('Events') }}</span>
        </a>
        {{-- <a class="admin-nav-link {{ request()->routeIs('admin.jobs*') ? 'active' : '' }}"
            href="{{ route('admin.jobs') }}" @if (request()->routeIs('admin.jobs*')) aria-current="page" @endif>
            <i class="fa-solid fa-gears"></i><span>{{ __('Queue Jobs') }}</span>
        </a> --}}
        <a class="admin-nav-link {{ request()->routeIs('admin.communities') ? 'active' : '' }}"
            href="{{ route('admin.communities') }}" @if (request()->routeIs('admin.communities')) aria-current="page" @endif>
            <i class="fa-solid fa-users-rectangle"></i><span>{{ __('Communities') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.notifications') ? 'active' : '' }}"
            href="{{ route('admin.notifications') }}" @if (request()->routeIs('admin.notifications')) aria-current="page" @endif>
            <i class="fa-solid fa-bell"></i><span>{{ __('Notifications') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.messages') ? 'active' : '' }}"
            href="{{ route('admin.messages') }}" @if (request()->routeIs('admin.messages')) aria-current="page" @endif>
            <i class="fa-solid fa-envelope"></i><span>{{ __('Messages') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.comments') ? 'active' : '' }}"
            href="{{ route('admin.comments') }}" @if (request()->routeIs('admin.comments')) aria-current="page" @endif>
            <i class="fa-solid fa-comments"></i><span>{{ __('Comments') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.reviews') ? 'active' : '' }}"
            href="{{ route('admin.reviews') }}" @if (request()->routeIs('admin.reviews')) aria-current="page" @endif>
            <i class="fa-solid fa-star"></i><span>{{ __('Reviews') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.contacts') || request()->routeIs('contacts.*') ? 'active' : '' }}"
            href="{{ route('admin.contacts') }}" @if (request()->routeIs('admin.contacts') || request()->routeIs('contacts.*')) aria-current="page" @endif>
            <i class="fa-solid fa-inbox"></i><span>{{ __('Contact Us') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.statistics') || request()->routeIs('statistics.*') ? 'active' : '' }}"
            href="{{ route('admin.statistics') }}" @if (request()->routeIs('admin.statistics') || request()->routeIs('statistics.*')) aria-current="page" @endif>
            <i class="fa-solid fa-chart-line"></i><span>{{ __('Statistics') }}</span>
        </a>
        <a class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"
            href="{{ route('admin.settings.edit') }}" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
            <i class="fa-solid fa-sliders"></i><span>{{ __('Site Settings') }}</span>
        </a>
    </nav>
</aside>