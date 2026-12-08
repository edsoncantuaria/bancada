@extends('layouts.app', ['publicLayout' => true, 'title' => 'Redefinir senha'])

@section('content')
<div class="wrap main-enter" style="padding-top:44px;padding-bottom:56px">
    <div class="recibo-card" style="max-width:460px;margin:0 auto">
        <p class="eyebrow">Recuperação de acesso</p>
        <h1 style="font-size:28px;margin-top:4px">Redefinir senha</h1>
        <p class="muted" style="margin:6px 0 20px">Defina uma nova senha de acesso.</p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="campo">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email', $email) }}" required autocomplete="email">
            </div>
            <div class="campo">
                <label for="password">Nova senha</label>
                <input id="password" name="password" type="password" class="input" required autofocus autocomplete="new-password">
            </div>
            <div class="campo">
                <label for="password_confirmation">Confirmar nova senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-block">Redefinir senha</button>
        </form>
    </div>
</div>
@endsection
