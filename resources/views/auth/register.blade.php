@extends('layouts.app', ['publicLayout' => true, 'title' => 'Criar conta'])

@section('content')
<div class="wrap main-enter" style="padding-top:44px;padding-bottom:56px">
    <div class="recibo-card" style="max-width:460px;margin:0 auto">
        <p class="eyebrow">Nova oficina</p>
        <h1 style="font-size:28px;margin-top:4px">Criar conta</h1>
        <p class="muted" style="margin:6px 0 20px">Comece a gerenciar as ordens de serviço da sua bancada.</p>

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="campo">
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" class="input" value="{{ old('name') }}" required autofocus autocomplete="name">
            </div>
            <div class="campo">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <div class="campo">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" class="input" required autocomplete="new-password">
                <p class="field-hint">Mínimo de 10 caracteres.</p>
            </div>
            <div class="campo">
                <label for="password_confirmation">Confirmar senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-block">Criar conta</button>
        </form>

        <hr class="picote">
        <p style="font-size:14px;text-align:center">Já tem conta? <a href="{{ route('login') }}">Entrar</a></p>
    </div>
</div>
@endsection
