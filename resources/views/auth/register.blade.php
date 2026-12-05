@extends('layouts.app')
@section('content')
<div class="container-page" style="padding: 40px 0;">
    <div class="ficha ficha-pad" style="max-width: 480px; margin: 0 auto;">
        <p class="eyebrow">Começo</p>
        <h1 class="page-title" style="font-size:1.8rem; margin-bottom:8px;">Criar conta</h1>
        <p class="muted" style="margin-top:0;">Crie sua conta para abrir sua bancada.</p>
        <form method="POST" action="{{ route('register') }}" class="stack" style="gap:0;">
            @csrf
            <div class="field">
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name">
            </div>
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <div class="field">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                <p class="field-hint">Mínimo de 10 caracteres.</p>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmar senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Criar conta</button>
        </form>
        <hr class="picote">
        <p style="margin:0; font-size:0.9rem;"><a href="{{ route('login') }}">Já tenho conta</a></p>
    </div>
</div>
@endsection
