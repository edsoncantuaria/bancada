@extends('layouts.app')
@section('content')
<div class="container-page">
    <div class="page-header">
        <div>
            <p class="eyebrow">Cadastro</p>
            <h1 class="page-title">Clientes</h1>
        </div>
    </div>

    <div class="stack">
        <form method="GET" action="{{ route('clientes.index') }}" class="ficha ficha-pad">
            <div class="field" style="margin:0; max-width:420px;">
                <label for="q">Buscar</label>
                <div class="input-row">
                    <input id="q" name="q" type="search" value="{{ $busca }}" placeholder="Nome, WhatsApp ou e-mail">
                    <button type="submit" class="btn btn-secondary">Buscar</button>
                </div>
            </div>
        </form>

        <details class="ficha ficha-pad">
            <summary class="btn btn-secondary" style="display:inline-flex; cursor:pointer;">Novo cliente</summary>
            <form method="POST" action="{{ route('clientes.store') }}" class="stack" style="margin-top:16px;">
                @csrf
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
                    <div class="field" style="margin:0;"><label for="nome">Nome</label><input id="nome" name="nome" type="text" required value="{{ old('nome') }}"></div>
                    <div class="field" style="margin:0;"><label for="cpf_cnpj">CPF/CNPJ</label><input id="cpf_cnpj" name="cpf_cnpj" type="text" value="{{ old('cpf_cnpj') }}"></div>
                    <div class="field" style="margin:0;"><label for="whatsapp">WhatsApp</label><input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp') }}"></div>
                    <div class="field" style="margin:0;"><label for="email">E-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}"></div>
                </div>
                <div><button type="submit" class="btn btn-primary">Salvar cliente</button></div>
            </form>
        </details>

        <section class="ficha ficha-pad" aria-labelledby="sec-lista-clientes">
            <h2 id="sec-lista-clientes" class="section-title">Lista</h2>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Nome</th><th>WhatsApp</th><th>E-mail</th><th class="valor">OS</th></tr></thead>
                    <tbody>
                        @forelse($clientes as $cliente)
                            <tr>
                                <td><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nome }}</a></td>
                                <td>{{ $cliente->whatsapp ?: '—' }}</td>
                                <td>{{ $cliente->email ?: '—' }}</td>
                                <td class="valor">{{ $cliente->ordens_servico_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted">Nenhum cliente cadastrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:12px;">{{ $clientes->links() }}</div>
        </section>
    </div>
</div>
@endsection
