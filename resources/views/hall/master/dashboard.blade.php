@extends('layouts.app', ['title' => 'Hall administration', 'pageLabel' => 'Halls / Administration'])
@section('content')
@include('hall.partials.navigation')
<section class="page-heading"><div><div class="eyebrow">Hall department</div><h1>Administration overview</h1><p>Monitor availability, booking approvals, and the hall finance boundary from one workspace.</p></div><div class="actions"><a class="btn btn-primary" href="{{ route('halls.admin.halls.create') }}">Add hall</a><a class="btn btn-secondary" href="{{ route('halls.admin.approval-flows.index') }}">Approval flows</a></div></section>
<section class="kpi-grid">
    <article class="card kpi-card kpi-blue"><div class="kpi-top"><span>Active halls</span><span class="kpi-icon">▤</span></div><strong class="kpi-value">{{ number_format($stats['halls']) }}</strong><div class="kpi-foot">Configured event spaces</div></article>
    <article class="card kpi-card kpi-green"><div class="kpi-top"><span>Available rooms</span><span class="kpi-icon">□</span></div><strong class="kpi-value">{{ number_format($stats['rooms']) }}</strong><div class="kpi-foot">Bookable rooms across active halls</div></article>
    <article class="card kpi-card kpi-amber"><div class="kpi-top"><span>Pending requests</span><span class="kpi-icon">!</span></div><strong class="kpi-value">{{ number_format($stats['pending']) }}</strong><div class="kpi-foot">Requests waiting for approval</div></article>
    <article class="card kpi-card kpi-red"><div class="kpi-top"><span>Confirmed bookings</span><span class="kpi-icon">✓</span></div><strong class="kpi-value">{{ number_format($stats['confirmed']) }}</strong><div class="kpi-foot">Upcoming or active confirmations</div></article>
</section>
<section class="quick-links-card card"><div class="card-header"><div><h2>Administration shortcuts</h2><p>Keep master data and finance operations easy to reach.</p></div></div><div class="quick-links-grid">
    <a class="quick-link" href="{{ route('halls.admin.halls.index') }}"><strong>Halls and rooms</strong><span>Manage spaces, capacity, status, and room inventory.</span></a>
    <a class="quick-link" href="{{ route('halls.admin.amenities.index') }}"><strong>Amenities</strong><span>Maintain amenities available for room bookings.</span></a>
    <a class="quick-link" href="{{ route('halls.admin.pricing.index') }}"><strong>Pricing</strong><span>Configure room pricing and billing modes.</span></a>
    <a class="quick-link" href="{{ route('halls.admin.payments.reconciliation') }}"><strong>Finance reconciliation</strong><span>Review hall payment intents and reconciliation actions.</span></a>
    <a class="quick-link" href="{{ route('halls.admin.settings.edit') }}"><strong>Settings</strong><span>Update the hall booking service configuration.</span></a>
    <a class="quick-link" href="{{ route('halls.reports.index') }}"><strong>Reports</strong><span>Review booking, utilization, and financial summaries.</span></a>
</div></section>
<article class="card activity-card"><div class="card-header"><div><h2>Recent booking requests</h2><p>Latest hall activity requiring operational attention.</p></div><a class="card-link" href="{{ route('halls.approvals.index') }}">Open approvals</a></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Event</th><th>Room</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($recent as $booking)<tr><td><strong>{{ $booking->reference }}</strong><span class="table-subtext">{{ $booking->booker?->name ?: 'University request' }}</span></td><td>{{ $booking->event_name }}<span class="table-subtext">{{ ucfirst(str_replace('_', ' ', $booking->event_type)) }}</span></td><td>{{ $booking->room?->name }}<span class="table-subtext">{{ $booking->room?->hall?->name }}</span></td><td><span class="status-chip {{ in_array($booking->status, ['confirmed', 'approved']) ? 'open' : 'pending' }}">{{ str_replace('_', ' ', ucfirst($booking->status)) }}</span></td><td><a class="card-link" href="{{ route('halls.bookings.show', $booking) }}">View</a></td></tr>@empty<tr><td colspan="5" class="empty-state">No hall requests yet.</td></tr>@endforelse
</tbody></table></div></div></article>
@endsection
