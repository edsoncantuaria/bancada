@extends('layouts.app')
@section('content')
<div>
    <p><a href="{{ route('painel') }}">Voltar ao painel</a></p>
    <h1>{{ $os->numeroFormatado() }} — {{ $os->aparelho->descricaoCurta() ?: 'Aparelho' }}</h1>
    <p>Status: <strong>{{ $os->statusLabel() }}</strong> · Prioridade: {{ $os->prioridade === 'urgente' ? 'Urgente' : 'Normal' }} · {{ $os->diasNaBancada() }} dia(s) na bancada</p>

    @if($os->os_original_id)
        <p>Reabertura por garantia da <a href="{{ route('os.show', $os->os_original_id) }}">OS original</a>.</p>
    @endif

    <section>
        <h2>Resumo</h2>
        <p><strong>Cliente:</strong> {{ $os->cliente->nome }} · WhatsApp: {{ $os->cliente->whatsapp ?: '—' }} · {{ $os->cliente->email ?: '' }}</p>
        <p><strong>Aparelho:</strong> {{ $os->aparelho->tipo }} {{ $os->aparelho->marca }} {{ $os->aparelho->modelo }} @if($os->aparelho->serie_imei) · Série/IMEI: {{ $os->aparelho->serie_imei }} @endif @if($os->aparelho->cor) · Cor: {{ $os->aparelho->cor }} @endif</p>
        <p><strong>Acessórios:</strong> {{ $os->aparelho->acessorios ?: 'Nenhum informado.' }}</p>
        <p><strong>Defeito relatado:</strong> {{ $os->defeito_relatado }}</p>
        <p><strong>Informou senha/padrão:</strong> {{ $os->informou_senha ? 'Sim (não registrada)' : 'Não' }}</p>
        <p><strong>Prazo estimado:</strong> {{ $os->prazo_estimado?->format('d/m/Y') ?: '—' }}</p>
        <p><strong>Técnico:</strong> {{ $os->tecnico->name ?? 'Não definido' }}</p>
        @if($os->observacoes_internas)
            <p><strong>Observações internas:</strong> {{ $os->observacoes_internas }}</p>
        @endif
        @if($os->mensagem_ao_cliente)
            <p><strong>Mensagem ao cliente:</strong> {{ $os->mensagem_ao_cliente }}</p>
        @endif
    </section>

    <section>
        <h2>Checklist de entrada</h2>
        <ul>
            @foreach($checklistOpcoes as $chave => $label)
                <li>{{ !empty($os->checklist_estado[$chave]) ? '[x]' : '[ ]' }} {{ $label }}</li>
            @endforeach
        </ul>
    </section>

    <section>
        <h2>Status</h2>
        @if(!empty($transicoes))
            <form method="POST" action="{{ route('os.transicionar', $os) }}">
                @csrf
                <label for="status">Mover para</label>
                <select id="status" name="status">
                    @foreach($transicoes as $destino)
                        <option value="{{ $destino }}">{{ \App\Domain\OS\StatusOS::label($destino) }}</option>
                    @endforeach
                </select>
                <label for="nota">Nota (opcional)</label>
                <input id="nota" name="nota" type="text" maxlength="1000">
                <label for="motivo">Motivo do cancelamento (se cancelar)</label>
                <input id="motivo" name="motivo" type="text" maxlength="1000">
                <button type="submit">Atualizar status</button>
            </form>
        @else
            <p>Esta OS está encerrada.</p>
        @endif
    </section>

    @if($os->status === \App\Domain\OS\StatusOS::PRONTO)
    <section>
        <h2>Registrar entrega</h2>
        <form method="POST" action="{{ route('os.entregar', $os) }}">
            @csrf
            <label for="forma_pagamento">Forma de pagamento</label>
            <select id="forma_pagamento" name="forma_pagamento" required>
                <option value="pix">Pix</option>
                <option value="dinheiro">Dinheiro</option>
                <option value="cartao_debito">Cartão de débito</option>
                <option value="cartao_credito">Cartão de crédito</option>
                <option value="outro">Outro</option>
            </select>
            <label for="valor_recebido">Valor recebido (R$)</label>
            <input id="valor_recebido" name="valor_recebido" type="text" required placeholder="0,00">
            <label for="observacao">Observação</label>
            <input id="observacao" name="observacao" type="text">
            <button type="submit">Confirmar entrega</button>
        </form>
    </section>
    @endif

    @if($os->status === \App\Domain\OS\StatusOS::ENTREGUE)
    <section>
        <h2>Garantia</h2>
        <form method="POST" action="{{ route('os.garantia', $os) }}">
            @csrf
            <button type="submit">Reabrir por garantia</button>
        </form>
    </section>
    @endif

    <section>
        <h2>Fotos</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            @forelse($os->fotos as $foto)
                <div>
                    <img src="{{ route('fotos.show', $foto) }}" alt="Foto da OS {{ $os->numeroFormatado() }}" width="160">
                    <form method="POST" action="{{ route('fotos.destroy', $foto) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Remover</button>
                    </form>
                </div>
            @empty
                <p>Nenhuma foto.</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('os.fotos.store', $os) }}" enctype="multipart/form-data">
            @csrf
            <label for="foto">Adicionar foto</label>
            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
            <button type="submit">Enviar foto</button>
        </form>
    </section>

    <section>
        <h2>Orçamento</h2>
        @php $ultima = $os->ultimaVersaoOrcamento(); @endphp
        @if($ultima)
            <p>Versão atual: {{ $ultima->numero_versao }} — {{ $ultima->status }} — Total: R$ {{ number_format($ultima->total_centavos / 100, 2, ',', '.') }}</p>
            @if($ultima->token_publico)
                <p>Link público: <a href="{{ route('orcamento.publico', $ultima->token_publico) }}">{{ route('orcamento.publico', $ultima->token_publico) }}</a></p>
            @endif
            @if($ultima->status === \App\Models\VersaoOrcamento::STATUS_RASCUNHO)
                <form method="POST" action="{{ route('os.orcamento.enviar', [$os, $ultima]) }}">
                    @csrf
                    <button type="submit">Enviar orçamento ao cliente</button>
                </form>
            @endif
            <div class="table-wrap"><table class="data">
                <thead><tr><th>Tipo</th><th>Descrição</th><th>Qtd.</th><th>Unitário</th><th>Total</th></tr></thead>
                <tbody>
                @foreach($ultima->itens as $item)
                    <tr>
                        <td>{{ $item->tipo === 'peca' ? 'Peça' : 'Serviço' }}</td>
                        <td>{{ $item->descricao }}</td>
                        <td>{{ $item->quantidade }}</td>
                        <td>R$ {{ number_format($item->valor_unitario_centavos / 100, 2, ',', '.') }}</td>
                        <td>R$ {{ number_format($item->totalCentavos() / 100, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
    </div>
        @else
            <p>Nenhum orçamento ainda.</p>
        @endif

        @can('orcar', $os)
        <details>
            <summary>Novo orçamento / nova versão</summary>
            <form method="POST" action="{{ route('os.orcamento.salvar', $os) }}">
                @csrf
                <div id="itens-orcamento">
                    <div class="item-orcamento">
                        <label>Tipo
                            <select name="itens[0][tipo]">
                                <option value="servico">Serviço</option>
                                <option value="peca">Peça</option>
                            </select>
                        </label>
                        <label>Descrição <input name="itens[0][descricao]" type="text" required></label>
                        <label>Qtd. <input name="itens[0][quantidade]" type="number" min="1" value="1" required></label>
                        <label>Valor unitário (R$) <input name="itens[0][valor_unitario]" type="text" required placeholder="0,00"></label>
                        <label>Custo (R$, opcional) <input name="itens[0][custo]" type="text" placeholder="0,00"></label>
                    </div>
                </div>
                <label for="desconto_tipo">Desconto</label>
                <select id="desconto_tipo" name="desconto_tipo">
                    <option value="">Sem desconto</option>
                    <option value="valor">Valor (R$)</option>
                    <option value="percentual">Percentual (%)</option>
                </select>
                <label for="desconto_valor">Valor do desconto</label>
                <input id="desconto_valor" name="desconto_valor" type="text">
                <label for="garantia_dias">Garantia (dias)</label>
                <input id="garantia_dias" name="garantia_dias" type="number" min="0" value="{{ $os->garantia_dias ?? $os->loja->garantia_padrao_dias }}">
                <label for="prazo_entrega_dias">Prazo de entrega (dias)</label>
                <input id="prazo_entrega_dias" name="prazo_entrega_dias" type="number" min="0">
                <label for="observacoes_orcamento">Observações</label>
                <textarea id="observacoes_orcamento" name="observacoes" rows="2"></textarea>
                <button type="submit">Salvar orçamento</button>
            </form>
        </details>
        @endcan
    </section>

    <section>
        <h2>Documentos</h2>
        <ul>
            <li><a href="{{ route('os.documentos.entrada', $os) }}" target="_blank">Comprovante de entrada (PDF)</a></li>
            <li><a href="{{ route('os.documentos.orcamento', $os) }}" target="_blank">Orçamento (PDF)</a></li>
            <li><a href="{{ route('os.documentos.entrega', $os) }}" target="_blank">Termo de entrega (PDF)</a></li>
            <li><a href="{{ route('os.documentos.etiqueta', $os) }}" target="_blank">Etiqueta (PDF)</a></li>
        </ul>
    </section>

    <section>
        <h2>Avisar cliente</h2>
        @php
            $msg = $os->mensagem_ao_cliente ?: "Olá, {$os->cliente->nome}! Aqui é da {$os->loja->nome}. Sua OS {$os->numeroFormatado()} está com status: {$os->statusLabel()}.";
            $wa = $os->cliente->whatsappSomenteDigitos();
            $waLink = $wa ? 'https://wa.me/55'.$wa.'?text='.urlencode($msg) : null;
        @endphp
        <label for="msg-whatsapp" class="field-label">Mensagem para o cliente</label>
        <textarea id="msg-whatsapp" rows="3" style="width:100%;">{{ $msg }}</textarea>
        @if($waLink)
            <p><a id="link-whatsapp" href="{{ $waLink }}" target="_blank" rel="noopener">Avisar no WhatsApp</a></p>
        @else
            <p>Cadastre o WhatsApp do cliente para enviar a mensagem.</p>
        @endif
    </section>

    <section>
        <h2>Linha do tempo</h2>
        <ol>
            @foreach($os->eventos->sortBy('created_at') as $evento)
                <li>
                    <strong>{{ \App\Domain\OS\StatusOS::label($evento->para_status) }}</strong>
                    — {{ $evento->created_at->format('d/m/Y H:i') }}
                    @if($evento->usuario) · {{ $evento->usuario->name }} @endif
                    @if($evento->nota) <div>{{ $evento->nota }}</div> @endif
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endsection
