@extends('layouts.app', ['title' => $hall->name, 'pageLabel' => 'Halls / Detail'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">{{ $hall->code }} · {{ $hall->institution?->name }}</div><h1>{{ $hall->name }}</h1><p>{{ $hall->location }} · Capacity {{ $hall->capacity }}</p></div><div class="actions">@can('halls.book')<a class="btn btn-primary" href="{{ route('halls.bookings.create') }}">Request this hall</a>@endcan</div></section>
<section class="card"><div class="card-header"><div><h2>Rooms</h2><p>{{ $hall->rooms->count() }} rooms</p></div></div><div class="card-body"><div class="table-wrap"><table class="data-table"><thead><tr><th>Room</th><th>Block / floor</th><th>Capacity</th><th>Status</th><th></th></tr></thead><tbody>@forelse($hall->rooms as $room)<tr><td><strong>{{ $room->name }}</strong></td><td>{{ $room->block_or_floor }}</td><td>{{ $room->capacity }}</td><td><span class="status-chip {{ $room->status === 'available' ? 'open' : 'pending' }}">{{ $room->status }}</span></td><td><a class="btn btn-secondary" href="{{ route('halls.rooms.show', $room) }}">View</a></td></tr>@empty<tr><td colspan="5" class="empty-state">No rooms configured.</td></tr>@endforelse</tbody></table></div></div></section>
@endsection
