@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Cadastro e histórico</div>
        <h1>Clientes</h1>
        <p class="page-lead">Busque por nome, WhatsApp, CPF/CNPJ ou IMEI/série do aparelho.</p>
    </div>
    <div class="head-actions">
        <button type="button" class="btn" data-modal-open="modal-novo-cliente">+ Novo cliente</button>
    </div>
</div>

<form method="GET" action="{{ route('clientes.index') }}" class="filtros-bar" aria-label="Buscar clientes">
    <label for="q" class="sr-only">Buscar cliente</label>
    <input id="q" name="q" type="search" class="input" value="{{ $busca }}" placeholder="Nome, WhatsApp, CPF ou IMEI/série...">
    <button type="submit" class="btn btn-sec">Buscar</button>
    @if($busca)
        <a href="{{ route('clientes.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
    @endif
</form>

<div class="table-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Cliente</th>
                <th>WhatsApp</th>
                <th>CPF / CNPJ</th>
                <th class="num">OS</th>
                <th class="num">Ação</th>
            </tr>
        </thead>
        <tbody>
            @forelse($clientes as $cliente)
                <tr>
                    <td>
                        <strong><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nome }}</a></strong>
                        @if($cliente->email)
                            <div class="muted" style="font-size:12.5px">{{ $cliente->email }}</div>
                        @endif
                    </td>
                    <td class="mono">{{ $cliente->whatsapp ?: '—' }}</td>
                    <td class="mono muted">{{ $cliente->cpf_cnpj ?: '—' }}</td>
                    <td class="num mono">{{ $cliente->ordens_servico_count }}</td>
                    <td class="num">
                        <a href="{{ route('clientes.show', $cliente) }}" class="btn btn-sec btn-sm">Ver ficha</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="muted" style="text-align:center;padding:24px">Nenhum cliente encontrado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($clientes->hasPages())
    <div style="margin-top:16px">{{ $clientes->links() }}</div>
@endif

<div id="modal-novo-cliente" class="modal-backdrop" data-modal-dialog role="dialog" aria-modal="true" aria-labelledby="t-ncli" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="t-ncli">Novo cliente</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Fechar">&times;</button>
        </div>
        <form method="POST" action="{{ route('clientes.store') }}">
            @csrf
            <div class="campo">
                <label for="nc-nome">Nome completo</label>
                <input id="nc-nome" name="nome" type="text" class="input" required>
            </div>
            <div class="grid-2">
                <div class="campo">
                    <label for="nc-wpp">WhatsApp</label>
                    <input id="nc-wpp" name="whatsapp" type="text" class="input mono" placeholder="(11) 99999-9999" inputmode="tel">
                </div>
                <div class="campo">
                    <label for="nc-cpf">CPF ou CNPJ (opcional)</label>
                    <input id="nc-cpf" name="cpf_cnpj" type="text" class="input mono">
                </div>
            </div>
            <div class="campo">
                <label for="nc-email">E-mail (opcional)</label>
                <input id="nc-email" name="email" type="email" class="input">
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-modal-close>Cancelar</button>
                <button type="submit" class="btn">Cadastrar cliente</button>
            </div>
        </form>
    </div>
</div>
@endsection
