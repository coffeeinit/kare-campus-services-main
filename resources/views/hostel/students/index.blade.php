@extends('layouts.app', ['title' => 'Hostel students', 'pageLabel' => 'Hostel / Students'])

@section('content')
<section class="page-heading">
    <div><div class="eyebrow">Hostel operations</div><h1>Students</h1><p>Search the complete student population and review Hostel application and allocation status.</p></div>
    <div class="actions"><a class="btn btn-secondary" href="{{ route('hostel.dashboard') }}">Hostel overview</a></div>
</section>

<article class="card">
    <div class="card-header"><div><h2>Student directory</h2><p>{{ $students->total() }} student records · 25 per page</p></div></div>
    <div class="card-body">
        <form method="GET" action="{{ route('hostel.students.index') }}" class="filter-bar">
            <label class="field"><span>Search</span><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Register number, name, email"></label>
            <label class="field"><span>Student status</span><select name="status"><option value="">All students</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></label>
            <label class="field"><span>Hostel status</span><select name="service_status"><option value="">Any application</option><option value="submitted" @selected(($filters['service_status'] ?? '') === 'submitted')>Submitted</option><option value="under_review" @selected(($filters['service_status'] ?? '') === 'under_review')>Under review</option><option value="approved" @selected(($filters['service_status'] ?? '') === 'approved')>Approved</option><option value="cancelled" @selected(($filters['service_status'] ?? '') === 'cancelled')>Cancelled</option></select></label>
            <button class="btn btn-primary" type="submit">Apply filters</button>
            <a class="btn btn-secondary" href="{{ route('hostel.students.index') }}">Reset</a>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Register number</th><th>Programme</th><th>Student status</th><th>Hostel status</th><th></th></tr></thead>
                <tbody>
                @forelse($students as $student)
                    @php($application = $student->hostelApplications->first())
                    <tr>
                        <td><strong>{{ trim(($student->person?->first_name ?? '').' '.($student->person?->last_name ?? '')) ?: 'Unnamed student' }}</strong><span class="table-subtext">{{ $student->person?->email ?? 'No email recorded' }}</span></td>
                        <td>{{ $student->register_number }}</td>
                        <td>{{ $student->programme?->name ?? 'Not linked' }}</td>
                        <td><span class="status-chip {{ $student->status === 'active' ? 'open' : 'pending' }}">{{ str_replace('_', ' ', ucfirst($student->status)) }}</span></td>
                        <td>@if($application)<span class="status-chip {{ $application->status === 'approved' ? 'paid' : 'pending' }}">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span>@else<span class="table-subtext">No application</span>@endif</td>
                        <td><a class="card-link" href="{{ route('hostel.students.show', $student) }}">View student</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No students match the selected filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-row">{{ $students->links() }}</div>
    </div>
</article>
@endsection
