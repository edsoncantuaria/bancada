@extends('layouts.app')
@section('content')
<div>
    <h1>Esqueci minha senha</h1>
    <p>Informe seu e-mail para receber o link de redefinição.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        <button type="submit">Enviar link</button>
    </form>
</div>
@endsection
