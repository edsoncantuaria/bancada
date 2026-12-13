@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Controle de bancada</div>
        <h1>
            Estoque de peças
            <span class="info">
                <button type="button" class="info-btn" aria-expanded="false" aria-label="Como funciona a baixa automática"><span aria-hidden="true">i</span></button>
                <span class="popover" hidden>
                    Ao aprovar o orçamento, a peça vinculada fica <strong>reservada</strong> para a OS. Ao mover a OS para <strong>06 Pronto</strong>, a baixa do saldo é automática e gera alerta quando ficar abaixo do mínimo.
                </span>
            </span>
        </h1>
        <p class="page-lead">Saldo atual, mínimo configurado, reservas por OS e baixa automática ao concluir o conserto.</p>
    </div>
    <div class="head-actions">
        <button type="button" class="btn btn-sec" data-modal-open="modal-nova-peca">+ Nova peça</button>
        @if($todasPecas->isNotEmpty())
            <button type="button" class="btn" data-modal-open="modal-entrada-peca">+ Registrar entrada</button>
        @endif
    </div>
</div>

<section class="kpi-grid cols-3" aria-label="Resumo do estoque">
    <div class="kpi">
        <div class="kpi-rot">Peças cadastradas</div>
        <div class="kpi-num tnum" data-count-up="{{ $totalItens }}">{{ $totalItens }}</div>
        <div class="kpi-sub">Telas, baterias, conectores e insumos</div>
    </div>
    <div class="kpi destaque">
        <div class="kpi-rot">Abaixo do mínimo</div>
        <div class="kpi-num accent tnum" data-count-up="{{ $totalAlerta }}">{{ $totalAlerta }}</div>
        <div class="kpi-sub">Precisam de reposição no fornecedor</div>
    </div>
    <div class="kpi destaque">
        <div class="kpi-rot">Sem estoque</div>
        <div class="kpi-num accent tnum" data-count-up="{{ $totalZeradas }}">{{ $totalZeradas }}</div>
        <div class="kpi-sub">Saldo zerado na bancada</div>
    </div>
</section>

<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:22px 0 14px">
    <div class="seg" role="group" aria-label="Filtrar peças">
        <a href="{{ route('pecas.index') }}" class="{{ $filtro !== 'alerta' ? 'ativo' : '' }}">Todas as peças ({{ $totalItens }})</a>
        <a href="{{ route('pecas.index', ['filtro' => 'alerta']) }}" class="{{ $filtro === 'alerta' ? 'ativo' : '' }}">Somente em alerta ({{ $totalAlerta }})</a>
    </div>
    <span class="mono muted" style="font-size:12px">SALDO / MÍNIMO EM UNIDADES</span>
</div>

<div class="table-wrap" tabindex="0">
    <table class="tbl">
        <thead>
            <tr>
                <th>Código</th>
                <th>Peça / Reserva</th>
                <th class="num">Saldo / Mín.</th>
                <th>Situação</th>
                <th class="num">Preço venda</th>
                <th class="num">Ação</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pecas as $peca)
                @php
                    $res = $reservasPorPeca->get($peca->id, collect())->first();
                @endphp
                <tr>
                    <td class="mono"><strong>{{ $peca->sku }}</strong></td>
                    <td>
                        <strong>{{ $peca->nome }}</strong>
                        <div class="muted" style="font-size:12.5px">
                            {{ $peca->categoria ?: 'Peça' }}
                            @if($res && $res->ordemServico)
                                · Reservada p/ <a href="{{ route('os.show', $res->ordemServico) }}" class="mono">{{ $res->ordemServico->numeroFormatado() }}</a>
                            @endif
                        </div>
                    </td>
                    <td class="num mono"><strong>{{ $peca->saldo }}</strong> / {{ $peca->minimo }}</td>
                    <td>
                        @if($peca->semEstoque())
                            <span class="selo st-alerta">SEM ESTOQUE</span>
                        @elseif($peca->emAlerta())
                            <span class="selo st-alerta">ABAIXO DO MÍNIMO</span>
                        @else
                            <span class="selo st-pronto">EM DIA</span>
                        @endif
                    </td>
                    <td class="num mono">R$&nbsp;{{ number_format($peca->venda_centavos / 100, 2, ',', '.') }}</td>
                    <td class="num">
                        <button type="button" class="btn btn-sec btn-sm"
                            data-entrada-action="{{ route('pecas.entrada', $peca) }}"
                            data-entrada-label="{{ $peca->sku }} — {{ $peca->nome }}"
                            data-modal-open="modal-entrada-peca">+ Entrada</button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted" style="text-align:center;padding:24px">
                        {{ $filtro === 'alerta' ? 'Nenhuma peça em alerta de estoque.' : 'Nenhuma peça cadastrada ainda.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<section class="grid-pecas-bottom" style="margin-top:22px">
    <div class="ficha">
        <div class="sec-title">
            <h2>Últimas movimentações</h2>
            <span class="mono muted" style="font-size:11.5px">BAIXAS AUTOMÁTICAS E ENTRADAS</span>
        </div>
        @if($movimentacoes->isNotEmpty())
            <div class="table-wrap" tabindex="0" style="border:none">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Peça</th>
                            <th>Tipo</th>
                            <th class="num">Qtd</th>
                            <th>Origem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($movimentacoes as $mov)
                            <tr>
                                <td class="mono" style="font-size:12.5px">{{ $mov->created_at->format('d/m H:i') }}</td>
                                <td>{{ $mov->peca->nome ?? '—' }}</td>
                                <td style="font-size:13px">{{ $mov->tipoLabel() }}</td>
                                <td class="num mono" style="font-weight:600;color:{{ $mov->quantidade < 0 ? 'var(--accent)' : 'var(--ink)' }}">
                                    {{ $mov->quantidade > 0 ? '+'.$mov->quantidade : ($mov->quantidade === 0 ? '—' : $mov->quantidade) }}
                                </td>
                                <td class="mono muted" style="font-size:12.5px">{{ $mov->referencia ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="muted" style="font-size:14px">Nenhuma movimentação registrada ainda.</p>
        @endif
    </div>

    <div class="ficha">
        <div class="sec-title">
            <h2>Peças mais usadas (30 dias)</h2>
        </div>
        @php $maxUso = max(1, (int) ($maisUsadas->max('total_usado') ?? 1)); @endphp
        @forelse($maisUsadas as $idx => $item)
            <div class="bar-row">
                <div class="bar-meta">
                    <span>{{ $item->nome }}</span>
                    <span class="mono">{{ $item->total_usado }} un.</span>
                </div>
                <div class="bar-track">
                    <div class="bar-fill {{ $idx === 0 ? 'accent' : '' }}" style="width:{{ round(($item->total_usado / $maxUso) * 100) }}%"></div>
                </div>
            </div>
        @empty
            <p class="muted" style="font-size:14px">Sem baixas automáticas nos últimos 30 dias.</p>
        @endforelse
    </div>
</section>

{{-- Modal Registrar Entrada --}}
@if($todasPecas->isNotEmpty())
<div id="modal-entrada-peca" class="modal-backdrop" data-modal-dialog role="dialog" aria-modal="true" aria-labelledby="t-epeca" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="t-epeca">Registrar entrada de peça</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Fechar">&times;</button>
        </div>
        <form id="form-entrada-peca" method="POST" action="{{ route('pecas.entrada', $todasPecas->first()) }}">
            @csrf
            <div class="campo">
                <label for="ent-peca-select">Peça</label>
                <p id="ent-peca-nome" class="mono muted" style="font-size:12.5px;margin:0 0 4px">{{ $todasPecas->first()->sku }} — {{ $todasPecas->first()->nome }}</p>
                @php
                    $entradaOpcoes = [];
                    foreach ($todasPecas as $p) { $entradaOpcoes[route('pecas.entrada', $p)] = $p->sku.' — '.$p->nome.' (saldo '.$p->saldo.')'; }
                @endphp
                <x-combobox name="" id="ent-peca-select" label="Peça" :options="$entradaOpcoes" :value="route('pecas.entrada', $todasPecas->first())" :search="true" input-attrs="data-entrada-select" />
            </div>
            <div class="campo">
                <label for="ent-peca-qtd">Quantidade recebida</label>
                <input id="ent-peca-qtd" name="quantidade" class="input mono" type="number" min="1" value="3" required>
            </div>
            <div class="campo">
                <label for="ent-peca-ref">Nota / Fornecedor (opcional)</label>
                <input id="ent-peca-ref" name="referencia" class="input" type="text" placeholder="Ex.: NF 4910 · Distribuidora Centro">
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-modal-close>Cancelar</button>
                <button type="submit" class="btn">Confirmar entrada</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Modal Nova Peça --}}
<div id="modal-nova-peca" class="modal-backdrop" data-modal-dialog role="dialog" aria-modal="true" aria-labelledby="t-npeca" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="t-npeca">Cadastrar nova peça</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Fechar">&times;</button>
        </div>
        <form method="POST" action="{{ route('pecas.store') }}">
            @csrf
            <div class="grid-2">
                <div class="campo">
                    <label for="np-sku">Código (SKU)</label>
                    <input id="np-sku" name="sku" class="input mono" type="text" placeholder="PEC-009" required>
                </div>
                <div class="campo">
                    <label for="np-cat">Categoria</label>
                    <input id="np-cat" name="categoria" class="input" type="text" placeholder="Tela, Bateria, Conector...">
                </div>
            </div>
            <div class="campo">
                <label for="np-nome">Nome da peça</label>
                <input id="np-nome" name="nome" class="input" type="text" placeholder="Ex.: Bateria Moto G84" required>
            </div>
            <div class="grid-2">
                <div class="campo">
                    <label for="np-saldo">Saldo inicial</label>
                    <input id="np-saldo" name="saldo" class="input mono" type="number" min="0" value="2" required>
                </div>
                <div class="campo">
                    <label for="np-minimo">Estoque mínimo</label>
                    <input id="np-minimo" name="minimo" class="input mono" type="number" min="0" value="2" required>
                </div>
                <div class="campo">
                    <label for="np-custo">Custo (R$)</label>
                    <input id="np-custo" name="custo" class="input mono" type="text" placeholder="80,00" inputmode="decimal">
                </div>
                <div class="campo">
                    <label for="np-venda">Preço venda (R$)</label>
                    <input id="np-venda" name="venda" class="input mono" type="text" placeholder="150,00" required inputmode="decimal">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-sec" data-modal-close>Cancelar</button>
                <button type="submit" class="btn">Salvar peça</button>
            </div>
        </form>
    </div>
</div>
@endsection
