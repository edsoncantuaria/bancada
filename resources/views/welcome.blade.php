@extends('layouts.app', ['publicLayout' => true, 'landingLayout' => true])

@php
    $etapas = [
        ['nome' => 'Recebido', 'texto' => 'Checklist de entrada, fotos e etiqueta com QR.'],
        ['nome' => 'Diagnóstico', 'texto' => 'Laudo técnico antes de qualquer orçamento.'],
        ['nome' => 'Aprovação', 'texto' => 'Cliente aprova ou recusa por link no celular.'],
        ['nome' => 'Aprovado', 'texto' => 'Peça reservada e plano de pagamento definido.'],
        ['nome' => 'Conserto', 'texto' => 'Reparo com acompanhamento público ao vivo.'],
        ['nome' => 'Pronto', 'texto' => 'Testes finais conferidos e baixa no estoque.'],
        ['nome' => 'Entregue', 'texto' => 'Saldo quitado, termo de entrega e garantia.'],
    ];
@endphp

@section('content')
<div class="lp">
    <section class="lp-hero" aria-labelledby="lp-titulo">
        <div class="wrap">
            <div class="lp-hero-grid">
                <div>
                    <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>Assistência técnica · Ordens de serviço</span></p>
                    <h1 id="lp-titulo" class="lp-title">Cada aparelho entra com registro. Sai entregue, com garantia.</h1>
                    <p class="lp-lede">Entrada identificada por IMEI, diagnóstico obrigatório, orçamento aprovado por link no celular, peça com baixa automática e pagamento registrado na ordem — do balcão à retirada.</p>
                    <div class="lp-cta">
                        <a class="btn lp-btn-primary" href="{{ route('register') }}">Criar conta da assistência</a>
                        <a class="btn lp-btn-ghost" href="{{ route('login') }}">Entrar</a>
                    </div>
                </div>
                <figure class="lp-hero-foto">
                    <img src="/images/placa-celular.jpg" alt="Placa principal de celular aberta sobre fundo claro, com componentes e conectores visíveis" width="900" height="1350" fetchpriority="high">
                    <figcaption>Foto: Raimond Spekking, CC BY-SA 4.0, via Wikimedia Commons.</figcaption>
                </figure>
            </div>

            <div class="lp-etapas" aria-label="Etapas do conserto">
                <ol class="lp-etapas-lista">
                    @foreach ($etapas as $etapa)
                        <li class="lp-etapa" data-lp-etapa>
                            <span class="lp-etapa-nome">{{ $etapa['nome'] }}</span>
                            <span class="lp-etapa-texto">{{ $etapa['texto'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section class="lp-sec" aria-labelledby="lp-ciclo">
        <div class="wrap">
            <header class="lp-reveal">
                <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>Do balcão à garantia</span></p>
                <h2 id="lp-ciclo" class="lp-h2">Aprovação e pagamento sem papel solto.</h2>
                <p class="lp-sec-lede">O orçamento é versionado: editou um item, o link anterior perde validade. O pagamento é registrado na ordem, com saldo ao vivo e recibo em PDF a cada parcela.</p>
            </header>

            <div class="lp-duo">
                <article class="lp-cartao lp-reveal">
                    <h3><x-icon name="smartphone" /> Aprovação por link</h3>
                    <p>O cliente abre o link no celular, confere itens e total e decide em dois toques. A decisão fica registrada com versão e data; a peça é reservada na aprovação.</p>
                    <div class="lp-slip" aria-label="Exemplo fictício de orçamento no celular do cliente">
                        <div class="lp-slip-head">
                            <span class="mono">OS-0001 · Exemplo fictício</span>
                            <span class="lp-slip-badge">Aguardando aprovação</span>
                        </div>
                        <table class="lp-slip-tbl">
                            <caption class="sr-only">Itens do orçamento fictício de exemplo</caption>
                            <thead><tr><th scope="col">Item</th><th scope="col" class="num">Valor</th></tr></thead>
                            <tbody>
                                <tr><td>Troca de conector USB-C</td><td class="num">R$&nbsp;150,00</td></tr>
                                <tr><td>Bateria nova</td><td class="num">R$&nbsp;170,00</td></tr>
                            </tbody>
                            <tfoot><tr><th scope="row">Total · Garantia de 90 dias</th><td class="num">R$&nbsp;320,00</td></tr></tfoot>
                        </table>
                        <div class="lp-slip-actions" aria-hidden="true">
                            <span class="lp-slip-btn-ok">Aprovar conserto</span>
                            <span class="lp-slip-btn-no">Recusar</span>
                        </div>
                    </div>
                </article>

                <article class="lp-cartao lp-reveal">
                    <h3><x-icon name="receipt-text" /> Pagamento na ordem</h3>
                    <p>À vista, entrada com restante na retirada, parcelado ou parcial: o plano soma exato ao total, o saldo aparece ao vivo e a entrega só libera com saldo zero.</p>
                    <div class="lp-pay-card" aria-label="Exemplo fictício de pagamentos de uma ordem">
                        <div class="lp-pay-top">
                            <span class="mono">OS-0013 · Exemplo fictício</span>
                            <span>Entrada de 50%</span>
                        </div>
                        <div class="lp-pay-stamps">
                            <div class="lp-pay-stamp is-paid">
                                <span>Entrada paga · Recibo REC-0004</span>
                                <strong>R$&nbsp;100,00</strong>
                            </div>
                            <div class="lp-pay-stamp">
                                <span>Restante na retirada</span>
                                <strong>R$&nbsp;100,00</strong>
                            </div>
                            <div class="lp-pay-stamp">
                                <span>Total da ordem</span>
                                <strong>R$&nbsp;200,00</strong>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="lp-sec" aria-labelledby="lp-papeis">
        <div class="wrap">
            <header class="lp-reveal">
                <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>Equipe</span></p>
                <h2 id="lp-papeis" class="lp-h2">Cada papel vê só o que precisa.</h2>
            </header>
            <div class="lp-papeis">
                <article class="lp-papel lp-reveal">
                    <h3><x-icon name="inbox" /> Atendente</h3>
                    <p>Abre a ordem com fotos e etiqueta QR, recebe no balcão e entrega com termo assinado.</p>
                </article>
                <article class="lp-papel lp-reveal">
                    <h3><x-icon name="wrench" /> Técnico</h3>
                    <p>Registra diagnóstico, monta o orçamento e confere os testes finais — sem acesso ao financeiro.</p>
                </article>
                <article class="lp-papel lp-reveal">
                    <h3><x-icon name="chart-column" /> Dono</h3>
                    <p>Acompanha receita, valores a receber, tempo por técnico, taxa de aprovação e estoque, com exportação em CSV.</p>
                </article>
            </div>
        </div>
    </section>

    <section aria-labelledby="lp-limites">
        <div class="wrap">
            <div class="lp-limites lp-reveal">
                <div class="lp-limites-head">
                    <div>
                        <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>Escopo honesto</span></p>
                        <h2 id="lp-limites" class="lp-h2">O que o sistema faz — e o que não faz.</h2>
                    </div>
                    <a class="btn lp-btn-primary" href="{{ route('register') }}">Criar conta da assistência</a>
                </div>
                <div class="lp-limites-cols">
                    <div>
                        <h3>Faz</h3>
                        <ul class="ok">
                            <li><x-icon name="check" /><span>Etapas do conserto com linha do tempo auditável.</span></li>
                            <li><x-icon name="check" /><span>Estoque de peças com reserva e baixa automática.</span></li>
                            <li><x-icon name="check" /><span>Histórico do aparelho agrupado por IMEI ou número de série.</span></li>
                            <li><x-icon name="check" /><span>Documentos em PDF, recibo por pagamento, etiqueta com QR e CSV.</span></li>
                        </ul>
                    </div>
                    <div>
                        <h3>Fora de escopo</h3>
                        <ul class="nao">
                            <li><x-icon name="x" /><span>Não emite nota fiscal nem fala com prefeitura ou SEFAZ.</span></li>
                            <li><x-icon name="x" /><span>Não cobra online: o pagamento é registrado na ordem, no balcão.</span></li>
                            <li><x-icon name="x" /><span>Não guarda a senha do aparelho: só registra se foi informada.</span></li>
                            <li><x-icon name="x" /><span>Não integra com ERP nem promete sincronização externa.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
