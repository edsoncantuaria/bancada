@extends('layouts.publico', ['title' => __('Page not found'), 'semIndice' => true])

@section('content')
<section class="painel">
    <p class="mono muted">404</p>
    <h1>{{ __('Page not found') }}</h1>
    <p>{{ __('The address does not exist or has moved.') }}</p>
    <p><a class="btn" href="{{ url()->current() }}">{{ __('Try again') }}</a> <a class="btn btn-sec" href="{{ url('/') }}">{{ __('Back to start') }}</a></p>
</section>
@endsection
