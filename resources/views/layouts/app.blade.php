<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'KARE Campus Services' }} · KARE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" aria-label="Primary navigation">
            <div class="brand-lockup">
                <div class="brand-mark">K</div>
                <div>
                    <div class="brand-name">KARE</div>
                    <div class="brand-subtitle">Campus services</div>
                </div>
            </div>

            <div class="sidebar-section-label">Workspace</div>
            <nav class="nav-stack">
                <a class="nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span><span>Overview</span></a>
                @can('fees.view')
                    <a class="nav-item {{ request()->routeIs('student.fees.*', 'student.payments.*', 'student.receipts.*', 'fees.*', 'payments.*', 'bills.*') ? 'is-active' : '' }}" href="{{ route('student.fees.index') }}"><span class="nav-icon">₹</span><span>Fees &amp; payments</span></a>
                    <div class="nav-subgroup"><a href="{{ route('student.fees.index') }}">My bills</a><a href="{{ route('student.payments.index') }}">Payment history</a></div>
                @endcan
                @can('hostel.booking.view')
                    <div class="sidebar-group-label">Hostel</div>
                    <a class="nav-item {{ request()->routeIs('student.hostel.*') ? 'is-active' : '' }}" href="{{ route('student.hostel.index') }}"><span class="nav-icon">▦</span><span>Hostel workspace</span></a>
                    <div class="nav-subgroup">
                        @if($studentNavigation['hostelOpen'] ?? false)<a href="{{ route('student.hostel.cycles.index') }}">Apply / booking</a>@endif
                        @if($studentNavigation['hostelActive'] ?? false)<a href="{{ route('student.hostel.applications.index') }}">My booking</a><a href="{{ route('student.hostel.leave.index') }}">Leave requests</a><a href="{{ route('student.hostel.attendance.index') }}">Attendance</a>@endif
                    </div>
                @endcan
                @can('transport.booking.view')
                    <div class="sidebar-group-label">Transport</div>
                    <a class="nav-item {{ request()->routeIs('student.transport.*') ? 'is-active' : '' }}" href="{{ route('student.transport.index') }}"><span class="nav-icon">↗</span><span>Transport workspace</span></a>
                    <div class="nav-subgroup">
                        @if($studentNavigation['transportOpen'] ?? false)<a href="{{ route('student.transport.cycles.index') }}">Apply / booking</a>@endif
                        @if($studentNavigation['transportActive'] ?? false)<a href="{{ route('student.transport.applications.index') }}">My booking</a><a href="{{ route('student.payments.index') }}">Bills / payments</a>@endif
                    </div>
                @endcan
                @can('halls.view')
                    <div class="sidebar-group-label">Halls</div>
                    <a class="nav-item {{ request()->routeIs('halls.*') ? 'is-active' : '' }}" href="{{ route('halls.index') }}"><span class="nav-icon">▤</span><span>Hall booking</span></a>
                    <div class="nav-subgroup">
                        @can('halls.book')<a href="{{ route('halls.bookings.create') }}">Request a hall</a>@endcan
                        <a href="{{ route('halls.rooms.index') }}">Browse rooms</a>
                        @can('halls.manage')<a href="{{ route('halls.admin.dashboard') }}">Manage halls</a>@endcan
                    </div>
                @endcan
                <a class="nav-item" href="{{ route('notifications.index') }}"><span class="nav-icon">✓</span><span>Requests</span></a>
            </nav>

            @can('global.dashboard.view')
                <div class="sidebar-divider"></div>
                <div class="sidebar-section-label">Global administration</div>
                <nav class="nav-stack"><a class="nav-item {{ request()->routeIs('admin.super_admin.*') ? 'is-active' : '' }}" href="{{ route('admin.super_admin.dashboard') }}"><span class="nav-icon">◆</span><span>Super Admin overview</span></a></nav>
            @endcan

            <div class="sidebar-divider"></div>
            <div class="sidebar-section-label">Account</div>
            <nav class="nav-stack">
                @can('reports.view')<a class="nav-item" href="{{ route('reports.index') }}"><span class="nav-icon">▤</span><span>Reports</span></a>@endcan
                <a class="nav-item" href="{{ route('notifications.index') }}"><span class="nav-icon">◌</span><span>Notifications</span></a>
                <a class="nav-item" href="{{ route('profile.show') }}"><span class="nav-icon">?</span><span>Profile</span></a>
            </nav>

            <div class="sidebar-footer">
                <div class="environment-pill"><span class="status-dot"></span> Development workspace</div>
                <div class="sidebar-meta">Secure university operations</div>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="breadcrumb"><span>Campus services</span><span class="breadcrumb-separator">/</span><strong>{{ $pageLabel ?? 'Overview' }}</strong></div>
                <div class="topbar-actions">
                    <button class="icon-button" type="button" aria-label="Search">⌕</button>
                    <button class="icon-button notification-button" type="button" aria-label="Notifications">◌<span class="notification-dot"></span></button>
                    <div class="profile-menu">
                        <div class="avatar">{{ strtoupper(substr(auth()->user()?->name ?? 'Guest', 0, 2)) }}</div>
                        <div class="profile-copy"><strong>{{ auth()->user()?->name ?? 'Guest' }}</strong><span>{{ auth()->user()?->getRoleNames()->implode(', ') ?: 'Authenticated user' }}</span></div>
                        <span class="profile-chevron">⌄</span>
                    </div>
                </div>
            </header>

            <div class="page-content">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
