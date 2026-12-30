@extends('layouts.publico', ['title' => __('Session expired'), 'semIndice' => true])

@section('content')
<section class="painel">
    <p class="mono muted">419</p>
    <h1>{{ __('Session expired') }}</h1>
    <p>{{ __('Reload the page and try again.') }}</p>
    <p><a class="btn" href="{{ url()->current() }}">{{ __('Try again') }}</a> <a class="btn btn-sec" href="{{ url('/') }}">{{ __('Back to start') }}</a></p>
</section>
@endsection
