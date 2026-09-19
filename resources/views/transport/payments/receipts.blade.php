@extends('layouts.app', ['title' => 'Transport receipts', 'pageLabel' => 'Transport / Payments'])
@section('content')
@include('transport.partials.navigation')
<section class="page-heading"><div><div class="eyebrow">Transport finance</div><h1>Payment receipts</h1><p>Completed Transport payments from the shared payment ledger.</p></div></section>
<article class="card"><div class="card-body table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Student</th><th>Amount</th><th>Status</th><th>Receipt</th></tr></thead><tbody>@forelse($payments as $payment)<tr><td>{{ $payment->reference }}</td><td>{{ $payment->student?->register_number }} — {{ $payment->student?->person?->first_name }} {{ $payment->student?->person?->last_name }}</td><td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td><td>{{ ucfirst($payment->status) }}</td><td><a class="text-link" href="{{ route('student.transport.receipts.show', $payment) }}">View receipt</a></td></tr>@empty<tr><td colspan="5">No completed Transport payments found.</td></tr>@endforelse</tbody></table>{{ $payments->links() }}</div></article>
@endsection
