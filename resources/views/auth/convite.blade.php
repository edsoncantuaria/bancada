@extends('layouts.app')
@section('content')
<div class="container-page" style="padding: 40px 0;">
    <div class="ficha ficha-pad" style="max-width: 480px; margin: 0 auto;">
        <p class="eyebrow">Convite</p>
        <h1 class="page-title" style="font-size:1.8rem; margin-bottom:8px;">Aceitar convite</h1>
        <p class="muted" style="margin-top:0;">Você foi convidado para a equipe da <strong>{{ $convite->loja->nome }}</strong> como {{ $convite->papel }}.</p>
        <form method="POST" action="{{ route('convite.aceitar', $convite->token) }}" class="stack" style="gap:0;">
            @csrf
            <p style="margin:0 0 16px;">E-mail: <strong>{{ $convite->email }}</strong></p>
            <div class="field">
                <label for="password">Defina sua senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                <p class="field-hint">Mínimo de 10 caracteres.</p>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmar senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Aceitar convite</button>
        </form>
    </div>
</div>
@endsection
