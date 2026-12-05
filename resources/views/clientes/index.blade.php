@extends('layouts.app')
@section('content')
<div>
    <h1>Clientes</h1>
    <form method="GET" action="{{ route('clientes.index') }}">
        <label for="q">Buscar</label>
        <input id="q" name="q" type="search" value="{{ $busca }}">
        <button type="submit">Buscar</button>
    </form>

    <details>
        <summary>Novo cliente</summary>
        <form method="POST" action="{{ route('clientes.store') }}">
            @csrf
            <label for="nome">Nome</label>
            <input id="nome" name="nome" type="text" required>
            <label for="cpf_cnpj">CPF/CNPJ</label>
            <input id="cpf_cnpj" name="cpf_cnpj" type="text">
            <label for="whatsapp">WhatsApp</label>
            <input id="whatsapp" name="whatsapp" type="text">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email">
            <button type="submit">Salvar cliente</button>
        </form>
    </details>

    <div class="table-wrap"><table class="data">
        <thead><tr><th>Nome</th><th>WhatsApp</th><th>E-mail</th><th>OS</th></tr></thead>
        <tbody>
            @forelse($clientes as $cliente)
                <tr>
                    <td><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nome }}</a></td>
                    <td>{{ $cliente->whatsapp ?: '—' }}</td>
                    <td>{{ $cliente->email ?: '—' }}</td>
                    <td>{{ $cliente->ordens_servico_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhum cliente cadastrado.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    {{ $clientes->links() }}
</div>
@endsection
