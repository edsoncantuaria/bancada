@extends('layouts.app')
@section('content')
<div>
    <p>503</p>
    <h1>{{ $exception->getMessage() ?: match(503) { 403 => 'Acesso não permitido.', 404 => 'Página não encontrada.', 419 => 'Sessão expirada.', 429 => 'Muitas tentativas.', 500 => 'Erro interno.', 503 => 'Serviço indisponível.', default => 'Erro.' } }}</h1>
    <p><a href="{{ url('/') }}">Voltar ao início</a></p>
</div>
@endsection
