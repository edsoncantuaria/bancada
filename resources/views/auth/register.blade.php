@extends('layouts.auth', ['title' => __('Create account')])

@section('content')
<h1>{{ __('Create account') }}</h1>
<p class="muted">{{ __('Start managing the service orders of your shop.') }}</p>
<form method="POST" action="{{ route('register') }}">
    @csrf
    <div class="campo">
        <label for="name">{{ __('Name') }}</label>
        <input id="name" name="name" type="text" class="input" value="{{ old('name') }}" required autofocus autocomplete="name">
    </div>
    <div class="campo">
        <label for="email">{{ __('E-mail') }}</label>
        <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autocomplete="email">
    </div>
    <div class="campo">
        <label for="password">{{ __('Password') }}</label>
        <input id="password" name="password" type="password" class="input" required minlength="10" autocomplete="new-password">
        <p class="field-hint">{{ __('At least 10 characters.') }}</p>
    </div>
    <div class="campo">
        <label for="password_confirmation">{{ __('Confirm password') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn btn-block">{{ __('Create account') }}</button>
</form>
<p class="acesso-links"><span>{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></span></p>
@endsection
