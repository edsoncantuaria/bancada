@extends('layouts.app', ['publicLayout' => true, 'landingLayout' => true])

@php
    use App\Domain\OS\StatusOS;

    $caminho = [
        [
            'chave' => StatusOS::RECEBIDO,
            'num' => '01',
            'nome' => 'Recebido',
            'selo' => '01 RECEBIDO',
            'texto' => 'Checklist de entrada, até 4 fotos e etiqueta 60×40 mm com QR.',
            'prova' => 'Etiqueta QR 60×40 · IMEI 358421098412301',
            'dias' => '0 dias',
            'valor' => 'A definir',
            'pagto' => 'Aguardando orçamento',
        ],
        [
            'chave' => StatusOS::EM_DIAGNOSTICO,
            'num' => '02',
            'nome' => 'Diagnóstico',
            'selo' => '02 DIAGNÓSTICO',
            'texto' => 'O técnico testa na bancada, registra o defeito e monta o orçamento.',
            'prova' => 'Laudo técnico obrigatório antes do envio',
            'dias' => '1 dia',
            'valor' => 'A definir',
            'pagto' => 'Aguardando orçamento',
        ],
        [
            'chave' => StatusOS::AGUARDANDO_APROVACAO,
            'num' => '03',
            'nome' => 'Aprovação',
            'selo' => '03 APROVAÇÃO',
            'texto' => 'O cliente abre o link no celular e aprova ou recusa em dois toques.',
            'prova' => 'Link público v1 · validade configurável',
            'dias' => '1 dia',
            'valor' => 'R$ 320,00',
            'pagto' => 'Pendente de aprovação',
        ],
        [
            'chave' => StatusOS::APROVADO,
            'num' => '04',
            'nome' => 'Aprovado',
            'selo' => '04 APROVADO',
            'texto' => 'Decisão registrada com versão, data e reserva automática da peça.',
            'prova' => 'Peça reservada · Entrada 50% ou 2–12×',
            'dias' => '2 dias',
            'valor' => 'R$ 320,00',
            'pagto' => 'Entrada R$ 160,00 · Pix',
        ],
        [
            'chave' => StatusOS::EM_CONSERTO,
            'num' => '05',
            'nome' => 'Conserto',
            'selo' => '05 EM CONSERTO',
            'texto' => 'A ficha entra na estação de reparo; o cliente acompanha ao vivo.',
            'prova' => 'Acompanhamento público sem notas internas',
            'dias' => '3 dias',
            'valor' => 'R$ 320,00',
            'pagto' => 'Pago R$ 160,00 · Falta R$ 160,00',
        ],
        [
            'chave' => StatusOS::PRONTO,
            'num' => '06',
            'nome' => 'Pronto',
            'selo' => '06 PRONTO',
            'texto' => 'Checklist de saída 6/6 conferido, baixa automática no estoque e aviso.',
            'prova' => '6/6 testes aprovados · baixa no estoque',
            'dias' => '3 dias',
            'valor' => 'R$ 320,00',
            'pagto' => 'Restante R$ 160,00 na retirada',
        ],
        [
            'chave' => StatusOS::ENTREGUE,
            'num' => '07',
            'nome' => 'Entregue',
            'selo' => '07 ENTREGUE',
            'texto' => 'Pagamento quitado à mão na ficha, termo de entrega com laudo e garantia.',
            'prova' => 'Quitado · Termo PDF + garantia 90 dias',
            'dias' => '4 dias',
            'valor' => 'R$ 320,00',
            'pagto' => 'Quitado · Recibo emitido',
        ],
    ];

    $transicoes = collect(StatusOS::transicoes())->flatten()->count();
    $numeros = [
        ['valor' => count($caminho), 'rotulo' => 'estações numeradas no trilho da ficha'],
        ['valor' => $transicoes, 'rotulo' => 'transições válidas na máquina de estados'],
        ['valor' => 4, 'rotulo' => 'PDFs: entrada, orçamento, termo e etiqueta QR'],
        ['valor' => 3, 'rotulo' => 'papéis: dono, atendente e técnico'],
    ];
@endphp

@section('content')
<div class="lp">
    <section class="lp-hero" aria-labelledby="lp-titulo">
        <div class="wrap">
            <div class="lp-hero-poster">
                <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>01 Recebido → 07 Entregue · Assistência técnica</span></p>
                <h1 id="lp-titulo" class="lp-title">Cada aparelho vira uma ficha.<br>A ficha só sai da bancada entregue.</h1>
                <div class="lp-hero-bar">
                    <p class="lp-lede">7 estações numeradas, aprovação por link no celular, estoque com baixa automática e pagamento registrado na ficha.</p>
                    <div class="lp-cta">
                        <a class="btn lp-btn-primary" href="{{ route('register') }}">Abrir a bancada</a>
                        <a class="btn lp-btn-ghost" href="{{ route('login') }}">Entrar</a>
                    </div>
                </div>
            </div>

            <div class="lp-bench" data-lp-bench aria-label="Demonstração interativa do caminho de uma ficha fictícia, da entrada à entrega">
                <div class="lp-bench-head">
                    <div class="lp-bench-meta">
                        <span class="lp-demo-tag">Demonstração fictícia</span>
                        <span class="lp-bench-os mono">OS-0001</span>
                        <span class="lp-bench-device">Samsung Galaxy A54 · Ana Souza</span>
                    </div>
                    <button type="button" class="lp-pause-btn" data-lp-pause aria-pressed="false">Pausar animação</button>
                </div>

                <div class="lp-rail" aria-hidden="true">
                    <div class="lp-rail-fill" data-lp-progress style="--trilho-pct: 14%"></div>
                </div>

                <ol class="lp-track" aria-label="7 estações da bancada">
                    @foreach ($caminho as $i => $etapa)
                        <li class="lp-slot" data-lp-slot="{{ $i }}">
                            <button type="button" class="lp-slot-btn" data-lp-slot-btn="{{ $i }}">
                                <span class="lp-slot-num" aria-hidden="true">{{ $etapa['num'] }}</span>
                                <span class="lp-slot-name">{{ $etapa['nome'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>

                <div class="lp-ticket-stage">
                    <article class="lp-ticket" data-lp-ticket aria-live="polite">
                        <span class="lp-ticket-hole" aria-hidden="true"></span>
                        <div class="lp-ticket-perf" aria-hidden="true"></div>

                        <div class="lp-ticket-top">
                            <div class="lp-ticket-id">
                                <span class="lp-ticket-code mono">OS-0001</span>
                                <span class="lp-ticket-sep" aria-hidden="true">/</span>
                                <span class="lp-ticket-model">Samsung Galaxy A54</span>
                                <span class="lp-ticket-imei mono">IMEI 358421098412301</span>
                            </div>
                            <span class="lp-stamp" data-lp-stamp data-stage="{{ $caminho[0]['chave'] }}">{{ $caminho[0]['selo'] }}</span>
                        </div>

                        <div class="lp-readout">
                            <div class="lp-readout-main">
                                <p class="lp-step-label mono">Estação <span data-lp-step-n>1</span> de {{ count($caminho) }} · <span data-lp-step-prova>{{ $caminho[0]['prova'] }}</span></p>
                                <p class="lp-readout-name" data-lp-step-name>{{ $caminho[0]['nome'] }}</p>
                                <p class="lp-readout-text" data-lp-step-text>{{ $caminho[0]['texto'] }}</p>
                            </div>
                            <dl class="lp-readout-vals">
                                <div>
                                    <dt>Na bancada</dt>
                                    <dd class="mono" data-lp-step-dias>{{ $caminho[0]['dias'] }}</dd>
                                </div>
                                <div>
                                    <dt>Orçamento</dt>
                                    <dd class="mono" data-lp-step-valor>{{ $caminho[0]['valor'] }}</dd>
                                </div>
                                <div>
                                    <dt>Pagamento</dt>
                                    <dd class="mono" data-lp-step-pagto>{{ $caminho[0]['pagto'] }}</dd>
                                </div>
                            </dl>
                        </div>
                    </article>
                </div>

                <script type="application/json" data-lp-steps>@json($caminho)</script>
            </div>
        </div>
    </section>

    <section class="lp-ruler-sec" aria-label="A Bancada em números do código">
        <div class="wrap">
            <div class="lp-numbers">
                @foreach ($numeros as $n)
                    <div class="lp-number lp-reveal">
                        <p class="lp-number-value" data-lp-count="{{ $n['valor'] }}">{{ $n['valor'] }}</p>
                        <p class="lp-number-label">{{ $n['rotulo'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="lp-stations" aria-labelledby="lp-estacoes-titulo">
        <div class="wrap">
            <header class="lp-sec-head lp-reveal">
                <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>Do balcão à garantia</span></p>
                <h2 id="lp-estacoes-titulo" class="lp-h2">Cada faixa do trilho tem prova na ficha.</h2>
            </header>

            <ol class="lp-bands">
                <li class="lp-band lp-reveal">
                    <div class="lp-band-num mono">01–02</div>
                    <div class="lp-band-copy">
                        <h3 class="lp-band-title">Entrada com IMEI e diagnóstico obrigatório
                            <span class="info">
                                <button type="button" class="info-btn lp-info-btn" aria-expanded="false" aria-label="Detalhes da entrada e diagnóstico">i</button>
                                <span class="popover" hidden>Abertura em 4 passos com até 4 fotos, histórico agrupado por IMEI/série, etiqueta 60×40 mm com QR e trava que exige diagnóstico técnico antes do envio do orçamento.</span>
                            </span>
                        </h3>
                        <p class="lp-band-line">O aparelho entra identificado com fotos e etiqueta QR; o orçamento só sai depois do laudo técnico.</p>
                    </div>
                    <div class="lp-band-proof mono">IMEI · 4 FOTOS · QR 60×40</div>
                </li>

                <li class="lp-band lp-band-featured lp-reveal" aria-labelledby="lp-aprovacao">
                    <div class="lp-band-num mono">03–04</div>
                    <div class="lp-band-copy">
                        <h3 id="lp-aprovacao" class="lp-band-title">Aprovação por link em dois toques</h3>
                        <p class="lp-band-line">Orçamento versionado no celular do cliente: editou um item, o link anterior perde validade sozinho.</p>
                    </div>
                    <div class="lp-slip" aria-label="Exemplo fictício de orçamento no celular do cliente">
                        <div class="lp-slip-head">
                            <span class="mono lp-slip-os">OS-0001 · DEMO</span>
                            <span class="lp-slip-badge mono">03 APROVAÇÃO</span>
                        </div>
                        <table class="lp-slip-tbl">
                            <caption class="sr-only">Itens do orçamento fictício de exemplo</caption>
                            <thead><tr><th scope="col">Item</th><th scope="col" class="num">Valor</th></tr></thead>
                            <tbody>
                                <tr><td>Troca de conector USB-C</td><td class="num mono">R$&nbsp;150,00</td></tr>
                                <tr><td>Bateria nova</td><td class="num mono">R$&nbsp;170,00</td></tr>
                            </tbody>
                            <tfoot><tr><th scope="row">Total · Garantia 90 dias</th><td class="num mono">R$&nbsp;320,00</td></tr></tfoot>
                        </table>
                        <div class="lp-slip-actions" aria-hidden="true">
                            <span class="lp-slip-btn-ok">Aprovar conserto</span>
                            <span class="lp-slip-btn-no">Recusar</span>
                        </div>
                    </div>
                </li>

                <li class="lp-band lp-reveal">
                    <div class="lp-band-num mono">05–06</div>
                    <div class="lp-band-copy">
                        <h3 class="lp-band-title">Conserto com estoque reservado e 6 testes finais
                            <span class="info">
                                <button type="button" class="info-btn lp-info-btn" aria-expanded="false" aria-label="Detalhes de peças e checklist de saída">i</button>
                                <span class="popover" hidden>A peça é reservada na aprovação e baixada automaticamente em 06 Pronto. O checklist de saída (6 testes) e o laudo travam a conclusão até tudo ser conferido.</span>
                            </span>
                        </h3>
                        <p class="lp-band-line">Peça reservada na aprovação, baixa automática em Pronto e trava de 6 testes de saída.</p>
                    </div>
                    <div class="lp-band-proof mono">ESTOQUE AUTO · 6/6 TESTES</div>
                </li>

                <li class="lp-band lp-band-featured lp-reveal">
                    <div class="lp-band-num mono">07</div>
                    <div class="lp-band-copy">
                        <h3 class="lp-band-title">Pagamento completo na ficha e termo de entrega</h3>
                        <p class="lp-band-line">À vista, entrada de 50%, parcelado 2–12× ou parcial à mão na ficha — entrega liberada com saldo zero.</p>
                    </div>
                    <div class="lp-pay-card" aria-label="Carimbos fictícios de pagamento na ficha OS-0013">
                        <div class="lp-pay-top mono">
                            <span>OS-0013 · DEMO FICTÍCIA</span>
                            <span>ENTRADA 50%</span>
                        </div>
                        <div class="lp-pay-stamps">
                            <div class="lp-pay-stamp is-paid">
                                <span class="mono lp-pay-k">ENTRADA PAGA · REC-0004</span>
                                <strong class="mono">R$ 100,00</strong>
                            </div>
                            <div class="lp-pay-stamp">
                                <span class="mono lp-pay-k">RESTANTE NA RETIRADA</span>
                                <strong class="mono">R$ 100,00</strong>
                            </div>
                            <div class="lp-pay-stamp">
                                <span class="mono lp-pay-k">TOTAL DA FICHA</span>
                                <strong class="mono">R$ 200,00</strong>
                            </div>
                        </div>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section class="lp-roles" aria-labelledby="lp-papeis">
        <div class="wrap">
            <header class="lp-sec-head lp-reveal">
                <p class="lp-kicker"><span class="lp-kicker-dot" aria-hidden="true"></span><span>Quem opera a bancada</span></p>
                <h2 id="lp-papeis" class="lp-h2">Cada papel vê só o que precisa.</h2>
            </header>
            <dl class="lp-role-rows">
                <div class="lp-role-row lp-reveal">
                    <dt><span class="mono lp-role-tag">01 · 07</span> Atendente</dt>
                    <dd>Abre a ficha em 4 passos, imprime etiqueta QR, recebe no balcão e entrega com termo.</dd>
                </div>
                <div class="lp-role-row lp-reveal">
                    <dt><span class="mono lp-role-tag">02 · 06</span> Técnico</dt>
                    <dd>Registra diagnóstico, monta orçamento, confere os 6 testes finais e move a ficha — sem acesso ao financeiro.</dd>
                </div>
                <div class="lp-role-row lp-reveal">
                    <dt><span class="mono lp-role-tag">GESTÃO</span> Dono</dt>
                    <dd>Acompanha receita, a receber, tempo por técnico, taxa de aprovação, estoque e exportação CSV.</dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="lp-limits" aria-labelledby="lp-limites">
        <div class="wrap">
            <div class="lp-scope-sheet lp-reveal">
                <div class="lp-scope-head">
                    <div>
                        <p class="lp-scope-eyebrow mono">Escopo honesto</p>
                        <h2 id="lp-limites" class="lp-scope-title">O que a Bancada faz — e o que não faz.</h2>
                    </div>
                    <a class="btn lp-btn-primary" href="{{ route('register') }}">Abrir a bancada</a>
                </div>
                <div class="lp-scope-cols">
                    <div>
                        <h3 class="lp-scope-h3 mono">Faz na bancada</h3>
                        <ul class="lp-scope-list">
                            <li><span class="lp-mark lp-mark-yes" aria-hidden="true">+</span><span>Trilho de 7 estações com linha do tempo auditável.</span></li>
                            <li><span class="lp-mark lp-mark-yes" aria-hidden="true">+</span><span>Estoque de peças com reserva e baixa automática em Pronto.</span></li>
                            <li><span class="lp-mark lp-mark-yes" aria-hidden="true">+</span><span>Histórico do aparelho agrupado por IMEI ou número de série.</span></li>
                            <li><span class="lp-mark lp-mark-yes" aria-hidden="true">+</span><span>PDFs prontos, recibo por pagamento, etiqueta 60×40 mm com QR e CSV.</span></li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="lp-scope-h3 mono">Fora de escopo</h3>
                        <ul class="lp-scope-list">
                            <li><span class="lp-mark lp-mark-no" aria-hidden="true">&times;</span><span>Não emite nota fiscal nem fala com prefeitura ou SEFAZ.</span></li>
                            <li><span class="lp-mark lp-mark-no" aria-hidden="true">&times;</span><span>Não cobra online: o pagamento é registrado à mão na ficha.</span></li>
                            <li><span class="lp-mark lp-mark-no" aria-hidden="true">&times;</span><span>Não guarda a senha do aparelho: só registra se foi informada.</span></li>
                            <li><span class="lp-mark lp-mark-no" aria-hidden="true">&times;</span><span>Não integra com ERP nem promete sincronização externa.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
