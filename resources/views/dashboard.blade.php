@extends('layouts.app', ['title' => 'Overview', 'pageLabel' => 'Overview'])

@section('content')
    <section class="page-heading">
        <div>
            <div class="eyebrow">Monday · 14 August 2026</div>
            <h1>Good morning, Admin.</h1>
            <p>One calm view of the services keeping student life moving. Review open cycles, payment activity, and the next operational deadlines.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="#reports">View reports</a>
            <a class="btn btn-primary" href="#cycles">Manage cycles <span aria-hidden="true">→</span></a>
        </div>
    </section>

    @if(!empty($student))
    <section class="page-heading"><div><div class="eyebrow">Student workspace</div><h1>Welcome, {{ $student?->person?->first_name ?: auth()->user()->name }}</h1><p>Manage your common university fees and independent Hostel or Transport services.</p></div></section>
    <div class="metric-grid"><article class="metric-card"><span>Open dues</span><strong>{{ $dues->count() }}</strong><a href="{{ route('student.fees.index') }}">View bills</a></article><article class="metric-card"><span>Hostel</span><strong>{{ $hostelApplication ? ucfirst($hostelApplication->status) : 'Not booked' }}</strong><a href="{{ route('student.hostel.index') }}">Open Hostel</a></article><article class="metric-card"><span>Transport</span><strong>{{ $transportApplication ? ucfirst($transportApplication->status) : 'Not booked' }}</strong><a href="{{ route('student.transport.index') }}">Open Transport</a></article><article class="metric-card"><span>Payments</span><strong>Shared ledger</strong><a href="{{ route('student.payments.index') }}">Payment history</a></article></div>
    <div class="content-grid"><article class="card"><div class="card-header"><div><h2>Hostel</h2><p>Independent Hostel booking cycle and services.</p></div></div><div class="card-body">@if($hostelApplication)<p>Your Hostel application is <strong>{{ ucfirst($hostelApplication->status) }}</strong>.</p><a class="btn btn-primary" href="{{ route('student.hostel.applications.show', $hostelApplication) }}">View Hostel booking</a>@elseif($hostelOpen)<p>Hostel registration is open.</p><a class="btn btn-primary" href="{{ route('student.hostel.cycles.index') }}">Apply for Hostel</a>@else<p>No Hostel cycle is open and no active booking exists.</p>@endif</div></article><article class="card"><div class="card-header"><div><h2>Transport</h2><p>Independent Transport route and pickup selection.</p></div></div><div class="card-body">@if($transportApplication)<p>Your Transport application is <strong>{{ ucfirst($transportApplication->status) }}</strong>.</p><a class="btn btn-primary" href="{{ route('student.transport.applications.show', $transportApplication) }}">View Transport booking</a>@elseif($transportOpen)<p>Transport registration is open.</p><a class="btn btn-primary" href="{{ route('student.transport.cycles.index') }}">Apply for Transport</a>@else<p>No Transport cycle is open and no active booking exists.</p>@endif</div></article></div>
    <article class="card"><div class="card-header"><div><h2>Recent open dues</h2><p>All services use one common payment portal.</p></div><a class="card-link" href="{{ route('student.fees.index') }}">View all bills</a></div><div class="card-body table-wrap"><table class="data-table"><thead><tr><th>Source</th><th>Fee head</th><th>Amount due</th><th>Status</th></tr></thead><tbody>@forelse($dues as $due)<tr><td>{{ ucfirst($due->source_type) }}</td><td>{{ $due->feeHead?->name }}</td><td>₹ {{ number_format((float) $due->amount_due - (float) $due->amount_paid, 2) }}</td><td>{{ ucfirst($due->status) }}</td></tr>@empty<tr><td colspan="4">No open dues.</td></tr>@endforelse</tbody></table></div></article>
    @endif
    <section class="kpi-grid" aria-label="Service summary">
        <article class="card kpi-card kpi-blue">
            <div class="kpi-top"><span>Active students</span><span class="kpi-icon">◎</span></div>
            <strong class="kpi-value">48,216</strong>
            <div class="kpi-foot"><span class="delta-positive">+3.8%</span> from last academic year</div>
        </article>
        <article class="card kpi-card kpi-green">
            <div class="kpi-top"><span>Open bookings</span><span class="kpi-icon">↗</span></div>
            <strong class="kpi-value">2,846</strong>
            <div class="kpi-foot"><span class="delta-positive">812 hostel</span> · 2,034 transport</div>
        </article>
        <article class="card kpi-card kpi-amber">
            <div class="kpi-top"><span>Fees collected</span><span class="kpi-icon">₹</span></div>
            <strong class="kpi-value">₹18.4L</strong>
            <div class="kpi-foot"><span class="delta-positive">+11.2%</span> this booking cycle</div>
        </article>
        <article class="card kpi-card kpi-red">
            <div class="kpi-top"><span>Needs attention</span><span class="kpi-icon">!</span></div>
            <strong class="kpi-value">27</strong>
            <div class="kpi-foot"><span class="delta-neutral">14 approvals</span> · 13 reconciliations</div>
        </article>
    </section>

    <section class="content-grid" id="cycles">
        <article class="card" id="hostel">
            <div class="card-header">
                <div><h2>Service cycles</h2><p>Independent workflows, one shared fee and payment layer.</p></div>
                <a class="card-link" href="#cycles">View all</a>
            </div>
            <div class="card-body service-list">
                <div class="service-row">
                    <div class="service-mark hostel">⌂</div>
                    <div class="service-main"><strong>Hostel allotment · 2026–27</strong><span>Applications close 21 August · 4,200 beds available</span></div>
                    <span class="status-chip open">Open</span><a class="service-action" href="#hostel">Manage</a>
                </div>
                <div class="service-row" id="transport">
                    <div class="service-mark transport">↗</div>
                    <div class="service-main"><strong>Transport registration · Semester 1</strong><span>Applications close 28 August · 5,800 seats available</span></div>
                    <span class="status-chip open">Open</span><a class="service-action" href="#transport">Manage</a>
                </div>
                <div class="service-row" id="fees">
                    <div class="service-mark fees">₹</div>
                    <div class="service-main"><strong>Service fees · Semester 1</strong><span>Payment reconciliation runs every 30 minutes</span></div>
                    <span class="status-chip paid">Connected</span><a class="service-action" href="#fees">Review</a>
                </div>
            </div>
        </article>

        <article class="card">
            <div class="card-header"><div><h2>Upcoming deadlines</h2><p>Keep the next decisions visible.</p></div><a class="card-link" href="#calendar">Calendar</a></div>
            <div class="card-body deadline-list">
                <div class="deadline-item"><div class="date-box"><strong>21</strong><span>Aug</span></div><div><strong>Hostel applications close</strong><span>4,200 beds · 812 started</span></div></div>
                <div class="deadline-item"><div class="date-box"><strong>24</strong><span>Aug</span></div><div><strong>Finance reconciliation review</strong><span>13 gateway events awaiting review</span></div></div>
                <div class="deadline-item"><div class="date-box"><strong>28</strong><span>Aug</span></div><div><strong>Transport registration closes</strong><span>5,800 seats · 2,034 selected</span></div></div>
                <div class="deadline-item"><div class="date-box"><strong>02</strong><span>Sep</span></div><div><strong>Final allocation publication</strong><span>Hostel and transport results</span></div></div>
            </div>
        </article>
    </section>

    <article class="card activity-card" id="notifications">
        <div class="card-header"><div><h2>Recent activity</h2><p>Auditable events across the platform.</p></div><a class="card-link" href="#audit">Open audit log</a></div>
        <div class="card-body activity-list">
            <div class="activity-item"><span class="activity-dot"></span><div><strong>Hostel allotment cycle opened</strong><span>System Admin · today at 09:12 · 2026–27 academic period</span></div></div>
            <div class="activity-item"><span class="activity-dot" style="background: var(--green)"></span><div><strong>Transport route capacity updated</strong><span>Transport Manager · yesterday at 16:48 · Route TR-07</span></div></div>
            <div class="activity-item"><span class="activity-dot" style="background: var(--amber)"></span><div><strong>Payment reconciliation batch completed</strong><span>Finance Officer · yesterday at 14:20 · 386 events processed</span></div></div>
        </div>
    </article>
@endsection
