@extends('layouts.app', ['title' => 'Hall settings', 'pageLabel' => 'Halls / Admin / Settings'])
@section('content')
@include('hall.partials.navigation')
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<section class="page-heading"><div><div class="eyebrow">Hall department</div><h1>Settings</h1><p>Key/value hall configuration.</p></div></section>
<section class="card"><div class="card-body"><form method="POST" action="{{ route('halls.admin.settings.update') }}" class="stack-form">@csrf @method('PUT')@foreach($settings as $setting)<label class="field"><span>{{ $setting->key }}</span><input name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"></label>@endforeach<button class="btn btn-primary" type="submit">Save settings</button></form></div></section>
@endsection
