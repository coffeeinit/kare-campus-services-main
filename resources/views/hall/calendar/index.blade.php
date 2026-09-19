@extends('layouts.app', ['title' => 'Hall calendar', 'pageLabel' => 'Halls / Calendar'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Availability</div><h1>Calendar</h1><p>Confirmed and pending bookings block the calendar. Pick a room to list its bookings.</p></div><div class="actions">@can('halls.book')<a class="btn btn-primary" href="{{ route('halls.bookings.create') }}">Request a hall</a>@endcan</div></section>
<article class="card"><div class="card-header"><div><h2>Room bookings</h2><p>Live from the availability feed.</p></div></div><div class="card-body"><form method="GET" class="filter-bar" id="hall-calendar-filter"><label class="field"><span>Room</span><select name="hall_room_id" id="hall-calendar-room" required><option value="">Select room</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->hall?->name }} — {{ $room->name }}</option>@endforeach</select></label><button class="btn btn-primary" type="submit">Load</button></form><div class="table-wrap"><table class="data-table"><thead><tr><th>Event</th><th>From</th><th>To</th><th>Status</th><th></th></tr></thead><tbody id="hall-calendar-rows"><tr><td colspan="5" class="empty-state">Select a room to load its bookings.</td></tr></tbody></table></div></div></article>
<script>
(function () {
    var form = document.getElementById('hall-calendar-filter');
    var room = document.getElementById('hall-calendar-room');
    var rows = document.getElementById('hall-calendar-rows');
    function esc(value) { return String(value).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); }
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!room.value) return;
        rows.innerHTML = '<tr><td colspan="5" class="empty-state">Loading…</td></tr>';
        fetch(@json(route('halls.calendar.events')) + '?hall_room_id=' + encodeURIComponent(room.value), {headers: {'Accept': 'application/json'}})
            .then(function (response) { return response.json(); })
            .then(function (events) {
                if (!events.length) { rows.innerHTML = '<tr><td colspan="5" class="empty-state">No bookings for this room.</td></tr>'; return; }
                rows.innerHTML = events.map(function (e) {
                    return '<tr><td><strong>' + esc(e.title) + '</strong></td><td>' + esc(e.start) + '</td><td>' + esc(e.end) + '</td><td>' + esc(e.status) + '</td><td><a class="card-link" href="' + esc(e.url) + '">Open</a></td></tr>';
                }).join('');
            })
            .catch(function () { rows.innerHTML = '<tr><td colspan="5" class="empty-state">Could not load bookings.</td></tr>'; });
    });
})();
</script>
@endsection
