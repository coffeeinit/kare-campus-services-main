@extends('layouts.app', ['title' => 'Halls', 'pageLabel' => 'Halls / Directory'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Event spaces</div><h1>Halls</h1><p>Browse all halls and their rooms.</p></div><div class="actions"><a class="btn btn-secondary" href="{{ route('halls.index') }}">Overview</a></div></section>
<section class="card"><div class="card-header"><div><h2>Hall directory</h2><p>{{ $halls->total() }} records</p></div></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Code</th><th>Name</th><th>Institution</th><th>Capacity</th><th></th></tr></thead><tbody>@forelse($halls as $hall)<tr><td>{{ $hall->code }}</td><td><strong>{{ $hall->name }}</strong></td><td>{{ $hall->institution?->name }}</td><td>{{ $hall->capacity }}</td><td><a class="btn btn-secondary" href="{{ route('halls.halls.show', $hall) }}">View</a></td></tr>@empty<tr><td colspan="5" class="empty-state">No halls configured.</td></tr>@endforelse</tbody></table></div><div class="pagination-row">{{ $halls->links() }}</div></div></section>
@endsection
