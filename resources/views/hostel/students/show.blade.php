@extends('layouts.app', ['title' => 'Student detail', 'pageLabel' => 'Hostel / Students'])

@section('content')
<section class="page-heading">
    <div><div class="eyebrow">Hostel student record</div><h1>{{ trim(($student->person?->first_name ?? '').' '.($student->person?->last_name ?? '')) ?: 'Student detail' }}</h1><p>{{ $student->register_number }} · {{ $student->person?->email ?? 'No email recorded' }}</p></div>
    <div class="actions"><a class="btn btn-secondary" href="{{ route('hostel.students.index') }}">Back to students</a></div>
</section>

<section class="detail-grid">
    <article class="card"><div class="card-header"><div><h2>Student information</h2><p>Identity and academic context</p></div></div><div class="card-body detail-list">
        <div><span>Register number</span><strong>{{ $student->register_number }}</strong></div>
        <div><span>Admission number</span><strong>{{ $student->admission_number ?: 'Not recorded' }}</strong></div>
        <div><span>Institution</span><strong>{{ $student->institution?->name ?: 'Not linked' }}</strong></div>
        <div><span>Current year</span><strong>{{ $student->current_year ?: 'Not recorded' }}</strong></div>
        <div><span>Account status</span><strong>{{ ucfirst($student->status) }}</strong></div>
        <div><span>Mobile</span><strong>{{ $student->person?->mobile ?: 'Not recorded' }}</strong></div>
    </div></article>
    <article class="card"><div class="card-header"><div><h2>Current allocation</h2><p>Room and bed assignment</p></div></div><div class="card-body">
        @php($allocation = $student->hostelApplications->flatMap(fn ($application) => collect([$application->allocation]))->filter()->first())
        @if($allocation)
            <div class="allocation-highlight"><strong>{{ $allocation->bed?->room?->hostel?->name }}</strong><span>{{ $allocation->bed?->room?->block }} · Room {{ $allocation->bed?->room?->room_number }} · Bed {{ $allocation->bed?->bed_number }}</span><span class="status-chip open">{{ ucfirst($allocation->status) }}</span></div>
        @else
            <div class="empty-state">No active room or bed allocation is recorded.</div>
        @endif
    </div></article>
</section>

<article class="card activity-card"><div class="card-header"><div><h2>Hostel application history</h2><p>Every application and decision remains traceable.</p></div></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Cycle</th><th>Status</th><th>Preference</th><th>Review notes</th></tr></thead><tbody>@forelse($student->hostelApplications as $application)<tr><td><strong>{{ $application->reference }}</strong></td><td>{{ $application->bookingCycle?->name }}</td><td><span class="status-chip {{ $application->status === 'approved' ? 'paid' : 'pending' }}">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span></td><td>{{ $application->preference ?: 'No preference' }}</td><td>{{ $application->review_notes ?: '—' }}</td></tr>@empty<tr><td colspan="5" class="empty-state">No Hostel applications recorded.</td></tr>@endforelse</tbody></table></div></div></article>
@endsection
