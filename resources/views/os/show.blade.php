@extends('layouts.app')
@section('content')
<div class="container-page">
    <p style="margin:16px 0 0;"><a class="nav-link" href="{{ route('painel') }}" style="padding-left:0;">&larr; Voltar ao painel</a></p>

    <div class="page-header" style="align-items:flex-start;">
        <div>
            <p class="eyebrow">Ordem de serviço</p>
            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                <h1 class="page-title">{{ $os->numeroFormatado() }}</h1>
                <span class="stamp stamp-{{ $os->status }}">{{ $os->statusLabel() }}</span>
                @if($os->prioridade === 'urgente')
                    <span class="stamp" style="color:#121B17; border-color:#E5B80B; background: rgba(229,184,11,0.18);">Urgente</span>
                @endif
            </div>
            <p class="muted" style="margin:8px 0 0;">{{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }} · <span class="valor">{{ $os->diasNaBancada() }}&nbsp;dia(s) na bancada</span></p>
        </div>
    </div>

    @if($os->os_original_id)
        <div class="alert" role="status">Reabertura por garantia da <a href="{{ route('os.show', $os->os_original_id) }}">OS original #{{ $os->os_original_id }}</a>.</div>
    @endif

    <div class="stack">
        <section class="ficha ficha-pad faixa-status faixa-{{ $os->status }}" aria-labelledby="sec-resumo">
            <h2 id="sec-resumo" class="section-title">Resumo</h2>
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                <div>
                    <p class="eyebrow">Cliente</p>
                    <p style="margin:0 0 4px; font-weight:500;">{{ $os->cliente->nome }}</p>
                    <p class="muted" style="margin:0; font-size:0.9rem;">WhatsApp: {{ $os->cliente->whatsapp ?: '—' }} @if($os->cliente->email) · {{ $os->cliente->email }} @endif</p>
                </div>
                <div>
                    <p class="eyebrow">Aparelho</p>
                    <p style="margin:0 0 4px;">{{ $os->aparelho->tipo }} {{ $os->aparelho->marca }} {{ $os->aparelho->modelo }}</p>
                    <p class="muted" style="margin:0; font-size:0.9rem;">
                        @if($os->aparelho->serie_imei) Série/IMEI: <span class="mono">{{ $os->aparelho->serie_imei }}</span> @endif
                        @if($os->aparelho->cor) · Cor: {{ $os->aparelho->cor }} @endif
                    </p>
                </div>
                <div>
                    <p class="eyebrow">Acompanhamento</p>
                    <p style="margin:0 0 4px;">Técnico: {{ $os->tecnico->name ?? 'Não definido' }}</p>
                    <p class="muted" style="margin:0; font-size:0.9rem;">Prazo estimado: {{ $os->prazo_estimado?->format('d/m/Y') ?: '—' }}</p>
                </div>
            </div>
            <hr class="picote">
            <p style="margin:0 0 8px;"><strong>Defeito relatado:</strong> {{ $os->defeito_relatado }}</p>
            <p style="margin:0 0 8px;"><strong>Acessórios:</strong> {{ $os->aparelho->acessorios ?: 'Nenhum informado.' }}</p>
            <p style="margin:0 0 8px;"><strong>Informou senha/padrão:</strong> {{ $os->informou_senha ? 'Sim (não registrada)' : 'Não' }}</p>
            @if($os->observacoes_internas)
                <p style="margin:0 0 8px;"><strong>Observações internas:</strong> {{ $os->observacoes_internas }}</p>
            @endif
            @if($os->mensagem_ao_cliente)
                <p style="margin:0;"><strong>Mensagem ao cliente:</strong> {{ $os->mensagem_ao_cliente }}</p>
            @endif
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-checklist">
            <h2 id="sec-checklist" class="section-title">Checklist de entrada</h2>
            <ul style="list-style:none; padding:0; margin:0; display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 8px;">
                @foreach($checklistOpcoes as $chave => $label)
                    @php $marcado = ! empty($os->checklist_estado[$chave]); @endphp
                    <li style="display:flex; gap:10px; align-items:center;">
                        <span aria-hidden="true" style="width:16px; height:16px; flex:none; border:1.5px solid {{ $marcado ? 'var(--copper)' : 'var(--hairline)' }}; background: {{ $marcado ? 'var(--copper)' : 'transparent' }}; border-radius:2px; display:inline-block;"></span>
                        <span style="{{ $marcado ? 'font-weight:600;' : 'color:var(--ink-muted);' }}">{{ $label }}<span class="sr-only">{{ $marcado ? ' (marcado)' : ' (não marcado)' }}</span></span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-status">
            <h2 id="sec-status" class="section-title">Status</h2>
            @if(!empty($transicoes))
                <form method="POST" action="{{ route('os.transicionar', $os) }}" class="stack" style="max-width: 480px;">
                    @csrf
                    <div class="field" style="margin:0;">
                        <label for="status">Mover para</label>
                        <select id="status" name="status">
                            @foreach($transicoes as $destino)
                                <option value="{{ $destino }}">{{ \App\Domain\OS\StatusOS::label($destino) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field" style="margin:0;">
                        <label for="nota">Nota (opcional)</label>
                        <input id="nota" name="nota" type="text" maxlength="1000">
                    </div>
                    <div class="field" style="margin:0;">
                        <label for="motivo">Motivo do cancelamento (se cancelar)</label>
                        <input id="motivo" name="motivo" type="text" maxlength="1000">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Atualizar status</button>
                    </div>
                </form>
            @else
                <p class="muted" style="margin:0;">Esta OS está encerrada.</p>
            @endif
        </section>

        @if($os->status === \App\Domain\OS\StatusOS::PRONTO)
        <section class="ficha ficha-pad" aria-labelledby="sec-entrega">
            <h2 id="sec-entrega" class="section-title">Registrar entrega</h2>
            <form method="POST" action="{{ route('os.entregar', $os) }}" class="stack" style="max-width: 480px;">
                @csrf
                <div class="field" style="margin:0;">
                    <label for="forma_pagamento">Forma de pagamento</label>
                    <select id="forma_pagamento" name="forma_pagamento" required>
                        <option value="pix">Pix</option>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao_debito">Cartão de débito</option>
                        <option value="cartao_credito">Cartão de crédito</option>
                        <option value="outro">Outro</option>
                    </select>
                </div>
                <div class="field" style="margin:0;">
                    <label for="valor_recebido">Valor recebido (R$)</label>
                    <input id="valor_recebido" name="valor_recebido" type="text" required placeholder="0,00" inputmode="decimal">
                </div>
                <div class="field" style="margin:0;">
                    <label for="observacao">Observação</label>
                    <input id="observacao" name="observacao" type="text">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Confirmar entrega</button>
                </div>
            </form>
        </section>
        @endif

        @if($os->status === \App\Domain\OS\StatusOS::ENTREGUE)
        <section class="ficha ficha-pad" aria-labelledby="sec-garantia">
            <h2 id="sec-garantia" class="section-title">Garantia</h2>
            <p class="muted" style="margin-top:0;">A reabertura cria uma nova OS vinculada a esta, com o histórico preservado.</p>
            <form method="POST" action="{{ route('os.garantia', $os) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Reabrir por garantia" data-confirm-message="Isso vai criar uma nova OS vinculada. Confirmar?" data-confirm-label="Reabrir">
                @csrf
                <button type="submit" class="btn btn-secondary">Reabrir por garantia</button>
            </form>
        </section>
        @endif

        <section class="ficha ficha-pad" aria-labelledby="sec-fotos">
            <h2 id="sec-fotos" class="section-title">Fotos</h2>
            <div style="display:flex;gap:12px;flex-wrap:wrap; margin-bottom:16px;">
                @forelse($os->fotos as $foto)
                    <figure style="margin:0; width:160px;">
                        <img src="{{ route('fotos.show', $foto) }}" alt="Foto da OS {{ $os->numeroFormatado() }}" width="160" height="160" style="width:160px; height:160px; object-fit:cover; border-radius:4px; border:1px solid var(--hairline); background:var(--canvas);">
                        <form method="POST" action="{{ route('fotos.destroy', $foto) }}" style="margin-top:6px;" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Remover foto" data-confirm-message="A foto será removida desta OS." data-confirm-label="Remover">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm" style="width:100%;">Remover</button>
                        </form>
                    </figure>
                @empty
                    <p class="muted" style="margin:0;">Nenhuma foto.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('os.fotos.store', $os) }}" enctype="multipart/form-data" class="cluster" style="align-items:flex-end;">
                @csrf
                <div class="field" style="margin:0; min-width:240px; flex:1;">
                    <label for="foto">Adicionar foto</label>
                    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                    <p class="field-hint">JPG, PNG ou WEBP. Até 2 MB.</p>
                </div>
                <button type="submit" class="btn btn-secondary">Enviar foto</button>
            </form>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-orcamento">
            <h2 id="sec-orcamento" class="section-title">Orçamento</h2>
            @php $ultima = $os->ultimaVersaoOrcamento(); @endphp
            @if($ultima)
                <p style="margin-top:0;">Versão atual: <span class="mono">{{ $ultima->numero_versao }}</span> — {{ $ultima->status }} — Total: <span class="valor">R$&nbsp;{{ number_format($ultima->total_centavos / 100, 2, ',', '.') }}</span></p>
                @if($ultima->token_publico)
                    <p>Link público: <a href="{{ route('orcamento.publico', $ultima->token_publico) }}" style="word-break:break-all;">{{ route('orcamento.publico', $ultima->token_publico) }}</a></p>
                @endif
                @if($ultima->status === \App\Models\VersaoOrcamento::STATUS_RASCUNHO)
                    <form method="POST" action="{{ route('os.orcamento.enviar', [$os, $ultima]) }}" style="margin-bottom:16px;">
                        @csrf
                        <button type="submit" class="btn btn-primary">Enviar orçamento ao cliente</button>
                    </form>
                @endif
                <div class="table-wrap"><table class="data orcamento-table">
                    <thead><tr><th>Tipo</th><th class="col-desc">Descrição</th><th class="valor col-qtd">Qtd.</th><th class="valor col-unit">Unitário</th><th class="valor">Total</th></tr></thead>
                    <tbody>
                    @foreach($ultima->itens as $item)
                        <tr>
                            <td>{{ $item->tipo === 'peca' ? 'Peça' : 'Serviço' }}</td>
                            <td class="col-desc">
                                <span class="item-desc">{{ $item->descricao }}</span>
                                <span class="muted item-meta-mobile">{{ $item->quantidade }} x <span class="valor">R$&nbsp;{{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</span></span>
                            </td>
                            <td class="valor col-qtd">{{ $item->quantidade }}</td>
                            <td class="valor col-unit">R$&nbsp;{{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</td>
                            <td class="valor">R$&nbsp;{{ number_format($item->totalCentavos() / 100, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            @else
                <p class="muted">Nenhum orçamento ainda.</p>
            @endif

            @can('orcar', $os)
            <details style="margin-top:16px;">
                <summary class="btn btn-secondary" style="display:inline-flex; cursor:pointer;">Novo orçamento / nova versão</summary>
                <form method="POST" action="{{ route('os.orcamento.salvar', $os) }}" class="stack" style="margin-top:16px;">
                    @csrf
                    <div id="itens-orcamento" class="stack">
                        <div class="item-orcamento ficha ficha-pad" style="background:var(--canvas);">
                            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px;">
                                <div class="field" style="margin:0;">
                                    <label>Tipo
                                        <select name="itens[0][tipo]">
                                            <option value="servico">Serviço</option>
                                            <option value="peca">Peça</option>
                                        </select>
                                    </label>
                                </div>
                                <div class="field" style="margin:0;">
                                    <label>Descrição <input name="itens[0][descricao]" type="text" required></label>
                                </div>
                                <div class="field" style="margin:0;">
                                    <label>Qtd. <input name="itens[0][quantidade]" type="number" min="1" value="1" required></label>
                                </div>
                                <div class="field" style="margin:0;">
                                    <label>Valor unitário (R$) <input name="itens[0][valor_unitario]" type="text" required placeholder="0,00" inputmode="decimal"></label>
                                </div>
                                <div class="field" style="margin:0;">
                                    <label>Custo (R$, opcional) <input name="itens[0][custo]" type="text" placeholder="0,00" inputmode="decimal"></label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
                        <div class="field" style="margin:0;">
                            <label for="desconto_tipo">Desconto</label>
                            <select id="desconto_tipo" name="desconto_tipo">
                                <option value="">Sem desconto</option>
                                <option value="valor">Valor (R$)</option>
                                <option value="percentual">Percentual (%)</option>
                            </select>
                        </div>
                        <div class="field" style="margin:0;">
                            <label for="desconto_valor">Valor do desconto</label>
                            <input id="desconto_valor" name="desconto_valor" type="text" inputmode="decimal">
                        </div>
                        <div class="field" style="margin:0;">
                            <label for="garantia_dias">Garantia (dias)</label>
                            <input id="garantia_dias" name="garantia_dias" type="number" min="0" value="{{ $os->garantia_dias ?? $os->loja->garantia_padrao_dias }}">
                        </div>
                        <div class="field" style="margin:0;">
                            <label for="prazo_entrega_dias">Prazo de entrega (dias)</label>
                            <input id="prazo_entrega_dias" name="prazo_entrega_dias" type="number" min="0">
                        </div>
                    </div>
                    <div class="field" style="margin:0;">
                        <label for="observacoes_orcamento">Observações</label>
                        <textarea id="observacoes_orcamento" name="observacoes" rows="2"></textarea>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Salvar orçamento</button>
                    </div>
                </form>
            </details>
            @endcan
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-documentos">
            <h2 id="sec-documentos" class="section-title">Documentos</h2>
            <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px;">
                <li><a class="btn btn-secondary" href="{{ route('os.documentos.entrada', $os) }}" target="_blank" rel="noopener">Comprovante de entrada (PDF)</a></li>
                <li><a class="btn btn-secondary" href="{{ route('os.documentos.orcamento', $os) }}" target="_blank" rel="noopener">Orçamento (PDF)</a></li>
                <li><a class="btn btn-secondary" href="{{ route('os.documentos.entrega', $os) }}" target="_blank" rel="noopener">Termo de entrega (PDF)</a></li>
                <li><a class="btn btn-secondary" href="{{ route('os.documentos.etiqueta', $os) }}" target="_blank" rel="noopener">Etiqueta (PDF)</a></li>
            </ul>
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-avisar">
            <h2 id="sec-avisar" class="section-title">Avisar cliente</h2>
            @php
                $msg = $os->mensagem_ao_cliente ?: "Olá, {$os->cliente->nome}! Aqui é da {$os->loja->nome}. Sua OS {$os->numeroFormatado()} está com status: {$os->statusLabel()}.";
                $wa = $os->cliente->whatsappSomenteDigitos();
                $waLink = $wa ? 'https://wa.me/55'.$wa.'?text='.urlencode($msg) : null;
            @endphp
            <div class="field">
                <label for="msg-whatsapp" class="field-label">Mensagem para o cliente</label>
                <textarea id="msg-whatsapp" rows="3">{{ $msg }}</textarea>
            </div>
            @if($waLink)
                <p style="margin:0;"><a id="link-whatsapp" class="btn btn-primary" href="{{ $waLink }}" target="_blank" rel="noopener">Avisar no WhatsApp</a></p>
            @else
                <p class="muted" style="margin:0;">Cadastre o WhatsApp do cliente para enviar a mensagem.</p>
            @endif
        </section>

        <section class="ficha ficha-pad" aria-labelledby="sec-timeline">
            <h2 id="sec-timeline" class="section-title">Linha do tempo</h2>
            <ol style="list-style:none; padding:0; margin:0; display:grid; gap:12px;">
                @foreach($os->eventos->sortBy('created_at') as $evento)
                    <li style="border-left:2px solid var(--hairline); padding-left:12px;">
                        <p style="margin:0; font-weight:500;">{{ \App\Domain\OS\StatusOS::label($evento->para_status) }}</p>
                        <p class="muted" style="margin:2px 0 0; font-size:0.85rem;">
                            <span class="mono">{{ $evento->created_at->format('d/m/Y H:i') }}</span>
                            @if($evento->usuario) · {{ $evento->usuario->name }} @endif
                        </p>
                        @if($evento->nota) <p style="margin:6px 0 0; font-size:0.92rem;">{{ $evento->nota }}</p> @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</div>
@endsection
