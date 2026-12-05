@extends('layouts.app')
@section('content')
<div class="container-page" style="padding: 40px 0;">
    <div class="ficha ficha-pad" style="max-width: 480px; margin: 0 auto;">
        <p class="eyebrow">Acesso</p>
        <h1 class="page-title" style="font-size:1.8rem; margin-bottom:8px;">Entrar</h1>
        <p class="muted" style="margin-top:0;">Acesse sua bancada.</p>
        <form method="POST" action="{{ route('login') }}" class="stack" style="gap:0;">
            @csrf
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div class="field">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <div class="field" style="display:flex; gap:8px; align-items:center;">
                <input id="remember" type="checkbox" name="remember" value="1" style="width:18px; height:18px; min-height:18px;">
                <label for="remember" style="margin:0;">Lembrar de mim</label>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Entrar</button>
        </form>
        <hr class="picote">
        <p style="margin:0; font-size:0.9rem;"><a href="{{ route('password.request') }}">Esqueci minha senha</a></p>
        <p style="margin:8px 0 0; font-size:0.9rem;"><a href="{{ route('register') }}">Criar conta</a></p>
    </div>
</div>
@endsection
