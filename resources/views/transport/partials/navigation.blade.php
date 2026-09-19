<nav class="module-nav" aria-label="Transport workspace navigation">
    <div class="module-nav-intro">
        <span class="eyebrow">Transport workspace</span>
        <strong>Operations</strong>
    </div>
    <div class="module-nav-links">
        <a class="module-nav-link {{ request()->routeIs('transport.dashboard') ? 'is-active' : '' }}" href="{{ route('transport.dashboard') }}">Overview</a>
        <a class="module-nav-link {{ request()->routeIs('transport.applications.*') ? 'is-active' : '' }}" href="{{ route('transport.applications.index') }}">Applications</a>
        <a class="module-nav-link {{ request()->routeIs('transport.change-requests.*') ? 'is-active' : '' }}" href="{{ route('transport.change-requests.index') }}">Change requests</a>
        <a class="module-nav-link {{ request()->routeIs('transport.reports.*') ? 'is-active' : '' }}" href="{{ route('transport.reports.index') }}">Reports</a>
        @can('transport.route.view')
            <a class="module-nav-link {{ request()->routeIs('transport.master.*') ? 'is-active' : '' }}" href="{{ route('transport.master.cycles.index') }}">Configuration</a>
        @endcan
        @can('transport.payments.view')
            <a class="module-nav-link {{ request()->routeIs('student.transport.receipts.*') ? 'is-active' : '' }}" href="{{ route('student.transport.receipts.index') }}">Finance & receipts</a>
        @endcan
    </div>
</nav>
