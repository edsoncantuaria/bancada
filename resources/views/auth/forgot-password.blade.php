@extends('layouts.app', ['publicLayout' => true, 'title' => 'Esqueci minha senha'])

@section('content')
<div class="wrap main-enter" style="padding-top:44px;padding-bottom:56px">
    <div class="recibo-card" style="max-width:460px;margin:0 auto">
        <p class="eyebrow">Recuperação de acesso</p>
        <h1 style="font-size:28px;margin-top:4px">Esqueci minha senha</h1>
        <p class="muted" style="margin:6px 0 20px">Enviamos um link de uso único para redefinir sua senha.</p>

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="campo">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <button type="submit" class="btn btn-block">Enviar link</button>
        </form>

        <hr class="picote">
        <p style="font-size:14px;text-align:center"><a href="{{ route('login') }}">&larr; Voltar para entrar</a></p>
    </div>
</div>
@endsection
