@extends('layouts.app', ['title' => $os->numeroFormatado()])

@section('content')
@php
    use App\Domain\OS\StatusOS;
    use App\Domain\Pagamento\Moeda;
    use App\Models\VersaoOrcamento;

    $user = auth()->user();
    $ultima = $os->ultimaVersaoOrcamento();
    $saidaFeitos = $os->checklistSaidaContagem();
    $saidaTotal = count($checklistSaidaOpcoes);
    $saidaCompleto = $os->checklistSaidaCompleto();
    $linkAcomp = $os->linkAcompanhamento();
    $msg = $os->mensagem_ao_cliente ?: __('Hello, :customer! This is :shop. Your order :number is at this stage: :stage.', ['customer' => $os->cliente->nome, 'shop' => $os->loja->nome, 'number' => $os->numeroFormatado(), 'stage' => $os->statusLabel()]).($linkAcomp ? ' '.__('Track it here: :link', ['link' => $linkAcomp]) : '');
    $wa = $os->cliente->whatsappSomenteDigitos();
    $waBase = $wa ? 'https://wa.me/55'.$wa : null;
    // Técnico não vê dinheiro: aba, recibos, valores e registros de pagamento na linha do tempo.
    $verFinanceiro = $user->can('receber', $os);
    $eventos = $os->eventos->reject(fn ($ev) => ! $verFinanceiro && $ev->ehFinanceiro())->sortByDesc('created_at')->values();
    $versaoEnviada = $os->status === StatusOS::AGUARDANDO_APROVACAO ? $os->versoesOrcamento->firstWhere('status', VersaoOrcamento::STATUS_ENVIADO) : null;
    $temPagamentos = $verFinanceiro && ($os->status !== StatusOS::CANCELADO || $os->pagamentos->isNotEmpty());

    $abas = ['overview' => __('Overview'), 'quote' => __('Diagnosis and quote')];
    if ($temPagamentos) { $abas['payments'] = __('Payments'); }
    $abas += ['files' => __('Photos and documents'), 'history' => __('History')];

    $abaErro = match (true) {
        $errors->hasAny(['diagnostico_tecnico', 'itens', 'itens.*', 'desconto_valor', 'checklist_saida', 'laudo_tecnico']) => 'quote',
        $errors->hasAny(['valor', 'forma', 'plano', 'num_parcelas', 'primeiro_vencimento', 'motivo_cancelamento', 'recebido_em', 'pagamento']) => 'payments',
        $errors->hasAny(['foto', 'fotos']) => 'files',
        default => null,
    };
    $aba = $abaErro ?? request('tab') ?? session('tab') ?? 'overview';
    if (! isset($abas[$aba])) { $aba = 'overview'; }

    // Uma única ação principal, conforme a etapa.
    $podeOrcar = $user->can('orcar', $os);
    $proxima = match (true) {
        $os->status === StatusOS::PRONTO && $user->can('entregar', $os) => 'entregar',
        $os->podeEditarDados() && blank($os->diagnostico_tecnico) && $user->can('diagnosticar', $os) => 'diagnosticar',
        $ultima?->status === VersaoOrcamento::STATUS_RASCUNHO && $podeOrcar => 'enviar',
        $os->podeEditarDados() && ! $ultima && $podeOrcar => 'orcar',
        ! empty($transicoes) => 'status',
        default => null,
    };
@endphp

<div class="page-head">
    <div>
        <p class="trilha"><a href="{{ route('os.index') }}">{{ __('Service orders') }}</a></p>
        <div class="titulo-linha">
            <h1>{{ $os->numeroFormatado() }}</h1>
            <span class="selo st-{{ $os->status }}">{{ __(StatusOS::labelCurta($os->status)) }}</span>
            @if($os->prioridade === 'urgente')<span class="selo st-urgente">{{ __('Urgent') }}</span>@endif
            @if($os->estaAtrasada())<span class="selo st-atrasado">{{ __('Late') }}</span>@endif
        </div>
        <p class="page-lead">{{ $os->aparelho->descricaoCurta() ?: __('Device') }} · {{ __(':count day(s) in the workshop', ['count' => $os->diasNaBancada()]) }}</p>
    </div>
    <div class="head-actions">
        @if($os->podeEditarDados() && $user->can('update', $os))
            <button type="button" class="btn btn-sec" data-overlay-open="modal-editar"><x-icon name="edit" />{{ __('Edit') }}</button>
        @endif
        @if($proxima !== 'status' && ! empty($transicoes))
            <button type="button" class="btn btn-sec" data-overlay-open="modal-status">{{ __('Change status') }}</button>
        @endif
        @switch($proxima)
            @case('entregar')
                <button type="button" class="btn" data-overlay-open="modal-entrega">{{ __('Record handover') }}</button>
                @break
            @case('diagnosticar')
                <button type="button" class="btn" data-goto-tab="quote" data-goto-focus="diagnostico_tecnico">{{ __('Record diagnosis') }}</button>
                @break
            @case('enviar')
                <form method="POST" action="{{ route('os.orcamento.enviar', [$os, $ultima]) }}">
                    @csrf
                    <button type="submit" class="btn">{{ __('Send quote to customer') }}</button>
                </form>
                @break
            @case('orcar')
                <button type="button" class="btn" data-overlay-open="modal-orcamento">{{ __('New quote') }}</button>
                @break
            @case('status')
                <button type="button" class="btn" data-overlay-open="modal-status">{{ __('Change status') }}</button>
                @break
        @endswitch
    </div>
</div>

@if($os->os_original_id)
    <div class="alert" role="status"><a href="{{ route('os.show', $os->os_original_id) }}">{{ __('Warranty reopening of the original order #:id.', ['id' => $os->os_original_id]) }}</a></div>
@endif

@if($os->status === StatusOS::ENTREGUE)
    <div class="decisao-banner">
        <strong>{{ __('Handed over on :date', ['date' => $os->entregue_em?->format('d/m/Y H:i')]) }}</strong>
        @if($verFinanceiro && $os->valor_recebido_centavos !== null)
            · {{ $os->valor_recebido_centavos > 0 ? __('Received: :amount', ['amount' => Moeda::formatar($os->valor_recebido_centavos)]) : __('No charge (R$ 0,00)') }}
        @endif
        @if($os->entregue_em && $os->garantia_dias)
            · {{ __('Warranty until :date', ['date' => $os->entregue_em->copy()->addDays($os->garantia_dias)->format('d/m/Y')]) }}
        @endif
    </div>
@endif

<div data-tabs data-url-param="tab">
    <div class="abas" role="tablist" aria-label="{{ __('Order sections') }}">
        @foreach($abas as $chave => $rotulo)
            <button type="button" role="tab" id="aba-{{ $chave }}" aria-controls="painel-{{ $chave }}" data-tab="{{ $chave }}" aria-selected="{{ $aba === $chave ? 'true' : 'false' }}">{{ $rotulo }}</button>
        @endforeach
    </div>

    <div id="painel-overview" role="tabpanel" aria-labelledby="aba-overview" data-panel="overview" class="aba-painel grid-os {{ $aba === 'overview' ? 'is-active' : '' }}">
        <div class="stack">
            <section class="painel" aria-labelledby="sec-resumo">
                <div class="painel-topo">
                    <h2 id="sec-resumo">{{ __('Summary') }}</h2>
                    <span class="mono muted">{{ __('Opened on :date', ['date' => $os->created_at->format('d/m/Y H:i')]) }}</span>
                </div>
                <dl class="fatos fatos-grid">
                    <div><dt>{{ __('Customer') }}</dt><dd><a href="{{ route('clientes.show', $os->cliente) }}">{{ $os->cliente->nome }}</a></dd></div>
                    <div><dt>WhatsApp</dt><dd class="mono">{{ $os->cliente->whatsapp ? \App\Support\Formato::telefone($os->cliente->whatsapp) : '—' }}</dd></div>
                    <div><dt>{{ __('Serial / IMEI') }}</dt><dd class="mono">{{ $os->aparelho->serie_imei ?: '—' }}</dd></div>
                    <div><dt>{{ __('Accessories') }}</dt><dd>{{ $os->aparelho->acessorios ?: __('None') }}</dd></div>
                    <div><dt>{{ __('Technician') }}</dt><dd>{{ $os->tecnico->name ?? __('No technician') }}</dd></div>
                    <div><dt>{{ __('Due date') }}</dt><dd class="mono">{{ $os->prazo_estimado?->format('d/m/Y') ?: '—' }}</dd></div>
                    <div><dt>{{ __('Device passcode') }}</dt><dd>{{ $os->informou_senha ? __('Given at intake (never stored)') : __('Not given') }}</dd></div>
                    @if($desafio['tipo'] === 'pin')
                        <div><dt>{{ __('Link confirmation PIN') }}</dt><dd class="mono" data-pin>{{ $desafio['esperado'] }}</dd></div>
                    @endif
                </dl>
                <p><strong>{{ __('Reported issue') }}:</strong> {{ $os->defeito_relatado }}</p>
            </section>

            <section class="painel" aria-labelledby="sec-checklist">
                <h2 id="sec-checklist">{{ __('Intake checklist') }}</h2>
                <ul class="lista-marcas">
                    @foreach($checklistOpcoes as $chave => $label)
                        @php $marcado = ! empty($os->checklist_estado[$chave]); @endphp
                        <li class="{{ $marcado ? 'marcado' : '' }}">
                            <x-icon :name="$marcado ? 'checkmark' : 'dismiss'" />
                            <span>{{ __($label) }}<span class="sr-only"> ({{ $marcado ? __('checked') : __('not checked') }})</span></span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="stack">
            <section class="painel" aria-labelledby="sec-links">
                <h2 id="sec-links">{{ __('Customer links') }}</h2>
                @if($linkAcomp)
                    <p class="rotulo">{{ __('Tracking link') }}</p>
                    <p class="link-longo"><a href="{{ $linkAcomp }}" target="_blank" rel="noopener">{{ $linkAcomp }}</a></p>
                    <p class="field-hint">{{ __('Valid until :date.', ['date' => $os->token_acompanhamento_expira_em?->format('d/m/Y')]) }}</p>
                    <button type="button" class="btn btn-sec btn-sm" data-copiar="{{ $linkAcomp }}" data-t-copied="{{ __('Link copied.') }}"><x-icon name="copy" />{{ __('Copy link') }}</button>
                @else
                    <p class="muted">{{ __('The tracking link has expired.') }}</p>
                @endif
                @can('renovarLink', $os)
                    <form method="POST" action="{{ route('os.acompanhamento.renovar', $os) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="{{ __('Renew tracking link') }}" data-confirm-message="{{ __('The current link stops opening. Send the new one to the customer.') }}" data-confirm-label="{{ __('Renew') }}">
                        @csrf
                        <button type="submit" class="btn btn-sec btn-sm"><x-icon name="arrow-sync" />{{ __('Renew tracking link') }}</button>
                    </form>
                @endcan
            </section>

            <section class="painel" aria-labelledby="sec-avisar">
                <h2 id="sec-avisar">{{ __('Notify the customer') }}</h2>
                <div class="campo">
                    <label for="msg-whatsapp">{{ __('Message to the customer') }}</label>
                    <textarea id="msg-whatsapp" class="textarea" rows="4">{{ $msg }}</textarea>
                </div>
                @if($waBase)
                    <a id="link-whatsapp" data-wa-base="{{ $waBase }}" class="btn btn-sec" href="{{ $waBase.'?text='.urlencode($msg) }}" target="_blank" rel="noopener"><x-icon name="chat" />{{ __('Send on WhatsApp') }}</a>
                @else
                    <p class="muted">{{ __('Add the customer WhatsApp number to send notices.') }}</p>
                @endif
            </section>

            @if($os->status === StatusOS::ENTREGUE && $user->can('create', \App\Models\OrdemServico::class))
                <section class="painel" aria-labelledby="sec-garantia">
                    <h2 id="sec-garantia">{{ __('Warranty') }}</h2>
                    <p class="muted">{{ __('Reopening creates a new order linked to this one, keeping the history.') }}</p>
                    <form method="POST" action="{{ route('os.garantia', $os) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="{{ __('Reopen under warranty') }}" data-confirm-message="{{ __('This creates a new linked order.') }}" data-confirm-label="{{ __('Reopen') }}">
                        @csrf
                        <button type="submit" class="btn btn-sec"><x-icon name="shield-checkmark" />{{ __('Reopen under warranty') }}</button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <div id="painel-quote" role="tabpanel" aria-labelledby="aba-quote" data-panel="quote" class="aba-painel stack {{ $aba === 'quote' ? 'is-active' : '' }}">
        @include('os._diagnostico')

        <section class="painel" aria-labelledby="sec-orcamento">
            <div class="painel-topo">
                <h2 id="sec-orcamento">{{ __('Quote') }}</h2>
                @if($ultima)
                    @php $situacoes = ['rascunho' => __('draft'), 'enviado' => __('sent'), 'aprovado' => __('approved'), 'recusado' => __('declined'), 'invalidado' => __('replaced')]; @endphp
                    <span class="selo {{ $ultima->status === VersaoOrcamento::STATUS_APROVADO ? 'st-aprovado' : ($ultima->status === VersaoOrcamento::STATUS_ENVIADO ? 'st-aguardando_aprovacao' : 'st-aberto') }}">v{{ $ultima->numero_versao }} · {{ $situacoes[$ultima->status] ?? $ultima->status }}</span>
                @endif
            </div>

            @if($ultima)
                <p>{{ __('Total') }}: <strong class="mono">{{ Moeda::formatar($ultima->total_centavos) }}</strong>
                    @if($ultima->garantia_dias)<span class="muted"> · {{ __('Warranty of :count days', ['count' => $ultima->garantia_dias]) }}</span>@endif
                </p>
                @if($ultima->linkPublico())
                    <p class="rotulo">{{ __('Approval link') }}</p>
                    <p class="link-longo"><a href="{{ $ultima->linkPublico() }}" target="_blank" rel="noopener">{{ $ultima->linkPublico() }}</a></p>
                    <button type="button" class="btn btn-sec btn-sm" data-copiar="{{ $ultima->linkPublico() }}" data-t-copied="{{ __('Link copied.') }}"><x-icon name="copy" />{{ __('Copy link') }}</button>
                @endif
                <div class="table-wrap">
                    <table class="tbl orcamento-table">
                        <thead>
                            <tr><th>{{ __('Type') }}</th><th class="col-desc">{{ __('Description') }}</th><th class="num">{{ __('Qty') }}</th><th class="num">{{ __('Unit price') }}</th><th class="num">{{ __('Total') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach($ultima->itens as $item)
                                <tr>
                                    <td>{{ $item->tipo === 'peca' ? __('Part') : __('Service') }}</td>
                                    <td class="col-desc">{{ $item->descricao }}@if($item->peca) <span class="mono muted">({{ $item->peca->sku }})</span>@endif</td>
                                    <td class="num mono">{{ $item->quantidade }}</td>
                                    <td class="num mono">{{ Moeda::formatar($item->valor_unitario_centavos) }}</td>
                                    <td class="num mono"><strong>{{ Moeda::formatar($item->totalCentavos()) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="field-hint">{{ __('Changing a sent or approved quote creates a new version and cancels the previous link and approval.') }}</p>
            @else
                <p class="muted">{{ __('No quote yet.') }}</p>
            @endif

            @if($podeOrcar && $proxima !== 'orcar')
                <button type="button" class="btn btn-sec" data-overlay-open="modal-orcamento">{{ __('New quote / new version') }}</button>
            @endif
        </section>

        <section class="painel" aria-labelledby="sec-saida">
            <div class="painel-topo">
                <h2 id="sec-saida">{{ __('Exit report and checklist') }}</h2>
                <span class="selo {{ $saidaCompleto ? 'st-pronto' : 'st-alerta' }}">{{ __(':done of :total checked', ['done' => $saidaFeitos, 'total' => $saidaTotal]) }}</span>
            </div>
            @can('transicionar', $os)
                <form method="POST" action="{{ route('os.laudo.salvar', $os) }}">
                    @csrf
                    <div class="check-grid">
                        @foreach($checklistSaidaOpcoes as $chave => $label)
                            <label class="check-item">
                                <input type="checkbox" name="checklist_saida[{{ $chave }}]" value="1" @checked(! empty($os->checklist_saida[$chave])) @disabled($os->laudoTravado())>
                                <span>{{ __($label) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="campo">
                        <label for="laudo_tecnico">{{ __('Technical report (printed on the handover receipt)') }}</label>
                        <textarea id="laudo_tecnico" name="laudo_tecnico" class="textarea" rows="2" @readonly($os->laudoTravado())>{{ old('laudo_tecnico', $os->laudo_tecnico) }}</textarea>
                    </div>
                    <div class="grid-2">
                        <div class="campo">
                            <label for="observacoes_internas">{{ __('Internal notes (team only)') }}</label>
                            <textarea id="observacoes_internas" name="observacoes_internas" class="textarea" rows="2">{{ old('observacoes_internas', $os->observacoes_internas) }}</textarea>
                        </div>
                        <div class="campo">
                            <label for="mensagem_ao_cliente">{{ __('Message to the customer (public)') }}</label>
                            <textarea id="mensagem_ao_cliente" name="mensagem_ao_cliente" class="textarea" rows="2">{{ old('mensagem_ao_cliente', $os->mensagem_ao_cliente) }}</textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sec">{{ $os->laudoTravado() ? __('Save notes') : __('Save report and checklist') }}</button>
                </form>
            @endcan
        </section>
    </div>

    @if($temPagamentos)
        <div id="painel-payments" role="tabpanel" aria-labelledby="aba-payments" data-panel="payments" class="aba-painel {{ $aba === 'payments' ? 'is-active' : '' }}">
            @include('os._pagamentos')
        </div>
    @endif

    <div id="painel-files" role="tabpanel" aria-labelledby="aba-files" data-panel="files" class="aba-painel stack {{ $aba === 'files' ? 'is-active' : '' }}">
        <section class="painel" aria-labelledby="sec-fotos">
            <div class="painel-topo">
                <h2 id="sec-fotos">{{ __('Photos') }}</h2>
                <span class="muted">{{ __('Visible only to the team.') }}</span>
            </div>
            @if($os->fotos->isNotEmpty())
                <div class="fotos-grid">
                    @foreach($os->fotos as $foto)
                        <figure>
                            <img src="{{ route('fotos.show', $foto) }}" alt="{{ __('Photo of order :number', ['number' => $os->numeroFormatado()]) }}" width="160" height="110">
                            <form method="POST" action="{{ route('fotos.destroy', $foto) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="{{ __('Remove photo') }}" data-confirm-message="{{ __('The photo is removed from this order.') }}" data-confirm-label="{{ __('Remove') }}" data-confirm-danger>
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm btn-block">{{ __('Remove') }}</button>
                            </form>
                        </figure>
                    @endforeach
                </div>
            @else
                <p class="muted">{{ __('No photos attached.') }}</p>
            @endif
            <form method="POST" action="{{ route('os.fotos.store', $os) }}" enctype="multipart/form-data">
                @csrf
                <x-arquivo name="foto" id="foto" :label="__('Add photo')" :hint="__('JPG, PNG or WEBP. Up to 2 MB.')" />
                <button type="submit" class="btn btn-sec">{{ __('Upload photo') }}</button>
            </form>
        </section>

        <section class="painel" aria-labelledby="sec-documentos">
            <h2 id="sec-documentos">{{ __('Documents') }}</h2>
            <ul class="docs">
                @foreach([
                    [route('os.documentos.entrada', $os), __('Intake receipt (PDF)')],
                    [route('os.documentos.orcamento', $os), __('Quote (PDF)')],
                    [route('os.documentos.entrega', $os), __('Handover receipt (PDF)')],
                    [route('os.documentos.etiqueta', $os), __('60×40 label')],
                    [route('documentos.etiquetas.lote', ['ids' => [$os->id]]), __('A4 label sheet')],
                ] as [$url, $rotulo])
                    <li><a href="{{ $url }}" target="_blank" rel="noopener"><x-icon name="document" />{{ $rotulo }}</a></li>
                @endforeach
            </ul>
        </section>
    </div>

    <div id="painel-history" role="tabpanel" aria-labelledby="aba-history" data-panel="history" class="aba-painel {{ $aba === 'history' ? 'is-active' : '' }}">
        <section class="painel" aria-labelledby="sec-timeline">
            <h2 id="sec-timeline">{{ __('Timeline') }}</h2>
            <ul class="timeline">
                @foreach($eventos as $i => $evento)
                    <li class="{{ $i === 0 ? 'atual' : '' }}">
                        <div class="tl-head">
                            @if($evento->de_status && $evento->de_status === $evento->para_status)
                                {{ __('Entry') }} · {{ __(StatusOS::label($evento->para_status)) }}
                            @else
                                @if($evento->de_status){{ __(StatusOS::labelCurta($evento->de_status)) }} &rarr; @endif{{ __(StatusOS::label($evento->para_status)) }}
                            @endif
                        </div>
                        <div class="tl-meta mono">{{ $evento->created_at->format('d/m/Y H:i') }}@if($evento->usuario) · {{ $evento->usuario->name }}@endif</div>
                        @if($evento->nota)<div class="tl-nota">{{ $evento->nota }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

@if($os->podeEditarDados() && $user->can('update', $os))
    @include('os._editar')
@endif

@if($podeOrcar)
    @include('os._orcamento_modal')
@endif

@if(! empty($transicoes))
    <x-modal id="modal-status" :title="__('Change status')">
        <form method="POST" action="{{ route('os.transicionar', $os) }}" class="modal-form">
            @csrf
            <input type="hidden" name="_modal" value="modal-status">
            <div class="modal-body">
                @if($os->status === StatusOS::EM_CONSERTO && ! $saidaCompleto)
                    <div class="alert alert-error">{{ __('Complete the :total tests of the exit checklist (:done of :total) before moving to Ready.', ['total' => $saidaTotal, 'done' => $saidaFeitos]) }}</div>
                @endif
                @if($os->status === StatusOS::AGUARDANDO_APROVACAO)
                    <p class="muted">
                        @cannot('decidirOrcamento', $os)
                            {{ __('The owner or the front desk records the quote approval or refusal.') }}
                        @elseif($versaoEnviada)
                            {{ __('Did the customer answer by phone or WhatsApp? Moving to Approved records the approval of quote v:version in your name.', ['version' => $versaoEnviada->numero_versao]) }}
                        @else
                            {{ __('To approve, send the quote first (it can be R$ 0,00).') }}
                        @endcannot
                    </p>
                @endif
                <div class="campo">
                    <span class="rotulo">{{ __('Move to') }}</span>
                    @php
                        $destinosOpcoes = [];
                        foreach ($transicoes as $destino) { $destinosOpcoes[$destino] = __(StatusOS::label($destino)); }
                    @endphp
                    <x-combobox name="status" id="status" :label="__('Move to')" :options="$destinosOpcoes" :value="$transicoes[0]" />
                </div>
                <div class="campo">
                    <label for="nota">{{ __('Note (optional)') }}</label>
                    <input id="nota" name="nota" type="text" class="input" maxlength="1000">
                </div>
                <div class="campo">
                    <label for="motivo">{{ __('Cancellation reason (when cancelling)') }}</label>
                    <input id="motivo" name="motivo" type="text" class="input" maxlength="1000">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn">{{ __('Update status') }}</button>
            </div>
        </form>
    </x-modal>
@endif

@if($os->status === StatusOS::PRONTO && $user->can('entregar', $os))
    @php $faltaEntrega = $os->saldoRestanteCentavos(); @endphp
    <x-modal id="modal-entrega" :title="__('Record handover')">
        <form method="POST" action="{{ route('os.entregar', $os) }}" class="modal-form">
            @csrf
            <input type="hidden" name="_modal" value="modal-entrega">
            <div class="modal-body">
                <p><span class="selo {{ $faltaEntrega === 0 ? 'st-pronto' : 'st-alerta' }}" data-saldo-entrega>{{ $faltaEntrega === 0 ? __('Fully paid') : __(':amount left', ['amount' => Moeda::formatar($faltaEntrega)]) }}</span></p>
                @if($faltaEntrega > 0)
                    <p class="muted">{{ __('Receive the balance and confirm the handover in one step.') }}</p>
                    @php $formas = array_map(fn ($rotulo) => __($rotulo), $formasPagamento); @endphp
                    <div class="campo">
                        <span class="rotulo">{{ __('Balance payment method') }}</span>
                        <x-combobox name="forma_pagamento" id="forma_pagamento" :label="__('Balance payment method')" :options="$formas" :value="old('forma_pagamento', array_key_first($formas))" />
                    </div>
                    <div class="campo">
                        <label for="valor_recebido">{{ __('Amount received (R$)') }}</label>
                        <input id="valor_recebido" name="valor_recebido" type="text" class="input mono" required value="{{ Moeda::formatarInput($faltaEntrega) }}" data-mask="money">
                    </div>
                    <div class="campo">
                        <label for="observacao">{{ __('Note') }}</label>
                        <input id="observacao" name="observacao" type="text" class="input" maxlength="500">
                    </div>
                @else
                    <p class="muted">{{ $os->totalAPagarCentavos() === 0 ? __('Nothing to charge: the handover is recorded at R$ 0,00.') : __('Nothing left to receive.') }}</p>
                @endif
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-overlay-close>{{ __('Cancel') }}</button>
                <button type="submit" class="btn">{{ __('Confirm handover') }}</button>
            </div>
        </form>
    </x-modal>
@endif
@endsection
