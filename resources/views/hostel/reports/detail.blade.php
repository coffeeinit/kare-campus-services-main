@extends('layouts.app', ['title' => $label, 'pageLabel' => 'Hostel / Reports'])
@section('content')
<section class="page-heading"><div><div class="eyebrow">Hostel reporting</div><h1>{{ $label }}</h1><p>This report is generated from the consolidated Hostel domain tables.</p></div><a class="btn btn-secondary" href="{{ route('hostel.reports.export.legacy', $report) }}">Export CSV</a></section>
<section class="metric-strip"><div><span class="metric-label">Actionable applications</span><strong>{{ $applications }}</strong></div><div><span class="metric-label">Active allocations</span><strong>{{ $allocations }}</strong></div><div><span class="metric-label">Attendance today</span><strong>{{ $attendance }}</strong></div><div><span class="metric-label">Outstanding Hostel dues</span><strong>{{ $feeDueCount }}</strong></div></section>
@endsection
