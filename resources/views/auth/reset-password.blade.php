@extends('layouts.auth', ['title' => __('Reset password'), 'semIndice' => true])

@section('content')
<h1>{{ __('Reset password') }}</h1>
<p class="muted">{{ __('Choose a new password.') }}</p>
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="campo">
        <label for="email">{{ __('E-mail') }}</label>
        <input id="email" name="email" type="email" class="input" value="{{ old('email', $email) }}" required autocomplete="email">
    </div>
    <div class="campo">
        <label for="password">{{ __('New password') }}</label>
        <input id="password" name="password" type="password" class="input" required minlength="10" autofocus autocomplete="new-password">
    </div>
    <div class="campo">
        <label for="password_confirmation">{{ __('Confirm new password') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn btn-block">{{ __('Reset password') }}</button>
</form>
@endsection
