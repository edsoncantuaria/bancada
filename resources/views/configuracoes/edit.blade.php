@extends('layouts.app', ['title' => __('Shop settings')])

@section('content')
<div class="page-head"><h1>{{ __('Shop settings') }}</h1></div>

@php $aba = $errors->hasAny(['termo_entrada_padrao', 'garantia_padrao_dias', 'validade_orcamento_dias']) ? 'regras' : 'loja'; @endphp
<form method="POST" action="{{ route('configuracoes.update') }}" class="form-largo" data-tabs>
    @csrf
    @method('PUT')
    <div class="abas" role="tablist" aria-label="{{ __('Shop settings') }}">
        <button type="button" role="tab" id="aba-loja" aria-controls="painel-loja" data-tab="loja" aria-selected="{{ $aba === 'loja' ? 'true' : 'false' }}">{{ __('Shop details') }}</button>
        <button type="button" role="tab" id="aba-regras" aria-controls="painel-regras" data-tab="regras" aria-selected="{{ $aba === 'regras' ? 'true' : 'false' }}">{{ __('Warranty and quotes') }}</button>
    </div>

    <div id="painel-loja" role="tabpanel" aria-labelledby="aba-loja" data-panel="loja" class="painel {{ $aba === 'loja' ? 'is-active' : '' }}">
        <div class="campo">
            <label for="nome">{{ __('Shop name') }}</label>
            <input id="nome" name="nome" type="text" class="input" value="{{ old('nome', $loja->nome) }}" required>
        </div>
        @include('configuracoes._cnpj', ['rotulo' => __('CPF or CNPJ'), 'valor' => old('cnpj_cpf', $loja->cnpj_cpf)])
        <div class="grid-2">
            <div class="campo">
                <label for="telefone_whatsapp">WhatsApp</label>
                <input id="telefone_whatsapp" name="telefone_whatsapp" type="tel" class="input mono" data-mask="phone" placeholder="(11) 91234-5678" value="{{ old('telefone_whatsapp', \App\Support\Formato::telefone($loja->telefone_whatsapp)) }}">
            </div>
            <div class="campo">
                <label for="endereco">{{ __('Address') }}</label>
                <input id="endereco" name="endereco" type="text" class="input" value="{{ old('endereco', $loja->endereco) }}">
            </div>
        </div>
    </div>

    <div id="painel-regras" role="tabpanel" aria-labelledby="aba-regras" data-panel="regras" class="painel {{ $aba === 'regras' ? 'is-active' : '' }}">
        <div class="campo">
            <label for="termo_entrada_padrao">{{ __('Default intake terms') }}</label>
            <textarea id="termo_entrada_padrao" name="termo_entrada_padrao" class="textarea" rows="4">{{ old('termo_entrada_padrao', $loja->termo_entrada_padrao) }}</textarea>
        </div>
        <div class="grid-2">
            <div class="campo">
                <label for="garantia_padrao_dias">{{ __('Default warranty (days)') }}</label>
                <input id="garantia_padrao_dias" name="garantia_padrao_dias" type="number" class="input mono" min="0" max="3650" value="{{ old('garantia_padrao_dias', $loja->garantia_padrao_dias) }}" required>
            </div>
            <div class="campo">
                <label for="validade_orcamento_dias">{{ __('Quote validity (days)') }}</label>
                <input id="validade_orcamento_dias" name="validade_orcamento_dias" type="number" class="input mono" min="1" max="90" value="{{ old('validade_orcamento_dias', $loja->validade_orcamento_dias) }}" required>
            </div>
        </div>
    </div>

    <button type="submit" class="btn">{{ __('Save settings') }}</button>
</form>
@endsection
