@extends('layouts.publico', ['title' => __('Too many attempts'), 'semIndice' => true])

@section('content')
<section class="painel">
    <p class="mono muted">429</p>
    <h1>{{ __('Too many attempts') }}</h1>
    <p>{{ __('Wait a moment before trying again.') }}</p>
    <p><a class="btn" href="{{ url()->current() }}">{{ __('Try again') }}</a> <a class="btn btn-sec" href="{{ url('/') }}">{{ __('Back to start') }}</a></p>
</section>
@endsection
