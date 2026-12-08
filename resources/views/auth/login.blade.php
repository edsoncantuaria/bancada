@extends('layouts.app', ['publicLayout' => true, 'title' => 'Entrar'])

@section('content')
<div class="wrap main-enter" style="padding-top:44px;padding-bottom:56px">
    <div class="recibo-card" style="max-width:460px;margin:0 auto">
        <p class="eyebrow">Acesso à oficina</p>
        <h1 style="font-size:28px;margin-top:4px">Entrar</h1>
        <p class="muted" style="margin:6px 0 20px">Acesse a bancada da sua assistência.</p>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="campo">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div class="campo">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" class="input" required autocomplete="current-password">
            </div>
            <label class="check-item" style="margin-bottom:16px">
                <input id="remember" type="checkbox" name="remember" value="1">
                <span>Lembrar de mim</span>
            </label>
            <button type="submit" class="btn btn-block">Entrar</button>
        </form>

        <hr class="picote">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:14px">
            <a href="{{ route('password.request') }}">Esqueci minha senha</a>
            <a href="{{ route('register') }}">Criar conta</a>
        </div>
    </div>
</div>
@endsection
