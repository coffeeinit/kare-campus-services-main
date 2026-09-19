<nav class="module-nav" aria-label="Hall booking workspace navigation">
    <div class="module-nav-intro">
        <span class="eyebrow">Hall booking workspace</span>
        <strong>Operations</strong>
    </div>
    <div class="module-nav-links">
        <a class="module-nav-link {{ request()->routeIs('halls.index') ? 'is-active' : '' }}" href="{{ route('halls.index') }}">Overview</a>
        <a class="module-nav-link {{ request()->routeIs('halls.halls.*') ? 'is-active' : '' }}" href="{{ route('halls.halls.index') }}">Halls</a>
        <a class="module-nav-link {{ request()->routeIs('halls.rooms.*') ? 'is-active' : '' }}" href="{{ route('halls.rooms.index') }}">Rooms</a>
        <a class="module-nav-link {{ request()->routeIs('halls.bookings.*') ? 'is-active' : '' }}" href="{{ route('halls.bookings.index') }}">Bookings</a>
        <a class="module-nav-link {{ request()->routeIs('halls.calendar.*') ? 'is-active' : '' }}" href="{{ route('halls.calendar.index') }}">Calendar</a>
        <a class="module-nav-link {{ request()->routeIs('halls.approvals.*') ? 'is-active' : '' }}" href="{{ route('halls.approvals.index') }}">Approvals</a>
        <a class="module-nav-link {{ request()->routeIs('halls.reports.*') ? 'is-active' : '' }}" href="{{ route('halls.reports.index') }}">Reports</a>
        @can('halls.manage')
            <a class="module-nav-link {{ request()->routeIs('halls.admin.*') ? 'is-active' : '' }}" href="{{ route('halls.admin.dashboard') }}">Administration</a>
        @endcan
    </div>
</nav>
