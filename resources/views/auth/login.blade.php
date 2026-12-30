@extends('layouts.auth', ['title' => __('Sign in')])

@section('content')
<h1>{{ __('Sign in') }}</h1>
<p class="muted">{{ __('Access your workshop.') }}</p>
<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="campo">
        <label for="email">{{ __('E-mail') }}</label>
        <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus autocomplete="email">
    </div>
    <div class="campo">
        <label for="password">{{ __('Password') }}</label>
        <input id="password" name="password" type="password" class="input" required autocomplete="current-password">
    </div>
    <label class="check-item">
        <input id="remember" type="checkbox" name="remember" value="1">
        <span>{{ __('Remember me') }}</span>
    </label>
    <button type="submit" class="btn btn-block">{{ __('Sign in') }}</button>
</form>
<p class="acesso-links">
    <a href="{{ route('password.request') }}">{{ __('Recover password') }}</a>
    <a href="{{ route('register') }}">{{ __('Create account') }}</a>
</p>
@endsection
