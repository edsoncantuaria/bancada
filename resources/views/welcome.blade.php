@extends('layouts.app', ['publicLayout' => true])

@php
    use App\Domain\OS\StatusOS;

    $caminho = [
        ['chave' => StatusOS::RECEBIDO, 'num' => '01', 'nome' => 'Recebido', 'texto' => 'Checklist de entrada, até 4 fotos e etiqueta 60×40 mm com QR.', 'dias' => '0 dias', 'valor' => 'A definir'],
        ['chave' => StatusOS::EM_DIAGNOSTICO, 'num' => '02', 'nome' => 'Diagnóstico', 'texto' => 'O técnico testa na bancada, registra o defeito e monta o orçamento.', 'dias' => '1 dia', 'valor' => 'A definir'],
        ['chave' => StatusOS::AGUARDANDO_APROVACAO, 'num' => '03', 'nome' => 'Aprovação', 'texto' => 'O cliente abre o link no celular e aprova ou recusa em dois toques.', 'dias' => '1 dia', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::APROVADO, 'num' => '04', 'nome' => 'Aprovado', 'texto' => 'Decisão registrada com versão, data e reserva automática da peça.', 'dias' => '2 dias', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::EM_CONSERTO, 'num' => '05', 'nome' => 'Conserto', 'texto' => 'A ficha entra na estação de reparo; o cliente acompanha ao vivo.', 'dias' => '3 dias', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::PRONTO, 'num' => '06', 'nome' => 'Pronto', 'texto' => 'Checklist de saída 6/6 conferido, baixa automática no estoque e aviso.', 'dias' => '3 dias', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::ENTREGUE, 'num' => '07', 'nome' => 'Entregue', 'texto' => 'Pagamento registrado à mão, termo de entrega com laudo e garantia.', 'dias' => '4 dias', 'valor' => 'R$ 320,00'],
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
<div class="lp wrap">
    <section class="lp-hero" aria-labelledby="lp-titulo">
        <div class="lp-hero-text">
            <p class="eyebrow">Ficha de oficina · Ordens de serviço</p>
            <h1 id="lp-titulo" class="lp-title">Cada aparelho vira uma ficha.<br>A ficha só sai da bancada entregue.</h1>
            <p class="lp-lede">7 estações numeradas, orçamento aprovado no celular, estoque de peças com baixa automática e acompanhamento público ao vivo.</p>
            <div class="cluster lp-cta">
                <a class="btn" href="{{ route('register') }}">Criar minha conta</a>
                <a class="btn btn-sec" href="{{ route('login') }}">Entrar</a>
            </div>
            <p class="lp-fine">Sem nota fiscal, sem cobrança online, sem ERP — foco total na ordem de serviço.</p>
        </div>

        <div class="lp-bench" data-lp-bench aria-label="Demonstração do caminho de uma ficha, da entrada à entrega">
            <div class="lp-bench-head">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <span class="os-codigo">OS-0001</span>
                    <span class="muted" style="font-size:14px">Samsung Galaxy A54</span>
                </div>
                <button type="button" class="btn btn-sec btn-sm" data-lp-pause aria-pressed="false">Pausar animação</button>
            </div>
            <div class="trilho-progresso" aria-hidden="true">
                <div class="trilho-progresso-fill" data-lp-progress style="--trilho-pct: 14%"></div>
            </div>
            <ol class="lp-track">
                @foreach ($caminho as $i => $etapa)
                    <li class="lp-slot" data-lp-slot="{{ $i }}">
                        <span class="lp-slot-num" aria-hidden="true">{{ $etapa['num'] }}</span>
                        <span class="lp-slot-name">{{ $etapa['nome'] }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="lp-readout" aria-live="polite">
                <div>
                    <p class="eyebrow">Estação <span data-lp-step-n>1</span> de {{ count($caminho) }}</p>
                    <p class="lp-readout-name" data-lp-step-name>{{ $caminho[0]['nome'] }}</p>
                    <p class="lp-readout-text" data-lp-step-text>{{ $caminho[0]['texto'] }}</p>
                </div>
                <dl class="lp-readout-vals">
                    <div><dt>Na bancada</dt><dd class="mono" data-lp-step-dias>{{ $caminho[0]['dias'] }}</dd></div>
                    <div><dt>Orçamento</dt><dd class="mono" data-lp-step-valor>{{ $caminho[0]['valor'] }}</dd></div>
                </dl>
            </div>
            <script type="application/json" data-lp-steps>@json($caminho)</script>
        </div>
    </section>

    <section class="lp-numbers" aria-label="A Bancada em números">
        @foreach ($numeros as $n)
            <div class="lp-number lp-reveal">
                <p class="lp-number-value" data-lp-count="{{ $n['valor'] }}">{{ $n['valor'] }}</p>
                <p class="lp-number-label">{{ $n['rotulo'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="lp-split" aria-labelledby="lp-aprovacao">
        <div class="lp-reveal">
            <p class="eyebrow">Aprovação no celular</p>
            <h2 id="lp-aprovacao" class="section-title">O cliente decide sem ligar para a oficina.</h2>
            <p class="lp-lede">Orçamento versionado por link: se você editar um item enviado, o link antigo perde validade automaticamente.</p>
            <ul class="lista-limpa">
                <li><span class="marc marc-sim" aria-hidden="true">+</span><span>Link público longo e aleatório com validade configurável.</span></li>
                <li><span class="marc marc-sim" aria-hidden="true">+</span><span>Acompanhamento ao vivo das 7 estações sem expor notas internas.</span></li>
                <li><span class="marc marc-sim" aria-hidden="true">+</span><span>Checklist de saída (6 testes) travando a etapa 06 Pronto.</span></li>
            </ul>
        </div>
        <div class="lp-receipt lp-reveal" aria-label="Exemplo de orçamento no celular do cliente">
            <div class="ficha-topo">
                <span class="os-codigo">OS-0001</span>
                <span class="selo st-aguardando_aprovacao">03 Aprovação</span>
            </div>
            <table>
                <caption class="sr-only">Itens do orçamento de exemplo</caption>
                <thead><tr><th scope="col">Item</th><th scope="col" class="num">Valor</th></tr></thead>
                <tbody>
                    <tr><td>Troca de conector USB-C</td><td class="num mono">R$&nbsp;150,00</td></tr>
                    <tr><td>Bateria nova</td><td class="num mono">R$&nbsp;170,00</td></tr>
                </tbody>
                <tfoot><tr><th scope="row">Total</th><td class="num mono">R$&nbsp;320,00</td></tr></tfoot>
            </table>
            <p class="lp-receipt-note">Garantia: 90 dias sobre o serviço executado.</p>
            <div class="lp-receipt-actions" aria-hidden="true">
                <span class="btn btn-sm">Aprovar conserto</span>
                <span class="btn btn-sec btn-sm">Recusar</span>
            </div>
        </div>
    </section>

    <section class="lp-roles" aria-labelledby="lp-papeis">
        <p class="eyebrow lp-reveal">Quem faz o quê</p>
        <h2 id="lp-papeis" class="section-title lp-reveal">Cada pessoa da bancada vê o que precisa.</h2>
        <div class="lp-grid-3">
            <div class="ficha lp-reveal"><h3 class="lp-h3">Atendente</h3><p>Abre a OS em 4 passos, anexa fotos, imprime comprovante/etiqueta e registra a entrega.</p></div>
            <div class="ficha lp-reveal"><h3 class="lp-h3">Técnico</h3><p>Diagnostica, monta orçamento, confere os 6 testes finais e move a ficha pelo trilho.</p></div>
            <div class="ficha lp-reveal"><h3 class="lp-h3">Dono</h3><p>Acompanha receita, ticket médio, taxa de aprovação, tempo por técnico e estoque.</p></div>
        </div>
    </section>

    <section class="lp-limits lp-reveal" aria-labelledby="lp-limites">
        <p class="eyebrow">Escopo honesto</p>
        <h2 id="lp-limites" class="section-title">O que a Bancada faz — e o que não faz.</h2>
        <div class="faz-grid">
            <div class="ficha">
                <h3 class="lp-h3">O que faz</h3>
                <ul class="lista-limpa">
                    <li><span class="marc marc-sim" aria-hidden="true">+</span><span>Trilho de 7 estações com linha do tempo auditável.</span></li>
                    <li><span class="marc marc-sim" aria-hidden="true">+</span><span>Estoque de peças com reserva e baixa automática em Pronto.</span></li>
                    <li><span class="marc marc-sim" aria-hidden="true">+</span><span>Histórico do aparelho agrupado por IMEI ou número de série.</span></li>
                    <li><span class="marc marc-sim" aria-hidden="true">+</span><span>PDFs prontos, etiqueta 60×40 mm com QR e CSV do dono.</span></li>
                </ul>
            </div>
            <div class="ficha">
                <h3 class="lp-h3">O que não faz</h3>
                <ul class="lista-limpa">
                    <li><span class="marc marc-nao" aria-hidden="true">&times;</span><span>Não emite nota fiscal nem fala com prefeitura ou SEFAZ.</span></li>
                    <li><span class="marc marc-nao" aria-hidden="true">&times;</span><span>Não cobra online: o pagamento é registrado à mão na entrega.</span></li>
                    <li><span class="marc marc-nao" aria-hidden="true">&times;</span><span>Não guarda a senha do aparelho: só registra se foi informada.</span></li>
                    <li><span class="marc marc-nao" aria-hidden="true">&times;</span><span>Não integra com ERP nem promete sincronização externa.</span></li>
                </ul>
            </div>
        </div>
        <div class="cluster lp-cta"><a class="btn" href="{{ route('register') }}">Criar minha conta</a></div>
    </section>
</div>
@endsection
