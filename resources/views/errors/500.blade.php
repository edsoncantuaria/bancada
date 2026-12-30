@extends('layouts.publico', ['title' => __('Something went wrong'), 'semIndice' => true])

@section('content')
<section class="painel">
    <p class="mono muted">500</p>
    <h1>{{ __('Something went wrong') }}</h1>
    <p>{{ __('The action could not be completed. Try again.') }}</p>
    <p><a class="btn" href="{{ url()->current() }}">{{ __('Try again') }}</a> <a class="btn btn-sec" href="{{ url('/') }}">{{ __('Back to start') }}</a></p>
</section>
@endsection
