@extends('layouts.app', ['title' => 'Invoice '.$booking->reference, 'pageLabel' => 'Halls / Invoice'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Free booking — no charge</div><h1>Invoice {{ $booking->reference }}</h1><p>{{ $booking->event_name }} · {{ $booking->room?->hall?->name }} — {{ $booking->room?->name }}</p></div><div class="actions"><a class="btn btn-secondary" href="{{ route('halls.bookings.invoice.print', $booking) }}">Print</a><a class="btn btn-secondary" href="{{ route('halls.bookings.invoice.pdf', $booking) }}">PDF</a></div></section>
<section class="card"><div class="card-body"><dl class="detail-list"><dt>Reference</dt><dd>{{ $booking->reference }}</dd><dt>Event</dt><dd>{{ $booking->event_name }} ({{ $booking->event_type }})</dd><dt>Slot</dt><dd>{{ $booking->starts_at?->format('d M Y, H:i') }} → {{ $booking->ends_at?->format('d M Y, H:i') }}</dd><dt>Amount due</dt><dd>0.00 (free)</dd><dt>Status</dt><dd><span class="status-chip {{ $booking->status === 'confirmed' ? 'open' : 'pending' }}">{{ str_replace('_', ' ', ucfirst($booking->status)) }}</span></dd></dl></div></section>
@endsection
