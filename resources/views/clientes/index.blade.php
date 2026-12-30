@extends('layouts.app', ['title' => __('Customers')])

@section('content')
<div class="page-head">
    <h1>{{ __('Customers') }}</h1>
    @can('create', \App\Models\Cliente::class)
        <div class="head-actions">
            <button type="button" class="btn" data-overlay-open="modal-novo-cliente"><x-icon name="add" />{{ __('New customer') }}</button>
        </div>
    @endcan
</div>

<form method="GET" action="{{ route('clientes.index') }}" class="filtros-bar" aria-label="{{ __('Search customers') }}">
    <label for="q" class="sr-only">{{ __('Name, WhatsApp, CPF or IMEI/serial') }}</label>
    <input id="q" name="q" type="search" class="input" value="{{ $busca }}" placeholder="{{ __('Name, WhatsApp, CPF or IMEI/serial') }}">
    <button type="submit" class="btn btn-sec"><x-icon name="search" />{{ __('Search') }}</button>
    @if($busca)<a href="{{ route('clientes.index') }}" class="btn btn-sec btn-sm">{{ __('Clear') }}</a>@endif
</form>

<div class="table-wrap">
    <table class="tbl">
        <thead><tr><th>{{ __('Customer') }}</th><th>WhatsApp</th><th>CPF / CNPJ</th><th class="num">{{ __('Orders') }}</th></tr></thead>
        <tbody>
            @forelse($clientes as $cliente)
                <tr>
                    <td>
                        <strong><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nome }}</a></strong>
                        @if($cliente->email)<span class="muted bloco">{{ $cliente->email }}</span>@endif
                    </td>
                    <td class="mono">{{ $cliente->whatsapp ? \App\Support\Formato::telefone($cliente->whatsapp) : '—' }}</td>
                    <td class="mono muted">{{ $cliente->cpf_cnpj ?: '—' }}</td>
                    <td class="num mono">{{ $cliente->ordens_servico_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="vazio">{{ $busca ? __('No customer found.') : __('No customers yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $clientes->links('components.paginacao') }}

<x-modal id="modal-novo-cliente" :title="__('New customer')">
    <form method="POST" action="{{ route('clientes.store') }}" class="modal-form">
        @csrf
        <input type="hidden" name="_modal" value="modal-novo-cliente">
        @include('clientes._form', ['p' => 'nc', 'cliente' => null])
        <div class="modal-foot">
            <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
            <button type="submit" class="btn">{{ __('Add customer') }}</button>
        </div>
    </form>
</x-modal>
@endsection
