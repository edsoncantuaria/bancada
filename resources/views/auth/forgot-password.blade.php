@extends('layouts.app')
@section('content')
<div class="container-page" style="padding: 40px 0;">
    <div class="ficha ficha-pad" style="max-width: 480px; margin: 0 auto;">
        <p class="eyebrow">Acesso</p>
        <h1 class="page-title" style="font-size:1.8rem; margin-bottom:8px;">Esqueci minha senha</h1>
        <p class="muted" style="margin-top:0;">Informe seu e-mail para receber o link de redefinição.</p>
        <form method="POST" action="{{ route('password.email') }}" class="stack" style="gap:0;">
            @csrf
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Enviar link</button>
        </form>
    </div>
</div>
@endsection
