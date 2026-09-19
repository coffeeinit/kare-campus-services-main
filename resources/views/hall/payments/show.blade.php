@extends('layouts.app', ['title' => 'Hall payment', 'pageLabel' => 'Halls / Payment'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Free-booking model</div><h1>Payment record</h1><p>Reference {{ $payment->reference }}</p></div></section>
<section class="card"><div class="card-body"><dl class="detail-list"><dt>Reference</dt><dd>{{ $payment->reference }}</dd><dt>Amount</dt><dd>{{ $payment->amount }}</dd><dt>Status</dt><dd>{{ $payment->status }}</dd>@isset($receipt)<dt>Receipt</dt><dd>{{ $receipt->receipt_number }}</dd>@endisset</dl></div></section>
@endsection
