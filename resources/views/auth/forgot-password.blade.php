@extends('layouts.auth', ['title' => __('Recover password')])

@section('content')
<h1>{{ __('Recover password') }}</h1>
<p class="muted">{{ __('A single-use link to reset the password arrives by e-mail.') }}</p>
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="campo">
        <label for="email">{{ __('E-mail') }}</label>
        <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus autocomplete="email">
    </div>
    <button type="submit" class="btn btn-block">{{ __('Send link') }}</button>
</form>
<p class="acesso-links"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
