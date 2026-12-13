@extends('layouts.app')

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Models\VersaoOrcamento;

    $estacoes = StatusOS::colunasQuadro();
    $idxAtual = array_search($os->status, $estacoes, true);
    $pctTrilho = $idxAtual !== false ? (int) round((($idxAtual + 1) / count($estacoes)) * 100) : 0;
    $ultima = $os->ultimaVersaoOrcamento();
    $saidaFeitos = $os->checklistSaidaContagem();
    $saidaTotal = count($checklistSaidaOpcoes);
    $saidaCompleto = $os->checklistSaidaCompleto();
    $linkAcomp = $os->token_acompanhamento ? route('acompanhamento.publico', $os->token_acompanhamento) : null;
    $msg = $os->mensagem_ao_cliente ?: "Olá, {$os->cliente->nome}! Aqui é da {$os->loja->nome}. Sua OS {$os->numeroFormatado()} está na etapa: {$os->statusLabel()}.".($linkAcomp ? " Acompanhe ao vivo: {$linkAcomp}" : '');
    $wa = $os->cliente->whatsappSomenteDigitos();
    $waBase = $wa ? 'https://wa.me/55'.$wa : null;
    $waLink = $waBase ? $waBase.'?text='.urlencode($msg) : null;
    // Técnico não vê dinheiro: seção, recibos, valores e registros de pagamento na linha do tempo.
    $verFinanceiro = auth()->user()->can('receber', $os);
    $eventos = $os->eventos->reject(fn ($ev) => ! $verFinanceiro && \Illuminate\Support\Str::startsWith((string) $ev->nota, ['Pagamento ', 'Plano de pagamento']));
    $versaoEnviada = $os->status === StatusOS::AGUARDANDO_APROVACAO ? $os->versoesOrcamento->firstWhere('status', VersaoOrcamento::STATUS_ENVIADO) : null;
@endphp

<div class="page-head">
    <div>
        <div class="eyebrow"><a href="{{ route('os.index') }}" style="color:inherit">Quadro</a> / Ficha da ordem de serviço</div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:4px">
            <h1>{{ $os->numeroFormatado() }}</h1>
            <span class="selo st-{{ $os->status }}">
                @if(StatusOS::numero($os->status) !== 'XX')<span class="st-num">{{ StatusOS::numero($os->status) }}</span>@endif
                {{ StatusOS::labelCurta($os->status) }}
            </span>
            @if($os->prioridade === 'urgente')
                <span class="flag-urgente">URGENTE</span>
            @endif
            @if($os->estaAtrasada())
                <span class="selo st-atrasado">ATRASADO</span>
            @endif
        </div>
        <p class="page-lead">
            {{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }} ·
            <span class="mono {{ $os->estaAtrasada() ? 'os-tempo atrasada' : '' }}">{{ $os->diasNaBancada() }}&nbsp;dia(s) na bancada</span>
        </p>
    </div>
    <div class="head-actions">
        @if($linkAcomp)
            <a href="{{ $linkAcomp }}" target="_blank" rel="noopener" class="btn btn-sec btn-sm">Acompanhamento público &rarr;</a>
        @endif
        <a href="{{ route('os.index') }}" class="btn btn-sec btn-sm">&larr; Voltar ao quadro</a>
    </div>
</div>

@if($os->os_original_id)
    <div class="alert" role="status">
        Reabertura por garantia da <a href="{{ route('os.show', $os->os_original_id) }}">OS original #{{ $os->os_original_id }}</a>.
    </div>
@endif

{{-- Ficha principal com trilho de 7 estações --}}
<section class="ficha ficha-os" data-stage="{{ $os->status }}" aria-labelledby="sec-resumo">
    <div class="ficha-topo">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            <h2 id="sec-resumo" style="font-size:18px;">Resumo</h2>
            <span class="mono muted" style="font-size:12px">Aberta em {{ $os->created_at->format('d/m/Y H:i') }}</span>
        </div>
        @if($ultima && $ultima->token_publico)
            <a href="{{ route('orcamento.publico', $ultima->token_publico) }}" class="mono" style="font-size:12px">LINK DE APROVAÇÃO &rarr;</a>
        @endif
    </div>

    <div class="trilho-wrap" style="margin-top:14px">
        <div class="trilho-progresso" aria-hidden="true">
            <div class="trilho-progresso-fill" style="--trilho-pct: {{ $pctTrilho }}%"></div>
        </div>
        <div class="trilho" aria-label="Progresso no trilho da bancada">
            @foreach($estacoes as $idx => $estacao)
                @php
                    $cls = $idxAtual !== false ? ($idx < $idxAtual ? 'feita' : ($idx === $idxAtual ? 'atual' : '')) : '';
                @endphp
                <div class="estacao {{ $cls }}" aria-current="{{ $idx === $idxAtual ? 'step' : 'false' }}">
                    <span class="estacao-head">
                        <span class="estacao-num">{{ StatusOS::numero($estacao) }}</span>
                        <span class="estacao-dot" aria-hidden="true"></span>
                    </span>
                    <span class="estacao-nome">{{ StatusOS::labelCurta($estacao) }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @if($os->status === StatusOS::ENTREGUE)
        <div class="decisao-banner" style="margin-top:16px;margin-bottom:0">
            <strong>Entregue em {{ $os->entregue_em?->format('d/m/Y H:i') }}</strong>
            @if($verFinanceiro && $os->valor_recebido_centavos !== null)
                @if($os->valor_recebido_centavos > 0)
                    · Recebido: <span class="mono">{{ \App\Domain\Pagamento\Moeda::formatar($os->valor_recebido_centavos) }}</span>
                @else
                    · Sem cobrança (<span class="mono">R$ 0,00</span>)
                @endif
            @endif
            @if($os->entregue_em && $os->garantia_dias)
                · Garantia até <span class="mono">{{ $os->entregue_em->copy()->addDays($os->garantia_dias)->format('d/m/Y') }}</span>
            @endif
        </div>
    @endif

    <hr class="picote">

    <div class="grid-3">
        <div class="kv-list">
            <div class="kv"><span class="k">Cliente</span><span class="v"><a href="{{ route('clientes.show', $os->cliente) }}">{{ $os->cliente->nome }}</a></span></div>
            <div class="kv"><span class="k">WhatsApp</span><span class="v mono">{{ $os->cliente->whatsapp ?: '—' }}</span></div>
        </div>
        <div class="kv-list">
            <div class="kv"><span class="k">Série / IMEI</span><span class="v mono">{{ $os->aparelho->serie_imei ?: '—' }}</span></div>
            <div class="kv"><span class="k">Acessórios</span><span class="v">{{ $os->aparelho->acessorios ?: 'Nenhum' }}</span></div>
        </div>
        <div class="kv-list">
            <div class="kv"><span class="k">Técnico / Prazo</span><span class="v">{{ $os->tecnico->name ?? 'Sem técnico' }} · <span class="mono">{{ $os->prazo_estimado?->format('d/m/Y') ?: '—' }}</span></span></div>
            <div class="kv">
                <span class="k">
                    Senha/padrão
                    <span class="info dir">
                        <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre senha do aparelho"><span aria-hidden="true">i</span></button>
                        <span class="popover" hidden>
                            A Bancada <strong>nunca armazena</strong> a senha ou padrão do aparelho — registra apenas se foi informado no balcão.
                        </span>
                    </span>
                </span>
                <span class="v">{{ $os->informou_senha ? 'Sim (não armazenada)' : 'Não informada' }}</span>
            </div>
        </div>
    </div>

    <hr class="picote">
    <p><strong>Defeito relatado:</strong> {{ $os->defeito_relatado }}</p>
</section>

<div class="grid-os" x-data="{ aba: 'resumo' }" style="margin-top:20px">
    <div class="stack">
        <div class="tabs-os" aria-label="Seções da OS">
            <button type="button" class="tab-os" :class="{ 'ativo': aba === 'resumo' }" @click="aba = 'resumo'">Resumo</button>
            <button type="button" class="tab-os" :class="{ 'ativo': aba === 'orcamento' }" @click="aba = 'orcamento'">Orçamento</button>
            @if($verFinanceiro && ($os->status !== StatusOS::CANCELADO || $os->pagamentos->isNotEmpty()))
                <button type="button" class="tab-os" :class="{ 'ativo': aba === 'pagamentos' }" @click="aba = 'pagamentos'">Pagamentos</button>
            @endif
            <button type="button" class="tab-os" :class="{ 'ativo': aba === 'saida' }" @click="aba = 'saida'">Saída</button>
            <button type="button" class="tab-os" :class="{ 'ativo': aba === 'fotos' }" @click="aba = 'fotos'">Fotos/Docs</button>
        </div>

        <div x-show="aba === 'resumo'">
            @include('os._diagnostico')
        </div>

        {{-- Orçamento versionado --}}
        <section class="ficha" aria-labelledby="sec-orcamento" x-show="aba === 'orcamento'" x-cloak>
            <div class="sec-title">
                <h2 id="sec-orcamento">
                    Orçamento
                    <span class="info">
                        <button type="button" class="info-btn" aria-expanded="false" aria-label="Como funciona o versionamento"><span aria-hidden="true">i</span></button>
                        <span class="popover" hidden>
                            Alterar itens depois de enviar ou aprovar cria automaticamente uma <strong>nova versão</strong> e invalida o link e a aprovação anteriores.
                        </span>
                    </span>
                </h2>
                @if($ultima)
                    <span class="selo st-{{ $ultima->status === VersaoOrcamento::STATUS_APROVADO ? 'aprovado' : ($ultima->status === VersaoOrcamento::STATUS_ENVIADO ? 'aguardando_aprovacao' : 'aberto') }}">
                        v{{ $ultima->numero_versao }} · {{ strtoupper($ultima->status) }}
                    </span>
                @endif
            </div>

            @if($ultima)
                <p style="margin-bottom:10px">
                    Total: <strong class="mono" style="font-size:18px">R$&nbsp;{{ number_format($ultima->total_centavos / 100, 2, ',', '.') }}</strong>
                    @if($ultima->garantia_dias)
                        <span class="muted" style="font-size:13px"> · Garantia {{ $ultima->garantia_dias }} dias</span>
                    @endif
                </p>
                @if($ultima->token_publico)
                    <p style="margin-bottom:12px;font-size:13.5px">
                        Link público: <a href="{{ route('orcamento.publico', $ultima->token_publico) }}" style="word-break:break-all">{{ route('orcamento.publico', $ultima->token_publico) }}</a>
                    </p>
                @endif
                @if($ultima->status === VersaoOrcamento::STATUS_RASCUNHO)
                    <form method="POST" action="{{ route('os.orcamento.enviar', [$os, $ultima]) }}" style="margin-bottom:14px">
                        @csrf
                        <button type="submit" class="btn">Enviar orçamento ao cliente</button>
                    </form>
                @endif

                <div class="table-wrap" tabindex="0" style="border:none">
                    <table class="tbl orcamento-table">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th class="col-desc">Descrição</th>
                                <th class="num col-qtd">Qtd.</th>
                                <th class="num col-unit">Unitário</th>
                                <th class="num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ultima->itens as $item)
                                <tr>
                                    <td><span class="selo st-aberto">{{ $item->tipo === 'peca' ? 'PEÇA' : 'SERVIÇO' }}</span></td>
                                    <td class="col-desc">
                                        {{ $item->descricao }}
                                        @if($item->peca)
                                            <span class="mono muted" style="font-size:11.5px">({{ $item->peca->sku }})</span>
                                        @endif
                                        <span class="muted item-meta-mobile">{{ $item->quantidade }} &times; R$&nbsp;{{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</span>
                                    </td>
                                    <td class="num mono col-qtd">{{ $item->quantidade }}</td>
                                    <td class="num mono col-unit">R$&nbsp;{{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</td>
                                    <td class="num mono"><strong>R$&nbsp;{{ number_format($item->totalCentavos() / 100, 2, ',', '.') }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">Nenhum orçamento lançado ainda.</p>
            @endif

            @can('orcar', $os)
            @can('orcar', $os)
                <div style="margin-top:16px">
                    <button type="button" class="btn btn-sec" data-modal-open="modal-orcamento">Novo orçamento / nova versão</button>
                </div>
            @endcan
            @endcan
        </section>

        {{-- Havendo pagamento registrado, a seção aparece mesmo em OS cancelada: o dinheiro não some da tela. --}}
        @if($verFinanceiro && ($os->status !== StatusOS::CANCELADO || $os->pagamentos->isNotEmpty()))
            <div x-show="aba === 'pagamentos'" x-cloak>
                @include('os._pagamentos')
            </div>
        @endif

        {{-- Laudo e checklist de saída (NOVO v1) --}}
        <section id="secao-saida" class="ficha" aria-labelledby="sec-saida" x-show="aba === 'saida'" x-cloak>
            <div class="sec-title">
                <h2 id="sec-saida">
                    Laudo e checklist de saída
                    <span class="info">
                        <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o checklist de saída"><span aria-hidden="true">i</span></button>
                        <span class="popover" hidden>
                            Os 6 testes finais precisam estar conferidos antes de mover a OS de <strong>05 Conserto</strong> para <strong>06 Pronto</strong>. O laudo técnico sai no termo de entrega.
                        </span>
                    </span>
                </h2>
                <span class="selo {{ $saidaCompleto ? 'st-pronto' : 'st-alerta' }}">
                    {{ $saidaFeitos }}/{{ $saidaTotal }} CONFERIDOS
                </span>
            </div>

            <form method="POST" action="{{ route('os.laudo.salvar', $os) }}" class="stack">
                @csrf
                <div class="check-grid">
                    @foreach($checklistSaidaOpcoes as $chave => $label)
                        @php $marcado = ! empty($os->checklist_saida[$chave]); @endphp
                        <label class="check-item {{ $marcado ? 'checked' : '' }}">
                            <input type="checkbox" name="checklist_saida[{{ $chave }}]" value="1" @checked($marcado) @disabled($os->laudoTravado())>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                <hr class="picote" style="margin:6px 0">

                <div class="campo" style="margin:0">
                    <label for="laudo_tecnico">Laudo técnico (sai no termo de entrega)</label>
                    <textarea id="laudo_tecnico" name="laudo_tecnico" class="textarea" rows="2" @readonly($os->laudoTravado())>{{ old('laudo_tecnico', $os->laudo_tecnico) }}</textarea>
                </div>

                <div class="grid-2">
                    <div class="campo" style="margin:0">
                        <label for="observacoes_internas">Observações internas (só equipe)</label>
                        <textarea id="observacoes_internas" name="observacoes_internas" class="textarea" rows="2">{{ old('observacoes_internas', $os->observacoes_internas) }}</textarea>
                    </div>
                    <div class="campo" style="margin:0">
                        <label for="mensagem_ao_cliente">Mensagem ao cliente (pública)</label>
                        <textarea id="mensagem_ao_cliente" name="mensagem_ao_cliente" class="textarea" rows="2">{{ old('mensagem_ao_cliente', $os->mensagem_ao_cliente) }}</textarea>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end">
                    <button type="submit" class="btn btn-ink btn-sm">{{ $os->laudoTravado() ? 'Salvar observações' : 'Salvar laudo e checklist' }}</button>
                </div>
            </form>
        </section>

        {{-- Checklist de entrada + Fotos --}}
        <section class="ficha" aria-labelledby="sec-checklist" x-show="aba === 'resumo'">
            <div class="sec-title">
                <h2 id="sec-checklist">Checklist de entrada</h2>
            </div>
            <div class="check-grid">
                @foreach($checklistOpcoes as $chave => $label)
                    @php $marcado = ! empty($os->checklist_estado[$chave]); @endphp
                    <div class="check-item {{ $marcado ? 'checked' : '' }}">
                        <span aria-hidden="true" class="mono" style="font-weight:700;color:{{ $marcado ? 'var(--accent)' : 'var(--muted)' }}">{{ $marcado ? '[X]' : '[ ]' }}</span>
                        <span>{{ $label }}<span class="sr-only">{{ $marcado ? ' (marcado)' : ' (não marcado)' }}</span></span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="ficha" aria-labelledby="sec-fotos" x-show="aba === 'fotos'" x-cloak>
            <div class="sec-title">
                <h2 id="sec-fotos">Fotos</h2>
                <span class="mono muted" style="font-size:11.5px">ACESSO SOMENTE AUTENTICADO</span>
            </div>
            @if($os->fotos->isNotEmpty())
                <div class="fotos-grid" style="margin-bottom:16px">
                    @foreach($os->fotos as $foto)
                        <figure class="foto-slot preenchida" style="margin:0">
                            <img src="{{ route('fotos.show', $foto) }}" alt="Foto da OS {{ $os->numeroFormatado() }}" width="160" height="110">
                            <form method="POST" action="{{ route('fotos.destroy', $foto) }}" style="width:100%" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Remover foto" data-confirm-message="A foto será removida desta OS." data-confirm-label="Remover">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm btn-block">Remover</button>
                            </form>
                        </figure>
                    @endforeach
                </div>
            @else
                <p class="muted" style="margin-bottom:14px">Nenhuma foto anexada.</p>
            @endif

            <form method="POST" action="{{ route('os.fotos.store', $os) }}" enctype="multipart/form-data" class="cluster" style="align-items:flex-end">
                @csrf
                <div class="campo" style="margin:0;min-width:220px;flex:1">
                    <label for="foto">Adicionar foto</label>
                    <input id="foto" name="foto" type="file" class="input" accept="image/jpeg,image/png,image/webp">
                    <p class="field-hint">JPG, PNG ou WEBP. Até 2 MB.</p>
                </div>
                <button type="submit" class="btn btn-sec">Enviar foto</button>
            </form>
        </section>

        <section class="ficha" aria-labelledby="sec-documentos" x-show="aba === 'fotos'" x-cloak>
            <div class="sec-title">
                <h2 id="sec-documentos">Documentos</h2>
                <span style="flex:1"></span>
                <div style="position:relative" x-data="{ docs: false }">
                    <button type="button" class="btn btn-ghost btn-sm" @click="docs = !docs" :aria-expanded="docs" aria-label="Opções de documentos">&hellip;</button>
                    <div x-show="docs" x-cloak @click.away="docs = false" class="k-menu">
                        <a href="{{ route('os.documentos.entrada', $os) }}" target="_blank" rel="noopener">Comprovante de entrada (PDF)</a>
                        <a href="{{ route('os.documentos.orcamento', $os) }}" target="_blank" rel="noopener">Orçamento (PDF)</a>
                        <a href="{{ route('os.documentos.entrega', $os) }}" target="_blank" rel="noopener">Termo de entrega (PDF)</a>
                        <a href="{{ route('os.documentos.etiqueta', $os) }}" target="_blank" rel="noopener">Etiqueta 60&times;40</a>
                        <a href="{{ route('documentos.etiquetas.lote', ['ids' => [$os->id]]) }}" target="_blank" rel="noopener">Folha A4</a>
                    </div>
                </div>
            </div>
            <p class="muted" style="font-size:13.5px;margin:0">Comprovante, orçamento, termo e etiquetas em PDF.</p>
        </section>
    </div>

    {{-- Coluna lateral: Status, Entrega/Garantia, Documentos, Avisar cliente, Linha do tempo --}}
    <div class="stack">
        @if($os->podeEditarDados())
            @can('update', $os)
                @include('os._editar')
            @endcan
        @endif

        <section class="ficha" aria-labelledby="sec-status">
            <div class="sec-title">
                <h2 id="sec-status">Status</h2>
            </div>
            @if(!empty($transicoes))
                @if($os->status === StatusOS::EM_CONSERTO && ! $saidaCompleto)
                    <div class="alert alert-error" style="font-size:13.5px;margin-bottom:12px">
                        Trava ativa: conclua os {{ $saidaTotal }} testes do <strong>checklist de saída</strong> ({{ $saidaFeitos }}/{{ $saidaTotal }}) antes de mover para <strong>06 Pronto</strong>.
                    </div>
                @endif
                @if($os->status === StatusOS::AGUARDANDO_APROVACAO)
                    <p class="muted" style="font-size:13.5px;margin-bottom:12px">
                        @cannot('decidirOrcamento', $os)
                            A aprovação ou recusa do orçamento é registrada pelo dono ou atendente.
                        @elseif($versaoEnviada)
                            Cliente respondeu por telefone ou WhatsApp? Mover para <strong>Aprovado</strong> registra a aprovação do orçamento v{{ $versaoEnviada->numero_versao }} em seu nome.
                        @else
                            Para aprovar, envie antes o orçamento (pode ser de R$ 0,00).
                        @endcannot
                    </p>
                @endif
                <form method="POST" action="{{ route('os.transicionar', $os) }}" class="stack">
                    @csrf
                    <div class="campo" style="margin:0">
                        <label for="status">Mover para</label>
                        @php
                            $destinosOpcoes = [];
                            foreach ($transicoes as $destino) {
                                $destinosOpcoes[$destino] = (StatusOS::numero($destino) !== 'XX' ? StatusOS::numero($destino).' · ' : '').StatusOS::label($destino);
                            }
                        @endphp
                        <x-combobox name="status" id="status" label="Mover para" :options="$destinosOpcoes" :value="$transicoes[0] ?? ''" />
                    </div>
                    <div class="campo" style="margin:0">
                        <label for="nota">Nota (opcional)</label>
                        <input id="nota" name="nota" type="text" class="input" maxlength="1000">
                    </div>
                    <div class="campo" style="margin:0">
                        <label for="motivo">Motivo do cancelamento (se cancelar)</label>
                        <input id="motivo" name="motivo" type="text" class="input" maxlength="1000">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-block">Atualizar status</button>
                    </div>
                </form>
            @else
                <p class="muted">Esta OS está encerrada.</p>
            @endif
        </section>

        @if($os->status === StatusOS::PRONTO)
            @php $faltaEntrega = $os->saldoRestanteCentavos(); @endphp
            <section class="ficha" style="border-left:4px solid var(--ink)" aria-labelledby="sec-entrega">
                <div class="sec-title">
                    <h2 id="sec-entrega">Registrar entrega</h2>
                    @if($verFinanceiro)
                        <span class="selo {{ $faltaEntrega === 0 ? 'st-pronto' : 'st-alerta' }}">{{ $faltaEntrega === 0 ? 'QUITADA' : 'FALTA '.\App\Domain\Pagamento\Moeda::formatar($faltaEntrega) }}</span>
                    @endif
                </div>
                @can('entregar', $os)
                <form method="POST" action="{{ route('os.entregar', $os) }}" class="stack">
                    @csrf
                    @if($faltaEntrega > 0)
                        <p class="muted" style="font-size:13.5px;margin:0">Receba o restante e confirme a entrega num só passo.</p>
                        <div class="campo" style="margin:0">
                            <label for="forma_pagamento">Forma de pagamento do restante</label>
                            <x-combobox name="forma_pagamento" id="forma_pagamento" label="Forma de pagamento do restante" :options="$formasPagamento" :value="array_key_first($formasPagamento)" />
                        </div>
                        <div class="campo" style="margin:0">
                            <label for="valor_recebido">Valor recebido (R$)</label>
                            <input id="valor_recebido" name="valor_recebido" type="text" class="input mono" required value="{{ \App\Domain\Pagamento\Moeda::formatarInput($faltaEntrega) }}" inputmode="decimal">
                        </div>
                        <div class="campo" style="margin:0">
                            <label for="observacao">Observação</label>
                            <input id="observacao" name="observacao" type="text" class="input" maxlength="500">
                        </div>
                        <button type="submit" class="btn btn-block">Confirmar entrega</button>
                    @else
                        <p class="muted" style="font-size:13.5px;margin:0">
                            @if($os->totalAPagarCentavos() === 0) Sem valor a cobrar: a entrega é registrada com R$ 0,00.
                            @else Nada a receber: a OS está quitada.
                            @endif
                        </p>
                        <button type="submit" class="btn btn-block">Confirmar entrega</button>
                    @endif
                </form>
                @else
                    <p class="muted" style="font-size:13.5px">A entrega é registrada pelo dono ou atendente.</p>
                @endcan
            </section>
        @endif

        @if($os->status === StatusOS::ENTREGUE)
            <section class="ficha" aria-labelledby="sec-garantia">
                <div class="sec-title">
                    <h2 id="sec-garantia">Garantia</h2>
                </div>
                <p class="muted" style="font-size:13.5px;margin-bottom:12px">A reabertura cria uma nova OS vinculada a esta, com o histórico preservado.</p>
                <form method="POST" action="{{ route('os.garantia', $os) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Reabrir por garantia" data-confirm-message="Isso vai criar uma nova OS vinculada. Confirmar?" data-confirm-label="Reabrir">
                    @csrf
                    <button type="submit" class="btn btn-sec btn-block">Reabrir por garantia</button>
                </form>
            </section>
        @endif

        <section class="ficha" aria-labelledby="sec-avisar">
            <div class="sec-title">
                <h2 id="sec-avisar">Avisar cliente</h2>
            </div>
            <div class="campo">
                <label for="msg-whatsapp">Mensagem para o cliente</label>
                <textarea id="msg-whatsapp" class="textarea" rows="3">{{ $msg }}</textarea>
            </div>
            @if($waLink)
                <a id="link-whatsapp" data-wa-base="{{ $waBase }}" class="btn btn-block" href="{{ $waLink }}" target="_blank" rel="noopener">Avisar no WhatsApp</a>
            @else
                <p class="muted" style="font-size:13.5px">Cadastre o WhatsApp do cliente para abrir o aviso.</p>
            @endif
        </section>

        <section class="ficha" aria-labelledby="sec-timeline">
            <div class="sec-title">
                <h2 id="sec-timeline">Linha do tempo</h2>
                <span class="mono muted" style="font-size:11.5px">AUDITÁVEL</span>
            </div>
            <ul class="timeline">
                @foreach($eventos->sortByDesc('created_at')->values() as $i => $evento)
                    <li class="{{ $i === 0 ? 'atual' : '' }}">
                        <div class="tl-head">
                            <span>
                                @if($evento->de_status && $evento->de_status === $evento->para_status)
                                    Registro · {{ StatusOS::label($evento->para_status) }}
                                @else
                                    @if($evento->de_status)
                                        {{ StatusOS::labelCurta($evento->de_status) }} &rarr;
                                    @endif
                                    {{ StatusOS::label($evento->para_status) }}
                                @endif
                            </span>
                        </div>
                        <div class="tl-meta">
                            {{ $evento->created_at->format('d/m/Y H:i') }}
                            @if($evento->usuario) · {{ $evento->usuario->name }} @endif
                        </div>
                        @if($evento->nota)
                            <div class="tl-nota">{{ $evento->nota }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

@can('orcar', $os)
<div id="modal-orcamento" class="modal-backdrop" data-modal-dialog role="dialog" aria-modal="true" aria-labelledby="t-orcamento" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="t-orcamento">Novo orçamento / nova versão</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Fechar">&times;</button>
        </div>
<form method="POST" action="{{ route('os.orcamento.salvar', $os) }}" class="stack">
                        @csrf
                        <div class="ficha" style="background:var(--bg);padding:14px">
                            <div class="grid-2">
                                <div class="campo" style="margin:0">
                                    <label for="item-0-tipo">Tipo</label>
                                    <x-combobox name="itens[0][tipo]" id="item-0-tipo" label="Tipo" :options="['servico' => 'Serviço', 'peca' => 'Peça']" value="servico" />
                                </div>
                                <div class="campo" style="margin:0">
                                    <label for="item-0-peca">Peça do estoque (opcional)</label>
                                    @php
                                        $pecasOpcoes = ['' => 'Sem vínculo com estoque'];
                                        foreach ($pecas as $peca) {
                                            $pecasOpcoes[$peca->id] = $peca->sku.' — '.$peca->nome.' (saldo '.$peca->saldo.')';
                                        }
                                    @endphp
                                    <x-combobox name="itens[0][peca_id]" id="item-0-peca" label="Peça do estoque (opcional)" :options="$pecasOpcoes" value="" :search="true" />
                                </div>
                                <div class="campo" style="margin:0">
                                    <label for="item-0-desc">Descrição</label>
                                    <input id="item-0-desc" name="itens[0][descricao]" type="text" class="input" required>
                                </div>
                                <div class="campo" style="margin:0">
                                    <label for="item-0-qtd">Qtd.</label>
                                    <input id="item-0-qtd" name="itens[0][quantidade]" type="number" class="input mono" min="1" value="1" required>
                                </div>
                                <div class="campo" style="margin:0">
                                    <label for="item-0-unit">Valor unitário (R$)</label>
                                    <input id="item-0-unit" name="itens[0][valor_unitario]" type="text" class="input mono" required placeholder="0,00" inputmode="decimal">
                                </div>
                                <div class="campo" style="margin:0">
                                    <label for="item-0-custo">Custo (R$, opcional)</label>
                                    <input id="item-0-custo" name="itens[0][custo]" type="text" class="input mono" placeholder="0,00" inputmode="decimal">
                                </div>
                            </div>
                        </div>

                        <div class="grid-2">
                            <div class="campo" style="margin:0">
                                <label for="desconto_tipo">Desconto</label>
                                <x-combobox name="desconto_tipo" id="desconto_tipo" label="Desconto" :options="['' => 'Sem desconto', 'valor' => 'Valor (R$)', 'percentual' => 'Percentual (%)']" value="" />
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="desconto_valor">Valor do desconto</label>
                                <input id="desconto_valor" name="desconto_valor" type="text" class="input mono" inputmode="decimal">
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="garantia_dias">Garantia (dias)</label>
                                <input id="garantia_dias" name="garantia_dias" type="number" class="input mono" min="0" value="{{ $os->garantia_dias ?? $os->loja->garantia_padrao_dias }}">
                            </div>
                            <div class="campo" style="margin:0">
                                <label for="prazo_entrega_dias">Prazo de entrega (dias)</label>
                                <input id="prazo_entrega_dias" name="prazo_entrega_dias" type="number" class="input mono" min="0">
                            </div>
                        </div>

                        <div class="campo" style="margin:0">
                            <label for="observacoes_orcamento">Observações</label>
                            <textarea id="observacoes_orcamento" name="observacoes" class="textarea" rows="2"></textarea>
                        </div>

                        <div class="modal-foot">
                            <button type="button" class="btn btn-sec" data-modal-close>Cancelar</button>
                            <button type="submit" class="btn">Salvar orçamento</button>
                        </div>
                    </form>
    </div>
</div>
@endcan

@endsection
