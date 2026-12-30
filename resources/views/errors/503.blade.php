@extends('layouts.publico', ['title' => __('Under maintenance'), 'semIndice' => true])

@section('content')
<section class="painel">
    <p class="mono muted">503</p>
    <h1>{{ __('Under maintenance') }}</h1>
    <p>{{ __('The system is back in a few minutes.') }}</p>
    <p><a class="btn" href="{{ url()->current() }}">{{ __('Try again') }}</a> <a class="btn btn-sec" href="{{ url('/') }}">{{ __('Back to start') }}</a></p>
</section>
@endsection
