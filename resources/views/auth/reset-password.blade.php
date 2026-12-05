@extends('layouts.app')
@section('content')
<div class="container-page" style="padding: 40px 0;">
    <div class="ficha ficha-pad" style="max-width: 480px; margin: 0 auto;">
        <p class="eyebrow">Acesso</p>
        <h1 class="page-title" style="font-size:1.8rem; margin-bottom:8px;">Redefinir senha</h1>
        <form method="POST" action="{{ route('password.update') }}" class="stack" style="gap:0;">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">
            </div>
            <div class="field">
                <label for="password">Nova senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmar nova senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Redefinir senha</button>
        </form>
    </div>
</div>
@endsection
