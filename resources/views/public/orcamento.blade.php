@extends('layouts.app', ['publicLayout' => true, 'publicBrand' => $loja->nome, 'hideAuthNav' => true, 'title' => 'Orçamento '.$os->numeroFormatado()])

@section('content')
@php
    use App\Models\VersaoOrcamento;
@endphp

<div class="approval-page main-enter">
    <article class="recibo-card">
        <div class="ficha-topo">
            <span class="eyebrow" style="margin-bottom:0">{{ $loja->nome }}</span>
            <span class="selo st-aberto">v{{ $versao->numero_versao }}</span>
        </div>

        <h1 class="page-title" style="font-size:clamp(24px,5vw,32px);margin-top:8px">Orçamento {{ $os->numeroFormatado() }}</h1>
        <p class="muted" style="margin-top:6px">{{ $os->aparelho?->descricaoCurta() ?: 'Aparelho' }} · {{ $os->cliente->nome }}</p>

        @if($versao->decidida())
            <div class="decisao-banner {{ $versao->status === VersaoOrcamento::STATUS_RECUSADO ? 'recusado' : '' }}" role="status" style="margin-top:16px">
                @if($versao->status === VersaoOrcamento::STATUS_APROVADO)
                    <p><strong>Orçamento aprovado.</strong> A assistência já foi avisada.</p>
                @else
                    <p><strong>Orçamento recusado.</strong> A assistência já foi avisada.</p>
                @endif
                <p class="mono muted" style="margin-top:6px;font-size:12.5px">Respondido em {{ $versao->decidido_em?->format('d/m/Y H:i') }}.</p>
            </div>
        @elseif($versao->tokenExpirado() || $versao->status !== VersaoOrcamento::STATUS_ENVIADO)
            <div class="decisao-banner recusado" role="status" style="margin-top:16px">
                @if($versao->status === VersaoOrcamento::STATUS_INVALIDADO)
                    <p><strong>Este orçamento foi atualizado.</strong> Peça o novo link à assistência para ver a versão atual.</p>
                @else
                    <p><strong>Este link de orçamento não está mais válido.</strong> Peça um novo link à assistência.</p>
                @endif
            </div>
        @endif

        <hr class="picote">

        <div class="table-wrap" style="border:none">
            <table class="tbl orcamento-table">
                <thead>
                    <tr>
                        <th class="col-desc">Descrição</th>
                        <th class="num col-qtd">Qtd.</th>
                        <th class="num col-unit">Unitário</th>
                        <th class="num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($versao->itens as $item)
                        <tr>
                            <td class="col-desc">
                                <strong>{{ $item->descricao }}</strong>
                                <span class="muted" style="font-size:12.5px">({{ $item->tipo === 'peca' ? 'peça' : 'serviço' }})</span>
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

        <div style="margin-top:16px;max-width:340px;margin-left:auto">
            <div class="total-row">
                <span class="muted">Subtotal</span>
                <span class="mono">R$&nbsp;{{ number_format($versao->subtotal_centavos / 100, 2, ',', '.') }}</span>
            </div>
            <div class="total-row">
                <span class="muted">Desconto</span>
                <span class="mono">R$&nbsp;{{ number_format(max(0, $versao->subtotal_centavos - $versao->total_centavos) / 100, 2, ',', '.') }}</span>
            </div>
            <hr class="picote" style="margin:10px 0">
            <div class="total-row">
                <span style="font-weight:700">Total</span>
                <span class="approval-total mono">R$&nbsp;{{ number_format($versao->total_centavos / 100, 2, ',', '.') }}</span>
            </div>
        </div>

        @if($versao->garantia_dias !== null || $versao->prazo_entrega_dias !== null || $versao->observacoes)
            <hr class="picote">
            <div class="kv-list">
                @if($versao->garantia_dias !== null)
                    <div class="kv"><span class="k">Garantia</span><span class="v mono">{{ $versao->garantia_dias }} dias</span></div>
                @endif
                @if($versao->prazo_entrega_dias !== null)
                    <div class="kv"><span class="k">Prazo após aprovação</span><span class="v mono">{{ $versao->prazo_entrega_dias }} dia(s)</span></div>
                @endif
                @if($versao->observacoes)
                    <div class="kv"><span class="k">Observações</span><span class="v">{{ $versao->observacoes }}</span></div>
                @endif
            </div>
        @endif

        @if($podeDecidir)
            <hr class="picote">
            <p class="muted" style="font-size:13.5px;margin:0">A forma de pagamento e a entrada são combinadas com a oficina. Não há cobrança neste link.</p>
            <div class="stack" style="margin-top:8px">
                <form method="POST" action="{{ route('orcamento.publico.decidir', $versao->token_publico) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Aprovar conserto" data-confirm-message="Confirma a aprovação deste orçamento? A assistência será avisada." data-confirm-label="Aprovar">
                    @csrf
                    <input type="hidden" name="decisao" value="aprovar">
                    <button type="submit" class="btn btn-block" style="min-height:52px;font-size:16px">Aprovar conserto</button>
                </form>

                <form method="POST" action="{{ route('orcamento.publico.decidir', $versao->token_publico) }}" x-data="confirmAction()" @submit="submitWithConfirm($event)" data-confirm-title="Recusar orçamento" data-confirm-message="Confirma a recusa deste orçamento? A assistência será avisada." data-confirm-label="Recusar">
                    @csrf
                    <input type="hidden" name="decisao" value="recusar">
                    <button type="submit" class="btn btn-sec btn-block" style="min-height:52px;font-size:16px">Recusar</button>
                </form>
            </div>
            <p class="muted" style="margin-top:16px;font-size:13.5px;text-align:center">Se tiver dúvidas, fale com a assistência antes de decidir. Nenhum valor será cobrado por este link.</p>
        @endif

        @if($os->token_acompanhamento)
            <hr class="picote">
            <p style="text-align:center;margin:0">
                <a href="{{ route('acompanhamento.publico', $os->token_acompanhamento) }}" class="mono" style="font-size:12.5px">ACOMPANHAR CONSERTO AO VIVO &rarr;</a>
            </p>
        @endif
    </article>
</div>
@endsection
