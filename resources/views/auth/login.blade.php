@extends('layouts.app')
@section('content')
<div>
    <h1>Entrar</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        <label for="password">Senha</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <label><input type="checkbox" name="remember" value="1"> Lembrar de mim</label>
        <button type="submit">Entrar</button>
    </form>
    <p><a href="{{ route('password.request') }}">Esqueci minha senha</a></p>
    <p><a href="{{ route('register') }}">Criar conta</a></p>
</div>
@endsection
