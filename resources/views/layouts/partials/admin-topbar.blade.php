@php($user = Auth::user())

<header class="topbar">
    <button class="icon-button" id="sidebarToggle" type="button" aria-label="Show or hide the menu" aria-controls="sidebar">
        <i class="icon-menu"></i>
    </button>

    <div class="admin-search" role="search" data-admin-search="{{ route('admin.search') }}">
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" placeholder="Search" aria-label="Search the admin panel" title="Ctrl + K" autocomplete="off"
            role="combobox" aria-expanded="false" aria-controls="admin-search-results">
        <div class="admin-search__panel" id="admin-search-results" role="listbox" hidden></div>
    </div>

    <div class="topbar__group">
        @if ($user->utype === 'ADM')
            <x-notification-dropdown />
        @endif

        <div class="dropdown">
            <button class="profile-button" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <x-avatar :user="$user" />
                <span>
                    <strong>{{ strtok($user->name, ' ') }}</strong>
                    <span>{{ $user->utype === 'DIR' ? 'Director' : 'Admin' }}</span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end menu-dropdown">
                <li>
                    <a href="{{ route('admin.profile.index') }}" class="dropdown-item">
                        <i class="icon-user"></i> Account
                    </a>
                </li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item"><i class="icon-log-out"></i> Log out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
