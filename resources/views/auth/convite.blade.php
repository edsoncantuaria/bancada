@extends('layouts.app')
@section('content')
<div>
    <h1>Aceitar convite</h1>
    <p>Você foi convidado para a equipe da <strong>{{ $convite->loja->nome }}</strong> como {{ $convite->papel }}.</p>
    <form method="POST" action="{{ route('convite.aceitar', $convite->token) }}">
        @csrf
        <p>E-mail: <strong>{{ $convite->email }}</strong></p>
        <label for="password">Defina sua senha</label>
        <input id="password" name="password" type="password" required autocomplete="new-password">
        <label for="password_confirmation">Confirmar senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        <button type="submit">Aceitar convite</button>
    </form>
</div>
@endsection
