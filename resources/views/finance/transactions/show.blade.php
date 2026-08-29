@extends('layouts.app', ['title' => 'Transaction detail', 'pageLabel' => 'Fees / Transaction'])
@section('content')
<section class="page-heading"><div><div class="eyebrow">Shared payment ledger</div><h1>{{ $transaction->reference }}</h1><p>{{ $transaction->purpose_type }} · {{ ucfirst($transaction->status) }}</p></div></section>
<article class="card"><div class="card-body"><dl class="detail-list"><div><dt>Student</dt><dd>{{ $transaction->student?->register_number }} — {{ $transaction->student?->person?->first_name }} {{ $transaction->student?->person?->last_name }}</dd></div><div><dt>Amount</dt><dd>{{ $transaction->currency }} {{ number_format((float) $transaction->amount, 2) }}</dd></div><div><dt>Gateway</dt><dd>{{ $transaction->gateway ?: 'Internal' }}</dd></div><div><dt>Status</dt><dd>{{ ucfirst($transaction->status) }}</dd></div></dl></div></article>
@endsection
