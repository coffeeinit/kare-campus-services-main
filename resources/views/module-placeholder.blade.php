@extends('layouts.app', ['title' => $title, 'pageLabel' => $module])

@section('content')
    <section class="page-heading">
        <div>
            <div class="eyebrow">Route blueprint</div>
            <h1>{{ $title }}</h1>
            <p>This workspace is mapped and permission-protected. The data-backed workflow is the next implementation milestone for the {{ $module }} module.</p>
        </div>
        <div class="actions"><a class="btn btn-secondary" href="{{ route('dashboard') }}">Back to overview</a></div>
    </section>
    <article class="card">
        <div class="card-header"><div><h2>Implementation boundary</h2><p>Modern Laravel route · service layer · policy · audit event</p></div><span class="status-chip pending">In build</span></div>
        <div class="card-body">
            <div class="service-list">
                <div class="service-row"><div class="service-mark fees">✓</div><div class="service-main"><strong>Backend authorization</strong><span>This route requires the permission assigned to the current workspace and will be checked again by its policy.</span></div></div>
                <div class="service-row"><div class="service-mark hostel">▦</div><div class="service-main"><strong>Validated workflow</strong><span>Request validation, transaction boundaries, state transitions, and capacity rules will be implemented here.</span></div></div>
                <div class="service-row"><div class="service-mark transport">↗</div><div class="service-main"><strong>Auditable change</strong><span>Sensitive writes will record actor, resource, reason, timestamp, and correlation details.</span></div></div>
            </div>
        </div>
    </article>
@endsection
