@extends('layouts.app', ['title' => 'Fee import status', 'pageLabel' => 'Fees / Import'])
@section('content')
<section class="page-heading"><div><div class="eyebrow">Shared Fees portal</div><h1>Import {{ $import->id }}</h1><p>{{ $import->source_file }} · {{ ucfirst(str_replace('_', ' ', $import->status)) }}</p></div></section>
<article class="card"><div class="card-body"><dl class="detail-list"><div><dt>Academic period</dt><dd>{{ $import->academicPeriod?->name }}</dd></div><div><dt>Total rows</dt><dd>{{ $import->total_rows }}</dd></div><div><dt>Imported</dt><dd>{{ $import->imported_rows }}</dd></div><div><dt>Failed</dt><dd>{{ $import->failed_rows }}</dd></div></dl>@if($import->errors)<h2>Errors</h2><pre>{{ json_encode($import->errors, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>@endif</div></article>
@endsection
