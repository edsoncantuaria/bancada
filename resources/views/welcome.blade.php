@extends('layouts.app')

@section('content')
<div class="container-page">
    <section class="hero-grid" style="padding: 48px 0 24px;">
        <div>
            <p class="eyebrow">Ordens de serviço para assistência técnica</p>
            <h1 class="page-title" style="font-size: clamp(2rem, 5vw, 3.4rem); max-width: 760px;">A ficha da bancada,<br>do balcão à entrega.</h1>
            <p class="muted" style="font-size: 1.05rem; max-width: 620px; margin-top: 16px;">
                Receba o aparelho, registre o estado, envie o orçamento por link, acompanhe o conserto e entregue com termo e garantia. Tudo em português, no seu navegador.
            </p>
            <div class="cluster" style="margin-top: 24px;">
                <a class="btn btn-primary" href="{{ route('register') }}">Criar minha conta</a>
                <a class="btn btn-secondary" href="{{ route('login') }}">Entrar</a>
            </div>
        </div>
        <div class="ficha ficha-pad faixa-status faixa-em_conserto" aria-label="Exemplo de ficha de ordem de serviço">
            <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
                <div>
                    <p class="eyebrow" style="margin-bottom:4px;">Ficha de bancada</p>
                    <p class="mono" style="font-size:1.4rem; margin:0; font-weight:500;">OS-0001</p>
                </div>
                <span class="stamp stamp-em_conserto">Em conserto</span>
            </div>
            <hr class="picote">
            <p style="margin:0 0 4px; font-family: var(--font-display); font-weight:600; font-size:1.1rem;">Celular · Samsung Galaxy A54</p>
            <p class="muted" style="margin:0; font-size:0.9rem;">Tela não acende após queda.</p>
            <div style="display:flex; gap:16px; margin-top:16px; flex-wrap:wrap;">
                <div>
                    <p class="eyebrow" style="margin-bottom:2px;">Na bancada</p>
                    <p class="mono valor" style="margin:0;">2&nbsp;dias</p>
                </div>
                <div>
                    <p class="eyebrow" style="margin-bottom:2px;">Orçamento</p>
                    <p class="mono valor" style="margin:0;">R$&nbsp;320,00</p>
                </div>
                <div>
                    <p class="eyebrow" style="margin-bottom:2px;">Prioridade</p>
                    <p style="margin:0; font-size:0.9rem;">Normal</p>
                </div>
            </div>
        </div>
    </section>

    <hr class="picote">

    <section style="padding: 20px 0;">
        <p class="eyebrow">O ciclo da OS</p>
        <h2 class="section-title" style="font-size:1.6rem;">Da entrada à entrega, sem perder o fio.</h2>
        <div x-data="{ etapa: 0, etapas: [
            { nome: 'Entrada', desc: 'Cadastre o cliente, o aparelho e o checklist de estado. Gere o comprovante de entrada com assinatura.', status: 'recebido' },
            { nome: 'Orçamento', desc: 'Monte o orçamento, envie o link pelo WhatsApp e receba a aprovação no celular do cliente.', status: 'aguardando_aprovacao' },
            { nome: 'Conserto', desc: 'Acompanhe o status na bancada, do diagnóstico ao pronto para retirada.', status: 'em_conserto' },
            { nome: 'Entrega', desc: 'Registre o pagamento, entregue com termo e garantia calculada.', status: 'entregue' }
        ]}" class="ficha ficha-pad" style="margin-top:16px;">
            <div class="cluster" role="tablist" aria-label="Etapas do ciclo" style="margin-bottom:16px;">
                <template x-for="(item, i) in etapas" :key="i">
                    <button type="button" role="tab" :aria-selected="etapa === i" :class="etapa === i ? 'btn btn-primary btn-sm' : 'btn btn-secondary btn-sm'" @click="etapa = i" x-text="(i+1) + '. ' + item.nome"></button>
                </template>
            </div>
            <div style="min-height: 90px;">
                <p class="eyebrow" x-text="'Etapa ' + (etapa+1)"></p>
                <p style="font-family: var(--font-display); font-size:1.3rem; margin:0 0 8px;" x-text="etapas[etapa].nome"></p>
                <p class="muted" style="margin:0; max-width: 680px;" x-text="etapas[etapa].desc"></p>
            </div>
            <div style="margin-top:16px; display:flex; gap:8px;">
                <template x-for="(item, i) in etapas" :key="'dot-'+i">
                    <span :style="'height:4px; flex:1; border-radius:2px; background:' + (i <= etapa ? 'var(--copper)' : 'var(--hairline)')" aria-hidden="true"></span>
                </template>
            </div>
        </div>
    </section>

    <section style="padding: 24px 0;">
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
            <div class="ficha ficha-pad">
                <p class="eyebrow">Entrada</p>
                <h3 class="section-title">Checklist de estado</h3>
                <p class="muted" style="margin:0;">Tela, riscos, oxidação, acessórios e fotos. O que entrou fica registrado.</p>
            </div>
            <div class="ficha ficha-pad">
                <p class="eyebrow">Aprovação</p>
                <h3 class="section-title">Link pelo WhatsApp</h3>
                <p class="muted" style="margin:0;">O cliente aprova ou recusa no celular, sem precisar instalar nada.</p>
            </div>
            <div class="ficha ficha-pad">
                <p class="eyebrow">Entrega</p>
                <h3 class="section-title">Termo e garantia</h3>
                <p class="muted" style="margin:0;">Recibo, termo de entrega e garantia com data calculada. Etiqueta com QR.</p>
            </div>
        </div>
    </section>

    <section style="padding: 8px 0 40px;">
        <div class="ficha ficha-pad" style="background: transparent;">
            <p class="eyebrow">O que a Bancada não faz</p>
            <h2 class="section-title">Limites claros</h2>
            <ul style="margin:0; padding-left: 18px; color: var(--ink-muted); line-height: 1.8;">
                <li>Não emite nota fiscal.</li>
                <li>Não cobra online.</li>
                <li>Não integra com ERP.</li>
            </ul>
            <p class="muted" style="margin-top:12px; margin-bottom:0;">Feita para assistência técnica de celular, informática, eletrodomésticos e oficinas leves.</p>
        </div>
    </section>
</div>
@endsection
