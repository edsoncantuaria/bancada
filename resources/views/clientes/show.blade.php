@extends('layouts.app')
@section('content')
<div>
    <p><a href="{{ route('clientes.index') }}">Voltar</a></p>
    <h1>{{ $cliente->nome }}</h1>

    <form method="POST" action="{{ route('clientes.update', $cliente) }}">
        @csrf
        @method('PUT')
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" value="{{ old('nome', $cliente->nome) }}" required>
        <label for="cpf_cnpj">CPF/CNPJ</label>
        <input id="cpf_cnpj" name="cpf_cnpj" type="text" value="{{ old('cpf_cnpj', $cliente->cpf_cnpj) }}">
        <label for="whatsapp">WhatsApp</label>
        <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $cliente->whatsapp) }}">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email', $cliente->email) }}">
        <button type="submit">Salvar</button>
    </form>

    <h2>Histórico de OS</h2>
    <ul>
        @forelse($cliente->ordensServico as $os)
            <li>
                <a href="{{ route('os.show', $os) }}">{{ $os->numeroFormatado() }}</a>
                — {{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}
                — {{ $os->statusLabel() }}
                — {{ $os->created_at->format('d/m/Y') }}
            </li>
        @empty
            <li>Nenhuma OS para este cliente.</li>
        @endforelse
    </ul>
</div>
@endsection
