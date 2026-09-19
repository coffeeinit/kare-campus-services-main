@extends('layouts.app', ['title' => 'Hall rooms', 'pageLabel' => 'Halls / Rooms'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Event spaces</div><h1>Rooms</h1><p>Browse bookable rooms across halls.</p></div></section>
<section class="card"><div class="card-header"><div><h2>Rooms</h2><p>{{ $rooms->total() }} records</p></div></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Room</th><th>Hall</th><th>Capacity</th><th>Status</th><th></th></tr></thead><tbody>@forelse($rooms as $room)<tr><td><strong>{{ $room->name }}</strong></td><td>{{ $room->hall?->name }}</td><td>{{ $room->capacity }}</td><td><span class="status-chip {{ $room->status === 'available' ? 'open' : 'pending' }}">{{ $room->status }}</span></td><td><a class="btn btn-secondary" href="{{ route('halls.rooms.show', $room) }}">View</a></td></tr>@empty<tr><td colspan="5" class="empty-state">No rooms available.</td></tr>@endforelse</tbody></table></div><div class="pagination-row">{{ $rooms->links() }}</div></div></section>
@endsection
