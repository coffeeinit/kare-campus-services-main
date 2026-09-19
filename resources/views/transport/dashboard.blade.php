@extends('layouts.app', ['title' => 'Transport operations', 'pageLabel' => 'Transport / Overview'])
@section('content')
@include('transport.partials.navigation')
<section class="page-heading">
    <div><div class="eyebrow">Transport operations</div><h1>Registration and fleet overview</h1><p>Keep booking windows, approval workload, active routes, and fleet capacity visible from one workspace.</p></div>
    <div class="actions"><a class="btn btn-primary" href="{{ route('transport.applications.index') }}">Review applications</a><a class="btn btn-secondary" href="{{ route('transport.master.cycles.index') }}">Manage cycles</a></div>
</section>
<section class="kpi-grid">
    <article class="card kpi-card kpi-blue"><div class="kpi-top"><span>Active students</span><span class="kpi-icon">●</span></div><strong class="kpi-value">{{ number_format($studentCount) }}</strong><div class="kpi-foot">Student profiles available to Transport</div></article>
    <article class="card kpi-card kpi-green"><div class="kpi-top"><span>Open cycles</span><span class="kpi-icon">◷</span></div><strong class="kpi-value">{{ number_format($openCycleCount) }}</strong><div class="kpi-foot">Registration windows accepting applications</div></article>
    <article class="card kpi-card kpi-amber"><div class="kpi-top"><span>Pending applications</span><span class="kpi-icon">!</span></div><strong class="kpi-value">{{ number_format($pendingApplications) }}</strong><div class="kpi-foot">Submitted or under-review requests</div></article>
    <article class="card kpi-card kpi-red"><div class="kpi-top"><span>Active bookings</span><span class="kpi-icon">↗</span></div><strong class="kpi-value">{{ number_format($activeBookings) }}</strong><div class="kpi-foot">Current assignments across the fleet</div></article>
</section>
<section class="content-grid">
    <article class="card"><div class="card-header"><div><h2>Booking cycles</h2><p>Transport registration windows remain independent from Hostel cycles.</p></div><a class="card-link" href="{{ route('transport.master.cycles.index') }}">Manage</a></div>
        <div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Name</th><th>Status</th><th>Window</th></tr></thead><tbody>
            @forelse($cycles as $cycle)<tr><td><strong>{{ $cycle->name }}</strong></td><td><span class="status-chip {{ $cycle->status === 'open' ? 'open' : 'pending' }}">{{ ucfirst($cycle->status) }}</span></td><td>{{ $cycle->opens_at?->format('d M Y H:i') }} – {{ $cycle->closes_at?->format('d M Y H:i') }}</td></tr>@empty<tr><td colspan="3" class="empty-state">No Transport booking cycles configured.</td></tr>@endforelse
        </tbody></table></div></div>
    </article>
    <article class="card"><div class="card-header"><div><h2>Fleet snapshot</h2><p>Current operating capacity.</p></div><a class="card-link" href="{{ route('transport.master.buses.index') }}">Fleet</a></div><div class="card-body"><div class="detail-list"><div><span>Active buses</span><strong>{{ number_format($activeBuses) }}</strong></div><div><span>Pending review</span><strong>{{ number_format($pendingApplications) }}</strong></div></div><div class="notice-box" style="margin-top:18px"><strong>Next action</strong><span>Review the application queue before assigning seats and buses.</span></div></div></article>
</section>
<article class="card activity-card"><div class="card-header"><div><h2>Recent applications</h2><p>Latest Transport registration activity.</p></div><a class="card-link" href="{{ route('transport.applications.index') }}">Open queue</a></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Student</th><th>Route</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($recentApplications as $application)<tr><td><strong>{{ $application->reference }}</strong><span class="table-subtext">{{ $application->bookingCycle?->name }}</span></td><td>{{ trim(($application->student?->person?->first_name ?? '').' '.($application->student?->person?->last_name ?? '')) ?: 'Unnamed student' }}</td><td>{{ $application->route?->name ?: 'Not selected' }}<span class="table-subtext">{{ $application->stop?->name ?: 'No stop' }}</span></td><td><span class="status-chip {{ in_array($application->status, ['approved', 'active']) ? 'open' : 'pending' }}">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span></td><td><a class="card-link" href="{{ route('transport.applications.show', $application) }}">View</a></td></tr>@empty<tr><td colspan="5" class="empty-state">No Transport applications yet.</td></tr>@endforelse
</tbody></table></div></div></article>
@endsection
