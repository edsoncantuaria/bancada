@extends('layouts.app')
@section('content')
<div>
    <h1>Criar conta</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Nome</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        <label for="password">Senha</label>
        <input id="password" name="password" type="password" required autocomplete="new-password">
        <label for="password_confirmation">Confirmar senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        <button type="submit">Criar conta</button>
    </form>
    <p><a href="{{ route('login') }}">Já tenho conta</a></p>
</div>
@endsection
