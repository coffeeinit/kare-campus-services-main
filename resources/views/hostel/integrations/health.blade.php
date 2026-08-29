@extends('layouts.app', ['title' => 'Hostel integration health', 'pageLabel' => 'Hostel / Integrations'])
@section('content')
<section class="page-heading"><div><div class="eyebrow">Hostel integrations</div><h1>Integration health</h1><p>External endpoints and secrets are environment configuration, never hardcoded in controllers or views.</p></div></section>
<article class="card"><div class="card-body table-wrap"><table class="data-table"><thead><tr><th>Service</th><th>Endpoint configured</th><th>API key configured</th><th>Endpoint</th></tr></thead><tbody>@foreach($services as $name => $service)<tr><td>{{ ucfirst($name) }}</td><td>{{ $service['configured'] ? 'Ready' : 'Not configured' }}</td><td>{{ $service['api_key_configured'] ? 'Ready' : 'Not configured' }}</td><td>{{ $service['url'] ?: '—' }}</td></tr>@endforeach</tbody></table></div></article>
@endsection
