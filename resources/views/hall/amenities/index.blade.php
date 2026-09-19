@extends('layouts.app', ['title' => 'Amenities', 'pageLabel' => 'Halls / Amenities'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Event spaces</div><h1>Amenities</h1><p>Rooms may include these amenities. Bookings are free.</p></div></section>
<section class="card"><div class="card-header"><div><h2>Amenities</h2><p>{{ $amenities->total() }} records</p></div></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Name</th><th>Description</th></tr></thead><tbody>@forelse($amenities as $amenity)<tr><td><strong>{{ $amenity->name }}</strong></td><td>{{ $amenity->description }}</td></tr>@empty<tr><td colspan="2" class="empty-state">No amenities configured.</td></tr>@endforelse</tbody></table></div><div class="pagination-row">{{ $amenities->links() }}</div></div></section>
@endsection
