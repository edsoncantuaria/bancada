@extends('layouts.app')

@php
    use App\Domain\OS\StatusOS;
    use App\Models\User;

    $caminho = [
        ['chave' => StatusOS::RECEBIDO, 'nome' => 'Recebido', 'texto' => 'O aparelho entra com checklist de estado, fotos e o comprovante assinado.', 'dias' => '0 dias', 'valor' => '—'],
        ['chave' => StatusOS::EM_DIAGNOSTICO, 'nome' => 'Diagnóstico', 'texto' => 'O técnico testa, registra o defeito e monta o orçamento por itens.', 'dias' => '1 dia', 'valor' => '—'],
        ['chave' => StatusOS::AGUARDANDO_APROVACAO, 'nome' => 'Aprovação', 'texto' => 'O cliente recebe o link, vê o orçamento no celular e decide.', 'dias' => '1 dia', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::APROVADO, 'nome' => 'Aprovado', 'texto' => 'A aprovação fica registrada com data, versão do orçamento e origem.', 'dias' => '2 dias', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::EM_CONSERTO, 'nome' => 'Conserto', 'texto' => 'A ficha anda para a caixa do conserto; qualquer um da equipe vê onde ela está.', 'dias' => '3 dias', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::PRONTO, 'nome' => 'Pronto', 'texto' => 'Aviso ao cliente pelo WhatsApp com a mensagem já montada.', 'dias' => '3 dias', 'valor' => 'R$ 320,00'],
        ['chave' => StatusOS::ENTREGUE, 'nome' => 'Entregue', 'texto' => 'Pagamento registrado, termo de entrega e garantia com data calculada.', 'dias' => '4 dias', 'valor' => 'R$ 320,00'],
    ];
    $transicoes = collect(StatusOS::transicoes())->flatten()->count();
    $numeros = [
        ['valor' => count($caminho), 'rotulo' => 'etapas no caminho da ficha'],
        ['valor' => $transicoes, 'rotulo' => 'mudanças de etapa válidas, as demais são recusadas'],
        ['valor' => 4, 'rotulo' => 'documentos em PDF: comprovante, orçamento, termo e etiqueta'],
        ['valor' => 3, 'rotulo' => 'papéis: dono, atendente e técnico'],
    ];
@endphp

@section('content')
<div class="lp container-page">
    <section class="lp-hero" aria-labelledby="lp-titulo">
        <div class="lp-hero-text">
            <p class="eyebrow">Ordens de serviço para assistência técnica</p>
            <h1 id="lp-titulo" class="lp-title">Cada aparelho vira uma ficha.<br>A ficha só sai da bancada entregue.</h1>
            <p class="lp-lede">Do balcão ao termo de garantia: checklist de estado, orçamento que o cliente aprova pelo celular, aviso no WhatsApp e etiqueta com QR. Em português, no navegador, sem instalar nada.</p>
            <div class="cluster lp-cta">
                <a class="btn btn-primary" href="{{ route('register') }}">Criar minha conta</a>
                <a class="btn btn-secondary" href="{{ route('login') }}">Entrar</a>
            </div>
            <p class="lp-fine">Sem nota fiscal, sem cobrança online, sem ERP: a Bancada cuida da ordem de serviço.</p>
        </div>

        <div class="lp-bench" data-lp-bench aria-label="Demonstração do caminho de uma ficha, da entrada à entrega">
            <div class="lp-bench-head">
                <p class="eyebrow">Exemplo: OS-0001 · Samsung Galaxy A54</p>
                <button type="button" class="btn btn-secondary btn-sm" data-lp-pause aria-pressed="false">Pausar animação</button>
            </div>
            <ol class="lp-track">
                @foreach ($caminho as $i => $etapa)
                    <li class="lp-slot" data-lp-slot="{{ $i }}">
                        <span class="lp-slot-num mono" aria-hidden="true">{{ $i + 1 }}</span>
                        <span class="lp-slot-name">{{ $etapa['nome'] }}</span>
                    </li>
                @endforeach
                <li class="lp-ficha" data-lp-ficha aria-hidden="true">
                    <span class="lp-ficha-hole"></span>
                    <span class="mono lp-ficha-os">OS-0001</span>
                </li>
            </ol>
            <div class="lp-readout" aria-live="polite">
                <div>
                    <p class="eyebrow">Etapa <span data-lp-step-n>1</span> de {{ count($caminho) }}</p>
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
                <p class="lp-number-value mono" data-lp-count="{{ $n['valor'] }}">{{ $n['valor'] }}</p>
                <p class="lp-number-label">{{ $n['rotulo'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="lp-split" aria-labelledby="lp-aprovacao">
        <div class="lp-reveal">
            <p class="eyebrow">Aprovação pelo celular</p>
            <h2 id="lp-aprovacao" class="section-title">O cliente decide sem ligar para a loja.</h2>
            <p class="lp-lede">O orçamento vai por link, com itens, total, garantia e prazo. Aprovar ou recusar fica registrado com a versão que ele viu: se você alterar o orçamento depois, o link antigo deixa de valer e o cliente vê o aviso.</p>
            <ul class="lp-list">
                <li>Link longo e aleatório, com validade.</li>
                <li>Só aprova quando a OS está aguardando aprovação.</li>
                <li>Recusa devolve o aparelho sem conserto, com registro.</li>
            </ul>
        </div>
        <div class="lp-receipt lp-reveal" aria-label="Exemplo de orçamento no celular do cliente">
            <p class="eyebrow">Orçamento · OS-0001</p>
            <table>
                <caption class="sr-only">Itens do orçamento de exemplo</caption>
                <thead><tr><th scope="col">Item</th><th scope="col" class="num">Valor</th></tr></thead>
                <tbody>
                    <tr><td>Troca de conector</td><td class="num mono">R$&nbsp;150,00</td></tr>
                    <tr><td>Bateria</td><td class="num mono">R$&nbsp;170,00</td></tr>
                </tbody>
                <tfoot><tr><th scope="row">Total</th><td class="num mono">R$&nbsp;320,00</td></tr></tfoot>
            </table>
            <p class="lp-receipt-note">Garantia: 90 dias.</p>
            <div class="lp-receipt-actions" aria-hidden="true"><span class="btn btn-primary btn-sm">Aprovar conserto</span><span class="btn btn-secondary btn-sm">Recusar</span></div>
        </div>
    </section>

    <section class="lp-roles" aria-labelledby="lp-papeis">
        <p class="eyebrow lp-reveal">Quem faz o quê</p>
        <h2 id="lp-papeis" class="section-title lp-reveal">Cada pessoa da bancada vê o que precisa.</h2>
        <div class="lp-grid-3">
            <div class="ficha ficha-pad lp-reveal"><h3 class="lp-h3">Atendente</h3><p>Abre a OS, fotografa o aparelho, imprime o comprovante e a etiqueta, entrega e registra o pagamento.</p></div>
            <div class="ficha ficha-pad lp-reveal"><h3 class="lp-h3">Técnico</h3><p>Diagnostica, monta o orçamento, move a ficha entre as etapas e escreve o que o cliente deve saber.</p></div>
            <div class="ficha ficha-pad lp-reveal"><h3 class="lp-h3">Dono</h3><p>Vê o relatório: receita, ticket médio, tempo na bancada por técnico e taxa de aprovação.</p></div>
        </div>
    </section>

    <section class="lp-limits lp-reveal" aria-labelledby="lp-limites">
        <p class="eyebrow">O que a Bancada não faz</p>
        <h2 id="lp-limites" class="section-title">Limites claros, para você não descobrir depois.</h2>
        <ul class="lp-list">
            <li>Não emite nota fiscal nem fala com a prefeitura ou a SEFAZ.</li>
            <li>Não cobra online: o pagamento é registrado à mão na entrega.</li>
            <li>Não guarda a senha do aparelho do cliente: só registra se ela foi informada.</li>
            <li>Não integra com ERP e não promete sincronização com outros sistemas.</li>
        </ul>
        <div class="cluster lp-cta"><a class="btn btn-primary" href="{{ route('register') }}">Criar minha conta</a></div>
    </section>
</div>
@endsection
