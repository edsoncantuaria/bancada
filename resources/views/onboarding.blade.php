@extends('layouts.publico', ['title' => __('Set up your shop')])

@section('content')
<section class="painel">
    <h1>{{ __('Set up your shop') }}</h1>
    <p class="muted">{{ __('Add the workshop details to start issuing service orders.') }}</p>
    <form method="POST" action="{{ route('onboarding.store') }}">
        @csrf
        <div class="campo">
            <label for="nome">{{ __('Shop name') }}</label>
            <input id="nome" name="nome" type="text" class="input" value="{{ old('nome') }}" required>
        </div>
        @include('configuracoes._cnpj', ['rotulo' => __('CPF or CNPJ (optional)'), 'valor' => old('cnpj_cpf'), 'preencher' => 'nome'])
        <div class="grid-2">
            <div class="campo">
                <label for="telefone_whatsapp">WhatsApp</label>
                <input id="telefone_whatsapp" name="telefone_whatsapp" type="tel" class="input mono" data-mask="phone" placeholder="(11) 91234-5678" value="{{ old('telefone_whatsapp') }}">
            </div>
            <div class="campo">
                <label for="endereco">{{ __('Address') }}</label>
                <input id="endereco" name="endereco" type="text" class="input" value="{{ old('endereco') }}">
            </div>
        </div>
        <div class="campo">
            <label for="termo_entrada_padrao">{{ __('Default intake terms') }}</label>
            <textarea id="termo_entrada_padrao" name="termo_entrada_padrao" class="textarea" rows="3">{{ old('termo_entrada_padrao', __('I authorise the technical assessment of the device described above and understand that the quote comes before any repair.')) }}</textarea>
        </div>
        <div class="grid-2">
            <div class="campo">
                <label for="garantia_padrao_dias">{{ __('Default warranty (days)') }}</label>
                <input id="garantia_padrao_dias" name="garantia_padrao_dias" type="number" class="input mono" min="0" max="3650" value="{{ old('garantia_padrao_dias', 90) }}" required>
            </div>
            <div class="campo">
                <label for="validade_orcamento_dias">{{ __('Quote validity (days)') }}</label>
                <input id="validade_orcamento_dias" name="validade_orcamento_dias" type="number" class="input mono" min="1" max="90" value="{{ old('validade_orcamento_dias', 7) }}" required>
            </div>
        </div>
        <button type="submit" class="btn">{{ __('Create shop') }}</button>
    </form>
</section>
@endsection
