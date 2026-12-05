@extends('layouts.app')
@section('content')
<div class="container-page">
    <div class="page-header">
        <div>
            <p class="eyebrow">Primeiros passos</p>
            <h1 class="page-title">Configure sua assistência</h1>
            <p class="muted" style="margin:8px 0 0;">Cadastre sua assistência para começar a usar a Bancada.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('onboarding.store') }}" class="ficha ficha-pad stack">
        @csrf
        <div class="field" style="margin:0;">
            <label for="nome">Nome da loja / assistência</label>
            <input id="nome" name="nome" type="text" value="{{ old('nome') }}" required>
        </div>

        <div class="field" style="margin:0;">
            <label for="cnpj_cpf">CPF ou CNPJ (opcional)</label>
            <div class="input-row">
                <input id="cnpj_cpf" name="cnpj_cpf" type="text" value="{{ old('cnpj_cpf') }}">
                <button type="button" id="buscar-cnpj" class="btn btn-secondary">Buscar CNPJ</button>
            </div>
            <p id="cnpj-status" role="status" aria-live="polite" class="field-hint"></p>
        </div>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
            <div class="field" style="margin:0;">
                <label for="telefone_whatsapp">WhatsApp</label>
                <input id="telefone_whatsapp" name="telefone_whatsapp" type="text" value="{{ old('telefone_whatsapp') }}">
            </div>
            <div class="field" style="margin:0;">
                <label for="endereco">Endereço</label>
                <input id="endereco" name="endereco" type="text" value="{{ old('endereco') }}">
            </div>
        </div>

        <div class="field" style="margin:0;">
            <label for="termo_entrada_padrao">Termo de entrada padrão</label>
            <textarea id="termo_entrada_padrao" name="termo_entrada_padrao" rows="4">{{ old('termo_entrada_padrao', 'Autorizo a avaliação técnica do aparelho descrito acima. Estou ciente de que o orçamento será informado antes do conserto.') }}</textarea>
        </div>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
            <div class="field" style="margin:0;">
                <label for="garantia_padrao_dias">Garantia padrão (dias)</label>
                <input id="garantia_padrao_dias" name="garantia_padrao_dias" type="number" min="0" max="3650" value="{{ old('garantia_padrao_dias', 90) }}" required>
            </div>
            <div class="field" style="margin:0;">
                <label for="validade_orcamento_dias">Validade do orçamento (dias)</label>
                <input id="validade_orcamento_dias" name="validade_orcamento_dias" type="number" min="1" max="90" value="{{ old('validade_orcamento_dias', 7) }}" required>
            </div>
        </div>

        <div>
            <button type="submit" class="btn btn-primary">Criar minha loja</button>
        </div>
    </form>
</div>
<script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('buscar-cnpj');
    if (!btn) return;
    btn.addEventListener('click', async function () {
        const cnpj = document.getElementById('cnpj_cpf').value;
        const status = document.getElementById('cnpj-status');
        status.textContent = 'Consultando...';
        try {
            const res = await fetch('/consulta/cnpj/' + encodeURIComponent(cnpj), { headers: { 'Accept': 'application/json' }});
            const data = await res.json();
            if (!res.ok) { status.textContent = data.message || 'Não foi possível consultar.'; return; }
            const nome = document.getElementById('nome');
            if (nome && !nome.value) nome.value = data.nome_fantasia || data.razao_social || '';
            status.textContent = 'Dados encontrados: ' + (data.razao_social || '') + (data.situacao ? ' (' + data.situacao + ')' : '');
        } catch (e) { status.textContent = 'Não foi possível consultar. Preencha manualmente.'; }
    });
});
</script>
@endsection
